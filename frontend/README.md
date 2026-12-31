# Frontend — developer guide

How to use the building blocks of the Nuxt app: what each one does, how to
wire it, and the rules that keep it working. For setup see the
[root README](../README.md); for _why_ things are built this way see
[ARCHITECTURE.md](../ARCHITECTURE.md).

> Keep this file in step with the code: a change to a generic component's
> props, slots or events, a composable's API, or the service contract updates
> this guide in the same commit.

## Contents

- [Run it](#run-it)
- [Where things live](#where-things-live)
- [Recipe: add a new entity](#recipe-add-a-new-entity)
- [The service contract](#the-service-contract)
- [List page — `ListIndex`](#list-page--listindex)
- [Filters](#filters)
- [Lookups — `LookupStore`](#lookups--lookupstore)
- [Modal CRUD — `useModal` and the form component](#modal-crud--usemodal-and-the-form-component)
- [`useForm`](#useform)
- [Event bus](#event-bus)
- [API calls — `$fetchApi`](#api-calls--fetchapi)
- [Login and permissions](#login-and-permissions)
- [Dashboard](#dashboard)
- [Dates](#dates)
- [Dialogs and toasts](#dialogs-and-toasts)
- [App shell and theming](#app-shell-and-theming)
- [Declared but not wired yet](#declared-but-not-wired-yet)

## Run it

```bash
npm install
npm run dev         # http://localhost:3000 — the only origin the API's CORS allows
npm run typecheck   # vue-tsc over .ts and .vue files — run before committing
npx eslint .        # lint
npm run demo        # re-record the README GIF and screenshots (see below)
```

`npm run demo` drives the running app with Playwright (`scripts/demo/record.mjs`)
and writes `.github/assets/demo*.{gif,png}`. It needs freshly seeded data
(`php artisan migrate:fresh --seed`: the seed is fixed, so every run shows the
same students, and it creates the admin the script signs in with), the dev
server on :3000 and `ffmpeg` on PATH. Nothing is saved.
Playwright's browser is installed once with `npx playwright install chromium`.

Start MySQL (Docker) and `php artisan serve` first. Changes to
`nuxt.config.ts`, `app/theme/preset.ts` or Tailwind `@plugin` /
`@custom-variant` need a dev server restart.

## Where things live

| Path                             | What                                                                          |
| -------------------------------- | ----------------------------------------------------------------------------- |
| `app/types/serviceInterface.ts`  | The service contract and every list/filter/field type                         |
| `app/services/xxxService.ts`     | One service per entity, implementing `ServiceInterface`                       |
| `app/composables/`               | `useList`, `useForm`, `useModal`, `useFilters`, `useDashboard`, events, toast |
| `app/stores/`                    | Pinia stores: `filters`, `modal`, `lookup`, `auth`, `theme`, `ui`             |
| `app/components/List/`           | `ListIndex` — generic list page                                               |
| `app/components/Filters/`        | `Filters` shell, `FiltersField`, one `FiltersXxx` per entity                  |
| `app/components/Form/`           | `FormGroup` — label + input + message; `FormSection` — collapsible part       |
| `app/components/Dashboard/`      | `DashboardCard` — a card of counters linking to their lists                   |
| `app/components/GlobalModal.vue` | The modal that hosts every entity form                                        |
| `app/components/Xxx/`            | Entity components, e.g. `Students/StudentsForm.vue`                           |
| `app/config/navigation.ts`       | Sidebar entries                                                               |
| `app/middleware/auth.global.ts`  | Sends guests to `/login`, checks each page's `permission`                     |
| `app/utils/`                     | `$fetchApi`, date helpers                                                     |

A component's file name starts with its folder name (`Filters/FiltersStudents.vue`,
not `Filters/Students.vue`) so auto-imported names stay unique. Never name a
component after a PrimeVue one (`Form`, `Row`, …): PrimeVue's auto-import wins
silently.

## Recipe: add a new entity

Example: `Teachers`. Students is the reference implementation: start from its
files, and see the section linked in each step for the details.

**Backend** (Laravel, mirrors `StudentController`)

1. Migration + model. Date-only columns cast to `date:Y-m-d`; derived values
   (age, flags) are appended accessors + query scopes, not columns.
2. One form request, `TeacherRequest`, for both create and update (the form
   always sends the whole record); dates validate `date_format:Y-m-d`. A
   `unique` rule skips the record being edited:
   `Rule::unique('teachers')->ignore($this->route('teacher'))`.
3. `TeacherController extends CrudController`, which implements the five
   actions. It declares only `model()`, `formRequest()`, `defaultSort()` and
   the `filterable()` / `sortable()` whitelists (see [Server side](#server-side)).
   Every action starts from `query()`: override it to eager load relations.
   Create and update write through `save()`, inside a transaction: override it
   to save relations too, as `TeacherController` syncs a many-to-many from
   `instrument_ids`. Their response is reloaded through `query()`, so it has
   the same shape as `show`. Every record returned, the list's included,
   goes through `present()`: override it to hide fields a role may not
   read, as `StudentController` does for the insegnante
   (`Student::hidePrivateFrom`). A delete the database refuses (a foreign key
   still points at the record) answers 409 with an Italian `error`.
4. Permissions (see [Login and permissions](#login-and-permissions)): give
   the roles `teachers.view` / `.create` / `.update` / `.delete` in
   `App\Enums\Role::permissions()`, and add a `TeacherPolicy extends ResourcePolicy`
   whose `resource()` returns `'teachers'`. `CrudController` checks the policy
   in every action; without one, every action is a 403.
5. Routes in `routes/api.php`, inside the `auth:sanctum` group:
   `Route::apiResource('teachers', TeacherController::class)`.
   An extra route under the same prefix (`/teachers/something`) goes before
   it, or the resource takes its last segment for an id.

   | Method   | Path             | Used by                          |
   | -------- | ---------------- | -------------------------------- |
   | `GET`    | `/teachers`      | `useList` — filtered page        |
   | `GET`    | `/teachers/{id}` | `useForm.fetchForm`              |
   | `POST`   | `/teachers`      | `useForm.submitForm` (new) → 201 |
   | `PUT`    | `/teachers/{id}` | `useForm.submitForm` (edit)      |
   | `DELETE` | `/teachers/{id}` | `useForm.fetchDelete` → 204      |

**Frontend**

1. `app/services/teachersService.ts` — [the service contract](#the-service-contract).
2. `app/components/Filters/FiltersTeachers.vue` — [lays out the filters](#filters).
3. `app/components/Teachers/TeachersForm.vue` — [the form fields](#the-form-component).
4. `app/pages/teachers/index.vue` — [the page](#list-page--listindex), with
   `permission: "teachers.view"` in `definePageMeta`.
5. An entry in `app/config/navigation.ts`.

**Check before you commit** — the two sides must agree:

- every `sortable: true` column is in the controller's `sortable()`;
- every filter in `filtersConfig` is in `filterable()` with the same operator
  (`relative`), or the list request fails with a 422;
- `service.fields` matches the form request's rules (only declared fields
  are sent by the modal);
- the permission names in the page (`permission`, `can(...)`) are the ones in
  `Role::permissions()`.

## The service contract

A service is a plain object typed `ServiceInterface`. The composables read it
and know nothing else about the entity. Every property is documented in
[`serviceInterface.ts`](app/types/serviceInterface.ts); this is the shape:

```ts
import type { ServiceInterface } from "~/types/serviceInterface";

const teachersService: ServiceInterface = {
  endpointApi: "/teachers", // leading slash
  modelName: "Teachers", // event names (`Teachers:refreshList`) + FiltersStore key

  listConfig: {
    title: "Insegnanti", // page title (plural)
    itemLabel: "insegnante", // singular, lowercase: "Aggiungi insegnante"
    columns: [
      {
        label: "Cognome",
        field: "cognome",
        sortable: true,
      },
      {
        label: "Attivo",
        field: "attivo",
        formatter: "boolean",
        align: "center",
      },
    ],
  },

  filtersConfig: (_user) => [
    {
      field: "search",
      label: "Cerca per nome o cognome",
      type: "text",
    },
  ],

  sortBy: ["cognome", "ASC"],
  perPage: 50, // optional, default 50

  fields: [
    {
      name: "id",
      ignore: true,
    },
    { name: "nome" },
    { name: "cognome" },
    {
      name: "attivo",
      default: true,
    },
  ],
};

export default teachersService;
```

- **Columns** — `{ label, field, sortable?, formatter?, format?, link?, align?, headerClass?, bodyClass? }`.
  `align` (`"center"` | `"right"`) aligns header and cells together;
  `formatter: "boolean"` renders a check/cross icon; `format: (row) => string`
  computes the cell's text, e.g. the names of a relation
  (`row.instruments.map((i) => i.nome).join(", ")`); `link: true` makes the
  text a button that emits `cell-click` instead of the row's click (see
  [`ListIndex`](#list-page--listindex)). Columns are declared only here, never
  in the page; a cell that needs more than text (a tag, an icon) is rendered
  by the page through ListIndex's `cell-<field>` slot.
- **Fields** — the form's shape. A field without `default` starts as `""`.
  `ignore: true` excludes it from dirty tracking (use it for `id` and
  display-only values). With `filterFields`, which the modal turns on, only
  declared fields are sent to the API.
- **filtersConfig** — a function of the current user (`{ role }`), so filters
  can depend on the role. See [Filters](#filters).

## List page — `ListIndex`

`List/ListIndex.vue` renders the page header with the add button, the
`#filters` slot, the result count and a server-paged, server-sorted
`DataTable`. It does not know about forms: it emits, and the page decides.

```vue
<template>
  <ListIndex :service="teachersService" @add="onAdd" @row-click="onEdit">
    <template #filters>
      <FiltersTeachers />
    </template>
  </ListIndex>
</template>
```

| API                 | Description                                                                             |
| ------------------- | --------------------------------------------------------------------------------------- |
| prop `service`      | The entity's `ServiceInterface`                                                         |
| prop `can-add`      | Default `true`; `false` hides "Aggiungi …": `:can-add="authStore.can('x.create')"`      |
| emit `add`          | The "Aggiungi …" button was clicked                                                     |
| emit `row-click`    | A row was clicked; payload: the row object                                              |
| emit `cell-click`   | The cell of a `link` column was clicked (the row's click is not sent): `{ field, row }` |
| slot `filters`      | Filter bar, rendered above the table (usually `<FiltersXxx />`)                         |
| slot `cell-<field>` | The cells of that column, in place of the text; slot prop: `row`                        |

A column with its own markup keeps its place, header and sort in the
service; the page only fills its cells. The students page circles a minor's
age, and shows the referente's contacts with an icon (`StudentsContact`):

```vue
<template #cell-email="{ row }">
  <StudentsContact :row="row" field="email" />
</template>
```

A `link` column opens what its cell points to, over the list. The enrollments
page opens the student's record from the student's name:

```js
function onCellClick({ field, row }) {
  if (field !== "student_id") return;
  modal.open({
    ...studentModalConfig,
    id: row.student_id,
  });
}
```

**Grouped rows.** `listConfig.groupBy` names a column whose adjacent equal
values share one cell (`rowspan`), while the list is sorted by that column;
in any other order the list stays flat. The enrollments list groups a
student's enrollments under one "Allievo" cell:

```ts
listConfig: {
  columns: [
    {
      label: "Allievo",
      field: "student_id", // a plain value: DataTable compares it row by row
      sortable: true,
      format: (row) => fullName(row.student),
    },
    // ...
  ],
  groupBy: "student_id",
},
sortBy: ["student_id", "ASC"],
```

The column's field must be a plain value (an id), not an object: two rows'
objects are never equal. Its sort key on the backend must keep a record's
rows together (`EnrollmentController` orders by name, then by `student_id`,
so two students with the same name don't mix).

Behaviour worth knowing:

- Page, sort and rows per page (10 / 25 / 50) live in `useList` and start
  from the service defaults on every mount.
- While mounted, the list listens for `Model:refreshList` (re-fetch, same
  page) and `Model:filtersApplied` (re-fetch from page 1).
- Strings are gender-neutral ("Nessun risultato…") so they fit any entity.
  Add props or slots only when an entity actually needs them.

`useList(service)` is what `ListIndex` runs under the hood. Use it directly
only for a list that `ListIndex` cannot render; it returns `list`, `loading`,
`error`, `pagination`, `currentSort`, `currentDirection`, `fetchList`,
`setPage`, `setLimit`, `setSort`, `applyFilters`, `activateEventListener`,
`deactivateEventListener`.

## Filters

Three different things, don't mix them up:

- **filters** — always visible in the filter bar;
- **advanced filters** — inside the collapsible "Filtri avanzati" panel;
- **quick filters** — button groups next to the title (not implemented yet).

### 1. Declare them in the service

```ts
filtersConfig: (_user) => [
  {
    field: "search", // virtual: the backend maps it to nome + cognome
    label: "Cerca per nome o cognome",
    type: "text",
  },
  {
    field: "attivo",
    label: "Stato",
    type: "select",
    options: [
      {
        label: "Attivi",
        value: "1",
      },
      {
        label: "Non attivi",
        value: "0",
      },
    ],
  },
  {
    field: "eta", // derived: the backend turns years into birth dates
    label: "Fascia d'età",
    type: "numberRange",
    default: [null, null],
    advanced: true, // counted by the panel badge, opens the panel when active
  },
],
```

`type` picks the widget, the operator sent to the API and the value shape:

| `type`        | Widget                               | Operator (`relative`) | Value                                          |
| ------------- | ------------------------------------ | --------------------- | ---------------------------------------------- |
| `text`        | search input, debounced 400 ms       | `contains`            | `string`                                       |
| `select`      | `Select` with "Tutti" + clear        | `equals`              | one of `options[].value`, or of a `lookup`     |
| `dateRange`   | two `DatePicker`s                    | `between`             | `["YYYY-MM-DD" \| null, "YYYY-MM-DD" \| null]` |
| `numberRange` | two `InputNumber`s, debounced 400 ms | `range`               | `[number \| null, number \| null]`, 0 to 999   |

Both ends of a range are included, and either may be empty.

A `select` that lists records takes `lookup: "instruments"` instead of
`options`: `FiltersField` loads it through the [LookupStore](#lookups--lookupstore).
Other options (`default`, `defaultRelative`, `excludedRoles`, `applyWhen`) are
documented on `FilterConfig` in [`serviceInterface.ts`](app/types/serviceInterface.ts).
A filter is sent only when it has a value (a non-empty scalar, or a range with
at least one end), unless `applyWhen` says otherwise.

**Linked filters.** `optionsFilter(option, valueOf)` narrows a lookup
select's choices by the other filters' values (`valueOf(field)`). The
enrollments list offers only the teachers of the chosen instrument, with the
same rule as the enrollment form:

```ts
{
  field: "teacher",
  type: "select",
  lookup: "teachers",
  optionsFilter: (teacher, valueOf) => {
    const instrument = valueOf("instrument");
    return (
      instrument === null ||
      (teacher.instrument_ids as number[]).includes(instrument as number)
    );
  },
},
```

The chosen option always stays listed: changing the instrument never clears
the teacher filter behind the user's back, the list just shows what matches
both (possibly nothing).

### 2. Lay them out in `FiltersXxx.vue`

```vue
<template>
  <Filters :model="studentsService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <FiltersField field="attivo" class="w-48" />

    <template #advanced>
      <FiltersField field="eta" />
    </template>
  </Filters>
</template>

<script setup>
import studentsService from "~/services/studentsService";
</script>
```

- **`Filters`** — prop `model` (the service's `modelName`). Default slot →
  filters; slot `advanced` → the collapsible panel. Adds the "Filtri avanzati"
  toggle (only when `#advanced` is used) and "Reimposta".
- **`FiltersField`** — prop `field`: renders the widget of that configured
  filter. Must sit inside `<Filters>` (it reads the model from it). Renders
  nothing when the filter is hidden for the current role (`excludedRoles`).

"Reimposta" goes back to each filter's `default`, not to empty. The advanced
panel starts open when an advanced filter is already active (e.g. from a deep
link).

### 3. Custom inputs — `useFilters(model)`

For an input `FiltersField` doesn't cover, put your own input in the
`<Filters>` slot and drive it with `useFilters`, called in a component's
`<script setup>` with the model name. The list re-fetches by itself.

```js
const { getConfig, getValue, setValue, reset } = useFilters("Teachers");

setValue("search", text, { debounced: true }); // while typing
setValue("attivo", "1"); // at once
reset(); // every filter back to its default
```

The value must keep the shape of the filter's `type` (see the table above).

### Lifetime and deep links

- Filters live as long as the list page: every mount resets them to their
  defaults, like page and sort. A list never inherits a previous visit's filters.
- `/teachers?attivo=0` opens the list pre-filtered on top of the defaults.
  Only `text` and `select` filters can be set this way: a `select` value must
  be one of its static `options`, or a record id for a `lookup` select
  (`/enrollments?teacher=3`); other params are ignored. The consumed params
  are removed from the URL, and so are those of filters hidden for the role
  (`excludedRoles`): one link serves every role.

```vue
<NuxtLink
  :to="{ path: '/students', query: { attivo: '0' } }"
>Non attivi</NuxtLink>
```

### Server side

The list request is `GET {endpointApi}` with everything in the query string:

- `page`, `sort`, `direction` (`ASC` | `DESC`), `limit` (capped at 100);
- `filters[<field>][value]` and `filters[<field>][relative]`; a range sends
  both ends by index, an open end empty:
  `filters[data_inizio][value][0]=&filters[data_inizio][value][1]=2025-12-31`.

`$fetchApi` builds that string from `{ filters: { <field>: { value, relative } } }`,
and the response is `{ data: Row[], pagination: { total, per_page, current_page, last_page } }`.

[`CrudController`](../backend/app/Http/Controllers/CrudController.php) runs the
list through [`HandlesListQuery`](../backend/app/Http/Controllers/Concerns/HandlesListQuery.php);
the entity controller only whitelists filters and sort columns. From
`StudentController`:

```php
protected function defaultSort(): string
{
    return 'cognome';
}

protected function filterable(): array
{
    return [
        'search' => ['columns' => ['nome', 'cognome'], 'relative' => 'contains'],
        'attivo' => ['columns' => ['attivo'], 'relative' => 'equals'],
        // derived field: a callback instead of columns (e.g. a model scope)
        'is_minorenne' => [
            'relative' => 'equals',
            'apply' => fn (Builder $query, $value) => $query->minorenne(
                $this->booleanValue($value, 'is_minorenne'),
            ),
        ],
        // the callback gets the validated value: here [min, max] years
        'eta' => [
            'relative' => 'range',
            'apply' => fn (Builder $query, array $range) => $query->etaTra(...$range),
        ],
    ];
}

protected function sortable(): array
{
    return [
        'nome',
        'cognome',
        'attivo',
        // derived value: a callback ordering by the columns it comes from
        'eta' => fn (Builder $query, string $direction) => $query
            ->orderByRaw('data_nascita is null')
            ->orderBy('data_nascita', $direction === 'asc' ? 'desc' : 'asc'),
    ];
}
```

- An unknown filter, a wrong operator or a malformed value → 422. An unknown
  sort column → the default sort.
- `between` (dates) and `range` (numbers) with `columns` compare the column
  itself, ends included: `EnrollmentController`'s `data_inizio` is
  `['columns' => ['data_inizio'], 'relative' => 'between']`.
- A column showing a relation (`format`) sorts by a key mapped to a callback
  in `sortable()`. `orderByRelated` orders by the related record's columns,
  as `EnrollmentController` does:
  `'teacher' => fn (Builder $query, string $direction) => $this->orderByRelated($query, 'teacher', ['cognome', 'nome'], $direction)`.
- `contains` requires every word of the text to match one of the `columns`.
  To search a relation's columns, write an `apply` with `whereHas` and
  `$this->whereContains(...)`, as `EnrollmentController`'s `search` does on
  the student's name.
- Never pass request input to `orderBy` yourself: go through `applySort`.

## Lookups — `LookupStore`

The choices of a select that lists records (instruments, roles, …) come from
`GET /lookups?names[]=instruments&names[]=roles`, which answers
`{ data: { instruments: [{ value, label, disabled? }], roles: [...] } }`.
`useLookupStore()` keeps them for the session:

| Member             | Description                                                                       |
| ------------------ | --------------------------------------------------------------------------------- |
| `load(names)`      | Fetches the names not loaded yet, in one request; callers asking at once share it |
| `options(name)`    | The loaded choices, `[]` until they arrive                                        |
| `invalidate(name)` | Drops one: the next `load` fetches it again                                       |
| `clear()`          | Drops all; the auth store calls it on sign-out                                    |

In a form component, load what the form needs and bind the options:

```vue
<MultiSelect
  v-model="form.instrument_ids"
  input-id="teachers-instrument-ids"
  :options="lookupStore.options('instruments')"
  option-label="label"
  option-value="value"
  option-disabled="disabled"
  display="chip"
/>

<script setup>
const lookupStore = useLookupStore();
lookupStore.load(["instruments"]);
</script>
```

- `disabled: true` marks an inactive record: still listed, so a record that
  has it shows it, but `option-disabled` keeps it from being picked again.
  Filters ignore it, so a list can still be filtered by an inactive one.
- A filter uses `lookup: "<name>"` instead of `options` (see [Filters](#filters)).
- After saving or deleting records of a lookup, invalidate it from that
  entity's page, in the modal's `onClose`:
  `onClose: ({ action }) => action && lookupStore.invalidate("instruments")`.
- The lookups so far: `students`, `teachers`, `instruments` and `roles`.
  A `teachers` option also carries `instrument_ids`, so a form can offer only
  the teachers of the chosen instrument (`EnrollmentsForm`, and the
  enrollments filter through `optionsFilter`). `instruments`,
  `teachers` and `roles` are open to anyone signed in (names only);
  `students` lists only the students the user may reach.
- **A new lookup** is one entry in `LookupController::sources()` (backend):
  the model whose `viewAny` policy guards it (`null` for anyone signed in,
  like `roles`) and a function returning `{ value, label }` rows; records a
  role reaches only in part go through the model's `visibleTo` scope, as
  `students` does. An unknown name is a 422, a lookup the role may not see a 403.

## Modal CRUD — `useModal` and the form component

Create and edit happen in `GlobalModal`, which owns the `<form>`, the submit
and delete buttons and error handling. The entity form component only
declares fields.

### Opening the modal (the page)

```vue
<script setup>
import { markRaw } from "vue";
import teachersService from "~/services/teachersService";
import TeachersForm from "~/components/Teachers/TeachersForm.vue";

const modal = useModal();
const modalConfig = {
  title: "$$ insegnante", // "$$" → "Aggiungi" or "Modifica"
  service: teachersService,
  component: markRaw(TeachersForm),
  event: "Teachers:refreshList",
  size: "lg",
};

const onAdd = () => modal.open(modalConfig);
const onEdit = (row) =>
  modal.open({ ...modalConfig, id: row.id, showDelete: true });
</script>
```

`open(config)` loads the record (with `id`) or builds an empty form from
`service.fields`, then opens the dialog.

| Option              | Default      | Description                                                                                                                |
| ------------------- | ------------ | -------------------------------------------------------------------------------------------------------------------------- |
| `service`           | —            | The entity's service                                                                                                       |
| `component`         | —            | The form component: an imported component wrapped in `markRaw`, or its name as a string (resolved with `resolveComponent`) |
| `title`             | —            | Dialog header; `$$` becomes "Aggiungi" / "Modifica" ("Dettagli" when `readonly`)                                           |
| `event`             | —            | Event sent after a submit or a delete (not when dismissed) with the form as payload — usually `Model:refreshList`          |
| `id`                | —            | Record to edit; omit to create                                                                                             |
| `fields`, `prefill` | `{}`         | Initial values for a **new** record (`prefill` wins on the same key); ignored when editing                                 |
| `showDelete`        | `false`      | Shows "Elimina"; a boolean or `(form) => boolean`                                                                          |
| `submitOptions`     | `{}`         | Passed to `useForm.submitForm` (see [`useForm`](#useform))                                                                 |
| `confirmText`       | `"Conferma"` | Submit button label                                                                                                        |
| `showFooter`        | `true`       | Hide the buttons for read-only content                                                                                     |
| `readonly`          | `false`      | Shows the record for a role that can't change it: no footer, inputs disabled. Usually `!authStore.can("x.update")`         |
| `size`              | `"md"`       | `sm` 25rem · `md` 40rem · `lg` 55rem · `xl` 70rem                                                                          |
| `onClose`           | —            | `({ action, form }) => void`; `action` is `"submit"`, `"delete"` or `""` (dismissed)                                       |

`modal.close()` closes the open modal from code (the topmost one).

**A modal over another.** A form may open another record: the student's form
lists their enrollments (`StudentsEnrollments`) and a row opens one over it.
Each open modal has its own store, so the form underneath keeps its values and
unsaved changes; Escape and `modal.close()` reach only the topmost. The form
underneath hears of a save through the modal's `event`, like a list does.

What the modal does for you:

- the first field of the form gets the focus when the dialog opens;
- a form taller than the dialog scrolls on its own, and the footer with the
  buttons stays in view under it;
- submit sends only declared fields; on success it shows "Salvato" and closes;
- a 422 puts Laravel's `errors` in `useModalStore().error`, shown under each field
  until that field is edited; any other error becomes a toast;
- delete asks for confirmation, then closes with `action: "delete"`;
- the header's X and Escape ask "Chiudere senza salvare?" when the form has
  unsaved changes (new or existing record); Escape already used by an inner
  widget (e.g. closing a DatePicker panel) is left alone;
- when editing, "Conferma" stays disabled until a field changes, and an amber
  dot next to the title ("Campi modificati") shows that something changed.

The dialog's own close button and Escape handling are turned off for this
(`closable` / `closeOnEscape`); `GlobalModalHeader` renders the title and the X.

### The form component

```vue
<template>
  <div class="flex flex-col gap-4">
    <FormGroup
      label="Nome"
      input-id="teachers-nome"
      required
      :error="errors.nome?.[0]"
      :dirty="isFieldDirty('nome')"
    >
      <InputText id="teachers-nome" v-model="form.nome" />
    </FormGroup>

    <FormGroup
      label="Data di nascita"
      input-id="teachers-data-nascita"
      :error="errors.data_nascita?.[0]"
      :dirty="isFieldDirty('data_nascita')"
    >
      <DatePicker
        v-model="dataNascita"
        input-id="teachers-data-nascita"
        date-format="dd/mm/yy"
        show-icon
      />
    </FormGroup>
  </div>
</template>

<script setup>
const modalStore = useModalStore();

// The form doesn't know it's in a modal: it reads and writes the ModalStore
const form = computed(() => modalStore.form ?? {});
// Laravel validation errors of the last submit: { field: [messages] }
const errors = computed(() => modalStore.error?.errors ?? {});
// Highlights fields changed from the loaded record (edit only)
const isFieldDirty = (field) => modalStore.isFieldDirty(field);

// The form keeps "YYYY-MM-DD"; DatePicker works with Date
const dataNascita = computed({
  get: () => parseIsoDate(form.value.data_nascita),
  set: (date) => {
    form.value.data_nascita = toIsoDate(date);
  },
});
</script>
```

Rules:

- no `<form>` tag, no submit/delete buttons, no router navigation — the modal
  owns them (Enter in an input already submits);
- bind inputs with `v-model="form.<field>"`; the field must be in `service.fields`;
- input ids are `<entity>-<field>` so they stay unique on the page;
- every input sits in a `FormGroup` with `:dirty="isFieldDirty('<field>')"`,
  checkboxes too (`inline`, as `StudentsForm` does for "Allievo attivo");
- a read-only modal wraps the form in a disabled `<fieldset>`, which disables
  every native input (text, date, checkbox, textarea). A `Select` or
  `MultiSelect` isn't one: give it `:disabled="modalStore.readonly"`, as
  `EnrollmentsForm` does.

`FormGroup` (`Form/FormGroup.vue`) is the label + input + error wrapper, used
by forms and filters:

| Prop       | Description                                                                                             |
| ---------- | ------------------------------------------------------------------------------------------------------- |
| `label`    | Label text                                                                                              |
| `inputId`  | The input's id; set the same value as `id` (or `input-id` on PrimeVue inputs that take it) on the input |
| `required` | Appends ` *` to the label                                                                               |
| `error`    | Message shown under the input                                                                           |
| `dirty`    | Marks the field as changed: amber border, also while focused (via PrimeVue tokens, any input type)      |
| `inline`   | Label after the input, for checkboxes and switches; in a `grid` row it centers itself on the inputs     |

`FormSection` (`Form/FormSection.vue`) is a part of a form that opens and closes
from its `title`, in read-only modals too. While closed it shows the optional
`count` of what it holds, as the student's enrollments do. It starts open; with
`v-model:open` the form decides. Open it when a field inside has an error, or
the message stays hidden, as `StudentsForm` does for the referente:

```vue
<FormSection v-model:open="referenteOpen" title="Referente">
  <FormGroup … />
</FormSection>
```

## `useForm`

`useForm(service)` holds one record: `useModal` creates one per modal, so
pages rarely call it directly. It returns:

| Member                                   | Description                                                                                                                                              |
| ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `form`, `original`                       | Current values and the last loaded/saved snapshot                                                                                                        |
| `loading`, `error`                       | Request state; `error` holds the last failure (for a submit, the rejected API error)                                                                     |
| `getInitForm(base?)`                     | Empty form from `service.fields`, overridden by `base`                                                                                                   |
| `fetchForm(id?)`                         | `GET {endpointApi}/{id}`; no id → empty form                                                                                                             |
| `submitForm(options?, form?)`            | `PUT {endpointApi}/{id}` when the form has an `id`, else `POST {endpointApi}`; returns the saved record or `false`                                       |
| `fetchDelete(id, { askConfirm = true })` | `DELETE {endpointApi}/{id}`; returns `true`/`false`; a refusal shows the API's `error` (e.g. a 409: the record is in use)                                |
| `isDirty(field?)`, `formIsDirty`         | Unsaved changes, on declared non-ignored fields only. Deep comparison (objects, arrays, dates); `null`, `undefined` and `""` count as equal at any depth |
| `resetDirty()`                           | Takes the current values as the new snapshot                                                                                                             |
| `onFormLeave()`                          | Asks to confirm when dirty; `true` if it's safe to leave                                                                                                 |

`submitForm` options (`submitOptions` in `useModal`):

| Option           | Default                       | Description                              |
| ---------------- | ----------------------------- | ---------------------------------------- |
| `filterFields`   | `false` (`true` in the modal) | Send only fields declared in the service |
| `notifySuccess`  | `true`                        | Success toast                            |
| `successMessage` | `"Salvato"`                   | Its text                                 |

## Event bus

A global `mitt` emitter for refreshes between components that don't share a
parent. Names follow `Model:action`.

```js
const onRefresh = () => fetchSomething();
onMounted(() => useListen("Teachers:refreshList", onRefresh));
onBeforeUnmount(() => useStopListen("Teachers:refreshList", onRefresh));

sendEvent("Teachers:refreshList", payload);
```

In dev builds every emit and listen is logged to the console (`LOG_EVENTS` in
`useEvents.ts`). Always stop listening on unmount, passing the **same handler**:
`useStopListen(type)` without a handler removes every listener of that type.

| Event                  | Sent by                                      | Handled by                 |
| ---------------------- | -------------------------------------------- | -------------------------- |
| `Model:refreshList`    | `useModal` after submit/delete (via `event`) | `useList` — same page      |
| `Model:filtersApplied` | `useFilters` on change/reset                 | `useList` — back to page 1 |
| `GlobalModal:close`    | `useModal().close()`                         | `GlobalModal`              |

## API calls — `$fetchApi`

```ts
const { $fetchApi } = useNuxtApp();

const res = await $fetchApi.get<{ data: Dashboard }>("/dashboard");
await $fetchApi.get("/students", {
  params: {
    page: 1,
    filters: { attivo: { value: "1", relative: "equals" } },
  },
});
await $fetchApi.post("/students", { nome: "Anna", cognome: "Verdi" });
await $fetchApi.put("/students/3", { nome: "Anna", cognome: "Neri" });
await $fetchApi.delete("/students/3");
```

- Paths start with `/`: they are appended to `runtimeConfig.public.apiBaseUrl`.
- `get` and `delete` take `(url, options?)`; `post` and `put` take
  `(url, body?, options?)`.
- `options.params` becomes the query string. Nested objects and arrays become
  bracketed keys (`filters[attivo][value]=1`, arrays by index) and `null`
  becomes an empty value, which Laravel reads back as `null`.
- Successful responses are wrapped: `{ data: … }`. A 204 (delete) resolves
  to an empty string.
- Errors reject with `{ error, status, ...body }`; for a 422 the body includes
  Laravel's `errors: { field: [messages] }`. The API's own errors (401, 403,
  404, 429) carry an Italian `error` message.
- Every request sends the session cookie (`credentials: "include"`) and echoes
  Laravel's `XSRF-TOKEN` cookie in the `X-XSRF-TOKEN` header (CSRF protection).
- A 401, or a 419 (CSRF token of an expired session), means the session ended:
  the user goes to `/login` with a "Sessione scaduta" warning.
- A `warnings` array in a response is shown as warning toasts.

## Login and permissions

The API uses Sanctum's SPA mode: logging in sets an httpOnly session cookie,
and the frontend never holds a token. `useAuthStore()` keeps only the user:

| Member                       | Description                                                                         |
| ---------------------------- | ----------------------------------------------------------------------------------- |
| `user`                       | `{ id, name, email, role, permissions }`, `null` when signed out                    |
| `can(permission)`            | Whether the role has it, e.g. `can("students.delete")`                              |
| `login({ email, password })` | Gets the CSRF cookie, then signs in; rejects with the API error (`errors` on a 422) |
| `logout()`                   | Ends the session and goes to `/login`                                               |

Permissions are `<resource>.<action>` strings (`view`, `create`, `update`,
`delete`). Each role's list lives in the backend's `App\Enums\Role` and comes
with the user: the frontend keeps no list of its own. The API enforces them;
the frontend only hides what the role can't use:

- a page states what it needs in `definePageMeta`. `auth.global.ts` sends a
  guest to `/login` (and back to the page afterwards, query included) and a
  role without the permission to the dashboard; the sidebar hides links to
  pages the role can't open:

  ```ts
  definePageMeta({ permission: "teachers.view" });
  ```

- `public: true` makes a page reachable when signed out (only `/login`);
- inside a page, `can(...)` drives single controls:
  `showDelete: authStore.can("teachers.delete")`, and for a role that only
  reads, `:can-add="authStore.can('students.create')"` on `ListIndex` and
  `readonly: !authStore.can("students.update")` on the modal.

**Which records** a role reaches is up to the API, not the frontend: an
`insegnante` gets only their own active enrollments and those students, in
the lists, the dashboard counts and the lookups alike, and without the
codice fiscale and the address (a read-only `StudentsForm` has no codice
fiscale field).
The pages need no
check of their own; filters that make no sense for a role (an insegnante
filtering by teacher) are hidden with `excludedRoles`.

### Accounts

Accounts are created by an admin: there is no sign-up page. Admins manage
them on **Utenti** (`/users`, the `users.*` permissions; an entity like any
other, see the recipe): name, email, role and password. Nobody can delete
their own account or change their own role (the form shows it, the API
refuses it).

`UsersForm` hides the password of an existing user behind a "Cambia password"
link: it opens the new password and its confirmation in the same form (closing
it clears them), so an empty password keeps the current one. A new user has
the two fields right away.

An account that teaches is linked to its teacher record through **"Scheda
insegnante"** (`teacher_id`), whatever its role: an admin who gives lessons
gets "Il mio insegnamento" on the dashboard and still sees the whole school;
an `insegnante` sees only that record's students. A teacher record belongs to
one account at most. Only an admin sees the field (`users.update`), on their
own account too: a school's only admin may teach. For anyone else the API
ignores `teacher_id` on their own account, so an insegnante never moves
their own link.

**Your own account** is the same form: the user's name in the topbar
(`AppTopbar`) opens `UsersForm` on your own record, in the same `useModal`
as the list does. Everyone may view and edit their own record (and only
that), so it works for every role. The form then also asks for **"Password
attuale"** whenever the email or the password changes (`users-current-password`,
shown only then); an admin editing someone else never sees it. After a save,
`AppTopbar` reloads the user (`authStore.fetchUser()`) so the name shown
follows.

The role select and filter read the `roles` lookup: names and labels come
from the backend's `Role` enum (`label()`), readable by every role since
everyone's own form shows their role.

**Development users**, one per role, all with password `password`:
`admin@scuola.test`, `segreteria@scuola.test`, `insegnante@scuola.test`
(`php artisan db:seed --class=UserSeeder` adds them to an existing database).
The insegnante is linked to the teacher of the first active enrollment, so it
has students to see. They are **never seeded in production**: the first admin of a real
installation is created with `php artisan app:create-admin`, which asks for
name, email and password.

## Dashboard

The home page (`pages/index.vue`) reads `GET /dashboard` through
`useDashboard()`, which returns `dashboard`, `loading`, `error` and
`fetchDashboard`. The API (`DashboardController`) sends only the sections the
user may read, so the page shows what it gets and checks no role:

| Section    | Sent to                                                               | Content                                                                                                                                                            |
| ---------- | --------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `school`   | roles that see the whole school, one count per resource they may view | `students` (active, inactive), `enrollments` (active), `teachers` (active)                                                                                         |
| `checks`   | the same roles, with `students.view`                                  | active students without an active enrollment; active minors whose contact isn't the referente                                                                      |
| `teaching` | anyone linked to a teacher record, any role                           | `linked: true`, `teacher_id`, distinct `students` and their count per instrument, from the active enrollments. An `insegnante` not linked yet gets `linked: false` |

Every number is a counter of a `Dashboard/DashboardCard`, linking to the list
it counts with the same filters ([deep links](#lifetime-and-deep-links)), so
the list shows as many rows as the number said:

```vue
<DashboardCard
  title="Iscrizioni"
  to="/enrollments"
  :counters="[
    {
      value: 140,
      label: 'Attive',
      to: { path: '/enrollments', query: { attivo: '1' } },
    },
  ]"
/>
```

| Prop       | Description                                                           |
| ---------- | --------------------------------------------------------------------- |
| `title`    | Optional card title                                                   |
| `to`       | The whole card opens it (stretched link); the counters keep their own |
| `counters` | `{ value, label, to }[]`                                              |
| `warn`     | Counters in the warning color: things to look at                      |

A new number is a key in its API section and a counter in the page; its link
may use only filters a deep link can set. "Da verificare" lists only the
checks above zero.

## Dates

Date-only values travel as local `"YYYY-MM-DD"` strings, both ways. Never put
a `Date` in a payload: JSON serializes it in UTC and can shift the day.
Convert at the widget with the helpers in [`utils/dates.ts`](app/utils/dates.ts)
(auto-imported):

- `parseIsoDate("2026-12-04")` → local-midnight `Date` (or `null`)
- `toIsoDate(date)` → `"2026-12-04"` (or `null`)

## Dialogs and toasts

| Function                                                                        | Returns            | Use                                |
| ------------------------------------------------------------------------------- | ------------------ | ---------------------------------- |
| `useConfirm(text, options?)`                                                    | `Promise<boolean>` | Yes/no question                    |
| `useDangerConfirm(text, options?)`                                              | `Promise<boolean>` | Same, red confirm button (deletes) |
| `useAlert(text, options?)`                                                      | `Promise<void>`    | Notice with an "Ok" button         |
| `toastSuccess` / `toastError` / `toastWarning` / `toastInfo` `(text, options?)` | —                  | Non-blocking notice                |

The dialogs are SweetAlert2 (options are `SweetAlertOptions`; `\n` in the text
becomes a line break). This `useConfirm` replaces PrimeVue's, which is
excluded in `nuxt.config.ts`. They take their colors from the PrimeVue theme,
light and dark, through SweetAlert2's CSS variables in `main.css`.

## App shell and theming

- `layouts/default.vue` holds `AppTopbar`, the overlay `Drawer` with
  `AppSidebar`, the page `<slot />` and `<DynamicDialog />`. Keep
  `<DynamicDialog />`: modal CRUD renders through it.
- The sidebar's open state is `useUiStore().sidebarOpen` (not persisted).
  A nav link closes it on click, which also covers clicking the current
  page's link (no route change).
  Its entries come from `app/config/navigation.ts` (`{ label, icon, to }`),
  each shown only if the role may open its page.
- `AppTopbar` shows the signed-in user's name (it opens your own user form)
  and the logout button, which asks for confirmation first.
- The theme is `app/theme/preset.ts`: Aura with two knobs, `PRIMARY` and
  `NEUTRAL` (palette names such as `"teal"`, `"gray"`).
- Style custom markup with PrimeVue tokens so it follows light and dark mode:
  `bg-surface-0 dark:bg-surface-900`, `border-surface-200 dark:border-surface-700`,
  `text-muted-color`, `bg-primary`. Not `bg-white` or `gray-*`. Pair `dark:`
  with surface levels one step apart to keep the elevation hierarchy.
- Dark mode is `useThemeStore()` (`isDark`, `toggle()`): it toggles the
  `.dark-mode` class on `<html>`, remembers the choice and falls back to the
  OS setting. Tailwind's `dark:` follows that class.

## Declared but not wired yet

Present in the types or stores, but nothing reads them yet. Don't rely on
them until they are implemented, and move them out of this list when they are:

- `FieldConfig.fields` (nested fields) and `FieldConfig.allowPrefill`
  (prefill from query params);
- quick filters, saved filter presets, row actions, multi-actions, export —
  see the TODO in `serviceInterface.ts`;
- `ModalStore.formOptions` and `ModalStore.extra`.
