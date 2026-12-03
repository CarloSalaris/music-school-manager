# Music School Manager — Project Guide

## Project overview
Internal management system for a small music school (~100-200 students, 10-15 teachers). Built as a portfolio showcase to demonstrate full-stack development patterns. Public GitHub repo evaluated by recruiters and senior developers.

## Stack

### Frontend (`frontend/`)
- **Nuxt 4** (SPA mode, `ssr: false`)
- **Vue 3 Composition API** with `<script setup>` — never Options API
- **Pinia** with `pinia-plugin-persistedstate` for state management
- **PrimeVue 4** with a custom Aura-based preset (`app/theme/preset.ts`) for UI components
- **Tailwind CSS v4** for styling (via `@tailwindcss/vite`)
- **tailwindcss-primeui** bridges PrimeVue design tokens into Tailwind utilities (`surface-*`, `text-muted-color`, `primary`)
- **TypeScript** strict in composables, services, types — pragmatic JS for plugins/utils where typing adds friction without value

### Backend (`backend/`)
- **Laravel 13** + PHP 8.5
- **MySQL 8**
- REST API with resource controllers, form requests, policies

## Language conventions
- **Italian** for all user-facing strings (labels, messages, errors, placeholders, page titles)
- **English** for code, comments, commit messages, README, ARCHITECTURE docs

## File naming conventions

### Components
Component file names must start with their parent folder name:
- ✅ `app/components/Students/StudentsForm.vue`
- ✅ `app/components/Filters/FiltersStudents.vue`
- ❌ `app/components/Students/Form.vue` (causes auto-import collisions)

This ensures unique auto-imported component names like `StudentsForm`, `FiltersStudents`.

Never reuse a PrimeVue component name (`Form`, `FormField`, `Row`, …): the PrimeVue auto-import claims it before ours, silently. That's why the label + input + error wrapper is `Form/FormGroup.vue`.

### Services
- `app/services/studentsService.ts` — concrete service implementing `ServiceInterface`
- `app/types/serviceInterface.ts` — the shared contract

### Stores
- `app/stores/auth.ts` exporting `useAuthStore` — file name lowercase, store name `useXxxStore` (Pinia id in PascalCase, e.g. `"UiStore"`)

### Shell, config & theme
- Structural/shell components use an `App` prefix: `AppTopbar`, `AppSidebar` (`app/components/`)
- `app/config/navigation.ts` — typed `NavItem[]` (`{ label, icon, to }`) consumed by the sidebar
- `app/theme/preset.ts` — the PrimeVue theme (single source of truth), wired in `nuxt.config.ts`

## Architectural patterns

### Service-driven composables
Every entity (Students, Teachers, Instruments...) defines a service that implements `ServiceInterface`. The service declares: API endpoint, model name, list columns, filters, fields. Composables `useList(service)` and `useForm(service)` consume that contract and provide pagination, sort, filter, dirty tracking, prefill from query params, file upload, and event-based refresh.

### Modal-driven CRUD
- `GlobalModal` is a generic modal that handles submit/delete/extra-button
- Inner form components (e.g. `StudentsForm`) only declare fields — no `<form>` tag, no submit/delete buttons, no router push
- `useModal()` opens a modal with a config (the entity's `service`, component to load, fields to prefill, submit options)
- `ModalStore` (Pinia) is the bridge between `GlobalModal` and the form component
- PrimeVue makes the dialog's `data` reactive, which unwraps any ref put in it into a snapshot taken at open time: pass getters instead (e.g. `getSubmitError` in `useModal`)

### Dirty checking
Recursive comparison of declared fields only (those listed in `service.fields`). Treats `null` and `""` as equal. Logs differences when `debugDirty = true` for troubleshooting.

### Authorization (two levels, backend)
1. Route-level: which role can access which action (Policy on routes)
2. Entity-level: scoped queries auto-applied by user role (Policy on entity)

### Lookup store
Centralized Pinia store that caches dropdown/select options. Populated from API responses (every list/form response can include a `lookups` object).

### List page
- `List/ListIndex.vue` renders the header + add button, the `#filters` slot and the lazy `DataTable`, and wires `useList` and its events. It knows nothing about forms: it emits `add` and `row-click` (the row), and the page decides — open a modal (Students) or navigate to an edit page.
  ```vue
  <ListIndex :service="studentsService" @add="onAdd" @row-click="onEdit">
    <template #filters><FiltersStudents /></template>
  </ListIndex>
  ```
- Columns live only in `service.listConfig.columns`: `{ label, field, sortable?, formatter?, align?, headerClass?, bodyClass? }`. `align` aligns header and cells together; the class props map to PrimeVue `Column`'s. `title` (plural) and `itemLabel` (singular, lowercase) feed the header and the add button. A `sortable` column must also be listed in the controller's `sortable()`.
- Keep `ListIndex` strings gender-neutral ("Nessun risultato…") so they fit every entity. Add slots/props only when an entity needs them.

### List filters
- Three distinct concepts, don't mix them up: **filters** (always visible), **advanced filters** (collapsible "Filtri avanzati" panel) and **quick filters** (button groups next to the title — not implemented yet, see the TODO in `serviceInterface.ts`).
- Declared per entity in `service.filtersConfig` (`FilterConfig`: field, label, type, default, options…); `advanced: true` marks the advanced ones (panel badge, auto-open when active).
- Laid out per entity in `Filters/FiltersXxx.vue`, which wraps the generic `Filters/Filters.vue` shell: default slot → filters, `#advanced` slot → advanced panel; the shell adds the panel toggle and "Reimposta".
  ```vue
  <Filters :model="studentsService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <template #advanced><FiltersField field="data_nascita" /></template>
  </Filters>
  ```
- `<FiltersField field="…">` is the ready-made widget for a configured filter. For a custom input, use `useFilters(model)`: `getValue`, `setValue(field, value, { debounced })`, `reset`. Changes reach the list through the event bus (`Model:filtersApplied` → `useList` goes back to page 1).
- `type` drives widget and default operator: `text` → `contains` (debounced), `select` → `equals` (static `options` until LookupStore exists), `dateRange` → `between` with `[from, to]` as `"YYYY-MM-DD"` strings, either end `null` (open range).
- `stores/filters.ts` (`useFiltersStore`) holds values per model; `useList` registers the config (`initFilters`) and sends `getAppliedFilters()` in the POST body as `{ filters: { field: { value, relative } } }`. `clearFilters` resets to defaults, not to empty.
- Virtual fields (e.g. `search` over nome + cognome) are allowed: the backend maps them to columns.
- Filters live as long as the list page: `initFilters` resets them to their defaults on every mount (like page/sort/limit in `useList`), so a list never inherits the filters of a previous visit.
- Deep links: `useList` feeds `route.query` to `filtersStore.applyQuery`, so `/students?attivo=0` opens the list pre-filtered on top of the defaults (scalar `text`/`select` filters only; a select value must be one of its `options`). The consumed params are stripped from the URL.
- Backend: controllers `use HandlesListQuery` and whitelist `filterable()` (field → `relative` + `columns`, or `apply` callback for derived fields such as a model scope) and `sortable()`. Unknown filters/operators → 422; unknown sort → default. Never pass request input to `orderBy` directly.

### Dates & derived fields
- Date-only values travel as local `"YYYY-MM-DD"` strings both ways: model casts `date:Y-m-d`, requests validate `date_format:Y-m-d`. Bind PrimeVue `DatePicker` through `parseIsoDate` / `toIsoDate` (`app/utils/dates.ts`) — never put a `Date` in a payload (JSON serializes it in UTC and shifts the day).
- Don't store values derivable from other columns (e.g. `is_minorenne` from `data_nascita`): expose them as an appended model accessor plus a query scope for filtering.

### Event bus for inter-component refresh
Convention: `Model:action` (e.g. `Students:refreshList`, `Students:filtersApplied`, `Students:refreshForm`). Used to trigger refresh in sibling components after CRUD operations.

### App shell
- `layouts/default.vue` holds the shell: `AppTopbar`, an overlay PrimeVue `Drawer` hosting `AppSidebar`, the page `<slot />`, and `<DynamicDialog />` (required for modal-driven CRUD — keep it).
- `stores/ui.ts` (`useUiStore`) holds `sidebarOpen` (not persisted).
- Close the sidebar as a reaction to route changes **in the layout**, not inside the nav-link click — mutating shell state during the click tears down the Drawer mid-navigation and breaks it.

### Theming & dark mode
- One source of truth: `app/theme/preset.ts` wraps Aura via `definePreset` with `PRIMARY` / `NEUTRAL` knobs (primitive palette names) — change the whole palette from two strings.
- Style custom markup with PrimeVue tokens (`surface-*`, `text-muted-color`, `bg-primary`, `ring-primary`) via `tailwindcss-primeui`, **not** hardcoded Tailwind grays, so it matches components in both schemes.
- Dark mode: `stores/theme.ts` (`useThemeStore`) toggles the `.dark-mode` class on `<html>` (persisted to localStorage, OS fallback) and is initialized by a client plugin. Tailwind's `dark:` variant is bound to `.dark-mode` via `@custom-variant` in `main.css` (not the OS media query). Pair `dark:` with surface levels one step apart to keep an elevation hierarchy.

### API calls
- `$fetchApi` (from `app/utils/fetchApi`) concatenates `apiBaseUrl + url`, so paths passed to it **start with a leading slash** (e.g. `$fetchApi.get("/students/stats")`); `service.endpointApi` follows the same rule.
- Responses are wrapped in `{ data: ... }`.

## Code style

### TypeScript usage
- **Strict TS** for: `app/types/`, `app/services/`, `app/composables/`, `app/stores/`
- **Pragmatic JS** for: plugins (`app/plugins/*.client.js`), simple utilities where typing adds friction without value
- `app/utils/fetchApi.js` stays pragmatic JS; callers get typed signatures from `app/types/nuxt.d.ts` (`$fetchApi.get/post/delete`)
- Avoid `any` in TS files — prefer `unknown`, proper unions, or specific types

### Styling
- Tailwind utility classes in templates
- PrimeVue components via auto-import (no manual import needed)
- Use PrimeVue design tokens (`surface-*`, `text-muted-color`, `primary`) for themed surfaces/text, not fixed Tailwind grays (`gray-*`, `bg-white`) — they adapt to light/dark automatically
- Avoid introducing new CSS frameworks without strong reason

### Vue patterns
- `<script setup>` only
- `defineProps` / `defineEmits`
- `storeToRefs(useXxxStore())` when destructuring stores for reactivity
- Composables for reusable logic, not mixins

## Things NOT to do
- Don't use Options API
- Don't import PrimeVue components manually (the Nuxt module auto-imports them)
- Don't put business logic in components — extract to composables or services
- Don't mix English and Italian in user-facing strings
- Don't write tests for trivial code — focus tests on composables and complex business logic
- Don't hardcode light-only colors (`bg-white`, `gray-*`) on themed surfaces — use PrimeVue tokens
- Don't pass paths without a leading slash to `$fetchApi`

## Local development
- Frontend dev server runs on **port 3000** only — the Laravel CORS config allows just `http://localhost:3000`. Start it with a plain `npm run dev` (never a positional port arg).
- Backend: `php artisan serve` on `:8000`; MySQL runs in a Docker container (start it first).
- Changes to `nuxt.config.ts`, `app/theme/preset.ts`, or Tailwind `@plugin`/`@custom-variant` require a dev server **restart** (HMR won't pick them up).

## Originality
This is a portfolio project: every line is written for this repository. Follow the conventions in this file, but never paste code from other codebases — reimplement patterns in this project's own style.
