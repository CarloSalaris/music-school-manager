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
  all load through it, and so do the responses of create and update. Eager
  loading goes there (`TeacherController` loads the instruments), and so does
  the per-role scope (a teacher sees only their students): written once, it
  covers the list and the single record alike, so a hidden record cannot be
  reached by its id, and every response has the shape `show` gives.
- **Relations saved through one hook.** Create and update write through
  `save()`, in a transaction. A many-to-many arrives as an array of ids
  (`instrument_ids`) and the controller syncs it there, so a failed sync
  leaves no half-saved record. Rejected: a nested endpoint per relation
  (`/teachers/{id}/instruments`), two requests and two error paths for one
  form.
- **The database guards references.** A pivot row cascades with its owner
  but restricts the record it points at: an instrument someone teaches can't
  be deleted (deactivate it instead). `destroy` turns that refusal into a 409
  with an Italian message instead of a 500, for every entity at once.
- **One form request per entity.** The form always sends the whole record, so
  create and update share their rules; a `unique` rule ignores the current
  record through the route parameter. No `authorize()`: authorization belongs
  in policies.
- **REST routes, list on `GET`.** `Route::apiResource` gives the conventional
  verbs and status codes (201, 204). The filtered list is a read, so it is a
  `GET` with filters in the query string (`filters[field][value]`), which
  Laravel parses into the same array a JSON body would give. Rejected: `POST`
  for searching, which hides a read behind a write verb.
- **No API Resources yet.** The model's JSON is the response. A role that
  must see fewer fields gets the same shape with fewer keys: the
  controller's `present()` hides them (`makeHidden`). A Resource becomes worth
  its extra file when the response's shape must differ from the model's.
- **Strict models outside production.** A validated field missing from
  `$fillable`, a lazy-loaded relation or an unselected column throws during
  development instead of failing silently.

## Lookups: one endpoint, cached per name

The choices of a select that lists records (the instruments a teacher
teaches, the roles of an account) come from `GET /lookups?names[]=…` and
stay in a Pinia store for the session.

- **A dedicated endpoint, not lookups inside every response.** The first
  plan had list and form responses carry a `lookups` object. But the form of
  a new record makes no request at all, and a filter needs its options before
  the list answers: both would have needed a special case. One endpoint
  serves forms and filters the same way, several lookups per request.
- **Authorized like the records they list.** Each lookup names the model
  whose `viewAny` policy guards it, and a lookup of records a role reaches
  only in part (students, for a teacher) goes through the same scope as their
  API, so a select never lists more than the list page would. Names that
  aren't personal data are open to anyone signed in: the roles (everyone's
  own account form shows them), the instruments and the teachers (a teacher's
  read-only forms and filters show them).
- **The backend owns the lists.** Role labels live in the `Role` enum next to
  the permissions; the frontend copy of them is gone. Inactive records are
  listed but disabled: a teacher who still has a retired instrument shows it,
  nobody can pick it again.
- **Cached, invalidated by whoever changes the records.** Saving an
  instrument invalidates the `instruments` lookup; sign-out clears them all,
  since the next user may be allowed fewer. Rejected: refetching on every
  form open (a request per modal for data that rarely changes) and a
  time-based expiry (stale exactly when someone has just edited the list).

## Enrollments: an entity, not a pivot

A student learns an instrument with a teacher: that is an `Enrollment`, with
its own controller, form and list.

- **An entity, not a `student_instrument` pivot.** It carries more than two
  ids (the teacher, the start date, whether it is still active, notes), and
  lessons and attendance will hang off it. A pivot would have needed a second
  pivot for the teacher and a custom screen to edit its extra columns.
- **Ended, not deleted.** A finished enrollment is deactivated, so the
  history stays. Only one active enrollment per student and instrument: the
  form request checks it, because a unique index can't (MySQL has no partial
  index, and the inactive duplicates must be allowed).
- **The teacher must teach the instrument.** The form request refuses any
  other teacher (422); the frontend only narrows the select, using the
  `instrument_ids` that each `teachers` lookup option carries.
- **Deletes restricted.** A student, instrument or teacher with enrollments
  can't be deleted (409, see above): deactivating them keeps the history.
- **The account points to the teacher, not the other way round.** An account
  that teaches has a `users.teacher_id` (unique, set to null if the teacher
  record goes). A teacher record exists without an account, and the account
  is what signs in. Only an admin sets the link, their own included (a
  school's only admin may teach, and nobody else could link them; it grants
  an admin nothing). `UserRequest` drops `teacher_id` when anyone else edits
  themselves: the link decides which students an insegnante sees, so they
  never move their own.
- **Teaching is not a role.** Any account may have the link: in a small
  school the director or the office often teach too. The role decides what
  an account reaches, the link what it teaches: an admin with a teacher
  record keeps the whole school and gets their own students on the
  dashboard. Rejected: a role per combination ("admin who teaches").

## Login: session cookie, permissions from one enum

- **Session cookie, not a bearer token.** Sanctum's SPA mode keeps the
  session in an httpOnly cookie, which no script on the page can read. A
  token kept by the frontend (localStorage) can be copied by any injected
  script, such as a compromised dependency, and reused from anywhere until it
  is revoked. The cookie also means less code where it matters: the frontend
  stores no secret, logout really ends the session on the server, and expiry
  is `SESSION_LIFETIME`. The cost is one-time configuration: CSRF (the
  `XSRF-TOKEN` cookie echoed in a header), CORS with credentials, and the
  SPA's origin in `SANCTUM_STATEFUL_DOMAINS`. It requires the SPA and the API
  on the same site, which a deployment such as `app.` + `api.` of one domain
  satisfies. Tokens stay available for a future mobile app, alongside.
- **Permissions in the `Role` enum.** Each role maps to `<resource>.<action>`
  strings in one `match`. Policies check them, and `/api/user` sends them to
  the frontend, which only hides what the role can't use. One list, read by
  both sides: a role matrix copied into the frontend would drift. Rejected for
  now: a permissions table with an admin screen (spatie/laravel-permission),
  until the school needs to change roles without a deploy.
- **One base policy.** `ResourcePolicy` maps the five CRUD abilities to the
  permissions of one resource; an entity policy names its resource and
  overrides an ability only when a record needs its own check. Which records
  a role reaches is not a policy question: see the next section.
- **Authorize before validating.** Every `CrudController` action checks the
  policy first: a role without access gets a 403, never validation errors
  that describe the form.
- **Admins create the accounts.** No sign-up page: a school's accounts are
  its staff, created by an admin on the Utenti screen. `users.*` is an admin
  permission only, because whoever can create users can grant any role. An
  admin can't delete their own account or change their own role, so the
  school never loses its last admin by accident.
- **`role` is mass assignable, with one writer.** `UserController` is the
  only code that fills a `User` from a request, behind `users.*`. Keeping
  `role` out of `$fillable` would have meant a second code path in the generic
  controller for one entity. The rule instead: never mass-assign a `User`
  from any other request (login doesn't).
- **Demo users never reach production.** They have a known password, so the
  seeder skips them when `APP_ENV=production`; the first admin comes from
  `php artisan app:create-admin`, which asks for the password instead of
  taking it as an argument (it would stay in the shell history).
- **Everyone edits their own account through the same API.** `UserPolicy`
  lets a user view and update their own record, nothing else of the users
  resource, and `UserRequest` locks the role on yourself, so nobody promotes
  themselves. Changing your own email (it is the login) or password asks for
  the current password, and those requests are rate limited per user: a stolen
  session can't lock the owner out or guess the password. An admin setting
  someone else's password needs no proof. Rejected: a separate "my account"
  endpoint (a second form and a second set of rules for the same record);
  password reset by email (needs mail configuration), so for now an admin sets
  a new password on the Utenti screen.
- **Changing your password keeps you signed in and ends your other
  sessions.** Sanctum's `AuthenticateSession` keeps a hash of the password in
  each session and ends the session when it no longer matches. The record
  `CrudController` updates is not the user the session holds, so
  `UserController::update` reloads that one after a change; without it the
  owner is signed out by their own save.

## Record-level access: a teacher reaches their own students

The permissions say what a role may do; record-level access says to which
records. An insegnante reads (never writes) their own active enrollments and
the students of those enrollments, with their referente's contacts.

- **One rule, as model scopes.** `Enrollment::visibleTo($user)` holds the
  rule (an insegnante: `taughtBy` their record), and `Student::visibleTo`
  follows it through the enrollments. The controllers' `query()` applies it,
  and the dashboard counts a teacher's students with the same `taughtBy`, so
  the list, the single record, the dashboard and the students lookup all
  agree, and no endpoint can forget it. Rejected: checking ownership in the
  policy's `view`, which guards one record but not a list or a count.
- **Missing, not forbidden.** Another teacher's student answers 404, like a
  record that doesn't exist: a 403 would confirm that the id is real.
- **Active enrollments only.** When an enrollment ends, the teacher loses
  that student and their contacts: they need them to teach, not afterwards.
  An account not linked to a teacher record yet reaches nothing.
- **Contacts, not documents.** Within their own students, a teacher gets the
  contacts and the birth date (the age matters for teaching) but not the
  codice fiscale or the home address (`Student::PRIVATE_FIELDS`). The
  controllers hide them in `present()`, the last step of every response, the
  student nested in an enrollment included; the form doesn't show them in
  read-only mode. Rejected: hiding them in the frontend, which still sends
  them to the browser.
- **Read only, with the same screens.** The insegnante gets `.view`
  permissions only, and the frontend opens the same form in a read-only
  modal (a disabled `<fieldset>`, no footer) instead of a second set of
  detail screens. The cost: the form looks dimmed, and a phone number or an
  email is a field, not a link to call or write.

## Students: a referente, contacted by choice

- **"Referente", not "genitore".** The person to contact on a student's
  behalf is a parent or a guardian of a minor, but also the support
  administrator of an adult. One neutral name, plus a free-text
  `referente_relazione` (madre, tutore, amministratore di sostegno), covers
  every case without a list to maintain.
- **Contacted by choice, not by age.** `contatto_referente` says whose
  contacts the list shows, and with it on the API requires the referente's
  phone or email. Rejected: deriving it from the age, which misses the adult
  with a support administrator and forces the parent's contacts on a
  17-year-old the school may reach directly.
- **Age, not birth date, in the list.** `eta` is an appended accessor like
  `is_minorenne`, never a column that would go stale. It sorts through the
  birth date, unknown ages last. The email and phone columns don't sort:
  they mix the student's contacts with the referente's.
- **Filtered in years too.** The office thinks "from 8 to 12", so the age
  band filter takes years and `Student::etaTra` turns them into birth-date
  bounds in SQL (no stored age to go stale). It replaced a birth-date range
  filter, which made the user do that sum.

## Dashboard: one request, sections by role

- **One endpoint, sections by who may read them.** `GET /dashboard` answers
  with `school`, `checks` and `teaching`, each only for whoever may read it,
  and the page shows what it receives without checking any role. Rejected:
  one stats endpoint per resource (`/students/stats` was the first), which
  makes a request per card and repeats the permission check in each.
- **A number is a filtered list.** Each count uses the rule a list filter
  uses (`Student::conIscrizioneAttiva`, `minorenne`, `Enrollment::taughtBy`),
  and its counter links to that list with that filter, so the list shows as
  many rows as the number said. That's why the checks are list filters too
  ("Iscrizione attiva", "Contattare il referente"), and why a lookup select
  now takes a record id from the URL (`/enrollments?teacher=3`).
- **Checks, not alerts.** "Da verificare" lists active students enrolled in
  nothing and active minors whose contact isn't the referente, only when
  there are any. They are counts to look at, not errors: an adult may pause
  lessons, and a 17-year-old may be reached directly.

## Planned sections

- **Service-driven composables** — how `ServiceInterface` acts as a contract
  that `useList` and `useForm` consume
- **Modal-driven CRUD** — how the inner form component stays unaware of the modal
- **Recursive dirty tracking** — field-level change detection with `null`/`""` equality
- **Event bus** — `Model:action` convention for inter-component refresh
- **Stack decisions** — SPA mode, native fetch vs ofetch, pragmatic JS vs strict TS
  For the current feature overview and setup instructions, see [README.md](./README.md).
