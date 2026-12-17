# Music School Manager

[![CI](https://github.com/CarloSalaris/music-school-manager/actions/workflows/ci.yml/badge.svg)](https://github.com/CarloSalaris/music-school-manager/actions/workflows/ci.yml)

Full-stack management system for a small/medium music school.
Tracks students, teachers, courses, individual & group lessons, recitals.

> 🚧 **Work in progress.** Students, teachers, instruments and enrollments are complete end-to-end;
> lessons, attendance and recitals come next. Built incrementally as a portfolio project — see [roadmap](#features).

## Demo

![Demo: filters, sorting, pagination, modal editing and dark mode](./.github/assets/demo.gif)

|                             List with filters                             |                      Validation and unsaved changes                       |                                 Dark mode                                 |
| :-----------------------------------------------------------------------: | :-----------------------------------------------------------------------: | :-----------------------------------------------------------------------: |
| [![List](./.github/assets/demo-list.png)](./.github/assets/demo-list.png) | [![Form](./.github/assets/demo-form.png)](./.github/assets/demo-form.png) | [![Dark](./.github/assets/demo-dark.png)](./.github/assets/demo-dark.png) |

The GIF and screenshots are recorded by a script (`npm run demo` in `frontend/`, see the [guide](./frontend/README.md#run-it)).

## Stack

- **Frontend**: Nuxt 4 (SPA mode) · Vue 3 Composition API · Pinia · PrimeVue · Tailwind CSS v4
- **Backend**: Laravel 13 · PHP 8.5 · MySQL 8 · REST API
- **Infra**: Docker Compose (MySQL + phpMyAdmin)

## Features

Current:

- Full CRUD for Students, Teachers (with the instruments they teach), Instruments and Enrollments (a student learning an instrument with a teacher)
- Paginated, sortable data table
- Students list showing each student's age, minors flagged, and the referente's contacts (a parent, a guardian, a support administrator) when the school contacts them instead
- List filters (always visible + collapsible advanced panel: text, select, date range, number range such as an age band), declared per entity and whitelisted on the backend
- Dashboard per role: school numbers, checks for the office (students enrolled in nothing, minors whose contact isn't the referente) and a teacher's own students; every number deep-links to the list it counts
- Modal-driven forms with centralized submit/delete handling
- Dirty tracking: changed fields highlighted while editing, "Conferma" enabled only after a change, unsaved-changes warning on close
- Service-driven architecture: each entity declares its config, composables consume it
- Generic REST backend: entity controllers extend one CRUD base class and declare only their model, form request and list whitelists
- Event-bus-based list refresh after mutations
- Server-side validation via Laravel Form Requests, errors shown under each form field
- Login with roles (admin, segreteria, insegnante): Sanctum session cookie, permissions enforced by policies, the UI hides what a role can't use
- Record-level access: a teacher reads only their own students and enrollments (lists, details, dashboard, select options), in read-only modals
- User management for admins (accounts, roles), everyone editing their own account (name, email, password), and a command to create the first admin
- Lookups: select options (students, teachers, instruments, roles) served by one API endpoint, authorized per lookup and cached in a Pinia store
- Feature tests (PHPUnit) for the entity APIs, the lookups, the list filters, login and permissions
- CI on GitHub Actions: backend tests and Pint, frontend typecheck and ESLint on every push
- Custom PrimeVue theme with a persisted dark mode

Roadmap:

- Lessons, Attendance, Recitals
- Quick filters (button groups) and saved filter presets
- Frontend tests (Vitest for composables)

## Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [Node.js](https://nodejs.org/) 22+
- [PHP](https://www.php.net/) 8.5+
- [Composer](https://getcomposer.org/)
- (Optional) `make` — on Windows: `choco install make` (requires [Chocolatey](https://chocolatey.org/)) or `winget install GnuWin32.Make`

## Quick Start

### With Make

```bash
git clone https://github.com/CarloSalaris/music-school-manager
cd music-school-manager
make install
make dev
```

### Manual

```bash
# 1. Start Docker (MySQL + phpMyAdmin)
docker-compose up -d

# 2. Install dependencies
cd frontend && npm install && cd ..
cd backend && composer install && cd ..

# 3. Configure backend
cp backend/.env.example backend/.env
# Edit backend/.env with your DB credentials (see docker-compose.yml)
cd backend && php artisan key:generate && php artisan migrate --seed && cd ..

# 4. Start servers
cd backend && php artisan serve &
cd frontend && npm run dev
```

### With VSCode

Open the project folder — Docker, backend, and frontend start automatically via `.vscode/tasks.json`.

### Sign in

The seed creates one development user per role, all with password `password`:

| Email                    | Role       | Can                                                                            |
| ------------------------ | ---------- | ------------------------------------------------------------------------------ |
| `admin@scuola.test`      | admin      | everything                                                                     |
| `segreteria@scuola.test` | segreteria | view, add and edit students, teachers, enrollments and instruments (no delete) |
| `insegnante@scuola.test` | insegnante | read only: their own students (with the referente's contacts) and enrollments  |

Accounts are created by an admin on the **Utenti** page. These demo users are
never seeded in production: create the first admin of a real installation
with `php artisan app:create-admin`.

## Available Commands

| Command        | Description                             |
| -------------- | --------------------------------------- |
| `make dev`     | Start Docker + backend + frontend       |
| `make stop`    | Stop all services                       |
| `make install` | Install all dependencies                |
| `make fresh`   | Reset database with migrations and seed |
| `make seed`    | Run database seeders                    |
| `make help`    | Show all commands                       |

## Services

| Service     | URL                   |
| ----------- | --------------------- |
| Frontend    | http://localhost:3000 |
| Backend API | http://localhost:8000 |
| phpMyAdmin  | http://localhost:8080 |

## Architecture

See [ARCHITECTURE.md](./ARCHITECTURE.md) for design decisions and patterns used,
and the [frontend developer guide](./frontend/README.md) for how to use its
building blocks (service contract, list, filters, modal forms).
