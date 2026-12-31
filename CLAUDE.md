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

### Frontend: usage guide
How to use every frontend building block (service contract, `ListIndex`, `Filters`/`FiltersField`/`useFilters`, `useModal` + form components, `FormGroup`, `useForm`, event bus, `$fetchApi`, dates, theming) and the backend list contract (`HandlesListQuery`) is documented in the guide below, imported here so it is the single source of truth:

@frontend/README.md

### Frontend: notes for changing the generic pieces
- PrimeVue makes the dialog's `data` reactive, which unwraps any ref put in it into a snapshot taken at open time: pass getters instead (e.g. `getSubmitError` in `useModal`).
- `ModalStore` is the only bridge between `GlobalModal` and the inner form component: keep the form unaware of the modal. There is one store per open modal, by level: `useModalStore()` finds the one of the modal it runs in, so call it only inside a modal.
- Dirty tracking compares only `service.fields` (minus `ignore`); set `debugDirty = true` in `useForm` to log what differs.
- The sidebar closes in the nav-link click (`AppSidebar` → `closeSidebar()`), not in a route watcher: a watcher would leave it open when the link points to the current page (no route change). Verified in the browser, the Drawer navigates and reopens cleanly.
- The theme store is initialized by a client plugin; Tailwind's `dark:` is bound to `.dark-mode` via `@custom-variant` in `main.css`, not the OS media query.

### Lookups
Select options that list records come from `GET /api/lookups?names[]=…` (`LookupController::sources()`, each guarded by its model's `viewAny` policy) and are cached per name in `LookupStore`. Not embedded in list/form responses: a new-record form makes no request. Never hardcode in the frontend a list that the backend owns (roles, instruments…): add a lookup.

### Authorization (two levels, backend)
1. Action-level (done): each role's `<resource>.<action>` permissions live in `App\Enums\Role`; an entity policy extends `ResourcePolicy`, and `CrudController` authorizes every action before validating. The frontend gets the permissions from `/api/user` and only hides UI: never copy the role matrix into the frontend.
2. Record-level (done): an account that teaches points to its teacher record (`users.teacher_id`, set only by admins, any role), and an insegnante reaches only that record's active enrollments and their students. The rule lives in the models' `visibleTo` scopes, applied by `CrudController::query()` and by the lookups that list those records: a record out of reach is a 404, never a policy check per record.

Login is Sanctum's SPA mode (httpOnly session cookie + CSRF), not bearer tokens: never store a token in the frontend. Accounts are created by admins (no sign-up page); everyone edits their own through the same users API (`UserPolicy` allows the own record, and changing the email or password asks for the current password). The demo users have a known password: they are seeded only outside production, and the first real admin comes from `php artisan app:create-admin`. Never mass-assign a `User` from a request other than `UserController`'s.

### Documentation
- `frontend/README.md` — the *how*: usage of the building blocks. Update it in the same commit when a change alters a generic component's props/slots/events, a composable's API, the service contract or the list API contract; move items out of its "Declared but not wired yet" list when you implement them.
- `ARCHITECTURE.md` — the *why*: decisions, trade-offs, rejected alternatives. No usage instructions there.

## Code style

### TypeScript usage
- **Strict TS** for: `app/types/`, `app/services/`, `app/composables/`, `app/stores/`
- **Pragmatic JS** for: plugins (`app/plugins/*.client.js`), simple utilities where typing adds friction without value
- `app/utils/fetchApi.js` stays pragmatic JS; callers get typed signatures from `app/types/nuxt.d.ts` (`$fetchApi.get/post/put/delete`)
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
