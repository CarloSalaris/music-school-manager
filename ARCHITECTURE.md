# Architecture

> 🚧 Work in progress — this document will be expanded as the project grows.

This file will document the key architectural decisions and patterns used in
Music School Manager: the reasoning behind each choice, the trade-offs
considered, and the alternatives that were rejected.

## Backend: one CRUD base class, REST routes

Every entity needs the same five actions and the same list contract, so they
live once in `CrudController`; an entity controller only declares its model,
its form request, the default sort and the filter/sort whitelists.

- **Base class, not a trait.** The actions only make sense together with the
  abstract declarations, and every entity controller is a CRUD controller.
  The list logic stays a trait (`HandlesListQuery`) because a non-CRUD list,
  such as a report, can reuse it on its own.
- **`query()` as the single starting point.** Index, show, update and destroy
  all load through it. Eager loading goes there when relations arrive, and so
  will the per-role scope (a teacher sees only their students): written once,
  it covers the list and the single record alike, so a hidden record cannot be
  reached by its id.
- **One form request per entity.** The form always sends the whole record, so
  create and update share their rules; a `unique` rule ignores the current
  record through the route parameter. No `authorize()`: authorization belongs
  in policies.
- **REST routes, list on `GET`.** `Route::apiResource` gives the conventional
  verbs and status codes (201, 204). The filtered list is a read, so it is a
  `GET` with filters in the query string (`filters[field][value]`), which
  Laravel parses into the same array a JSON body would give. Rejected: `POST`
  for searching, which hides a read behind a write verb.
- **No API Resources yet.** The model's JSON is the response. A Resource
  becomes worth its extra file when a role must see fewer fields.
- **Strict models outside production.** A validated field missing from
  `$fillable`, a lazy-loaded relation or an unselected column throws during
  development instead of failing silently.

## Planned sections

- **Service-driven composables** — how `ServiceInterface` acts as a contract
  that `useList` and `useForm` consume
- **Modal-driven CRUD** — how the inner form component stays unaware of the modal
- **Recursive dirty tracking** — field-level change detection with `null`/`""` equality
- **Event bus** — `Model:action` convention for inter-component refresh
- **Stack decisions** — SPA mode, native fetch vs ofetch, pragmatic JS vs strict TS
  For the current feature overview and setup instructions, see [README.md](./README.md).
