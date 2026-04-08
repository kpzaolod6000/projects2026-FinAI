# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What is this project?
SaaS platform for financial auditing. Companies upload financial documents (PDFs, account statements), the system stores and organizes them, detects anomalies, and provides an auditor interface. This base setup runs without AI, caching optimizations, or worker-mode servers.

## Stack (base)
- Laravel 12 + PHP 8.4
- Inertia.js + React 18 + TypeScript + Vite 6 + Tailwind CSS 3
- PostgreSQL 16 — runs in a separate Docker Compose with external network
- Laravel Breeze (authentication scaffolding with Inertia/React)
- Docker Compose (dev), VPS Ubuntu 24

### Optimizations (implement incrementally)
Each optimization has its own guide in `docs/`. Implement in order:
1. [`docs/01-octane-frankenphp.md`](docs/01-octane-frankenphp.md) — FrankenPHP + Laravel Octane (worker mode)
2. [`docs/02-valkey-cache-queues.md`](docs/02-valkey-cache-queues.md) — Valkey/Redis for cache + queues
3. [`docs/03-horizon.md`](docs/03-horizon.md) — Laravel Horizon (queue monitoring dashboard)
4. [`docs/04-reverb-websockets.md`](docs/04-reverb-websockets.md) — Laravel Reverb (WebSockets for real-time)
5. [`docs/05-pgvector-embeddings.md`](docs/05-pgvector-embeddings.md) — pgvector for semantic vector search
6. [`docs/06-openai-integration.md`](docs/06-openai-integration.md) — OpenAI API (embeddings + RAG auditor agent)
7. [`docs/07-aws-services.md`](docs/07-aws-services.md) — AWS S3 (files), SES (emails), SQS (critical queues)

## Architecture: Pragmatic Clean Architecture
Dependencies point inward only. The domain does NOT know Laravel or Eloquent.
```
src/
├── Domain/          ← Entities, Value Objects, Domain Events, repo interfaces
├── Application/     ← Commands, Queries (CQRS), Handlers, ports (interfaces)
├── Infrastructure/  ← Eloquent repos, external service adapters, Jobs
└── Presentation/    ← Controllers, Requests (only 3 controllers here)
```

Framework-specific code lives in `app/`:
```
app/
├── Enums/           ← QueueName constants
├── Http/
│   ├── Controllers/ ← Breeze auth controllers + ProfileController
│   ├── Middleware/   ← HandleInertiaRequests
│   └── Requests/    ← ProfileUpdateRequest, LoginRequest
└── Providers/       ← AppServiceProvider (bindings)
```

## Autoload namespaces (composer.json)
- `App\` → `app/`
- `Domain\` → `src/Domain/`
- `Application\` → `src/Application/`
- `Infrastructure\` → `src/Infrastructure/`
- `Presentation\` → `src/Presentation/`

## Domain aggregates
- **Document** — Document, DocumentId, DocumentStatus, DocumentType
- **Audit** — AnomalyReport, AnomalyReportId, AnomalyType
- **Payment** — Payment, PaymentId, PaymentStatus, Money, PaymentWebhookData
- **Tenant** — Tenant, TenantId, Plan
- **Shared** — DomainEvent, Entity, ValueObject, UuidValueObject

## Design patterns in use
- CQRS: Commands (write) and Queries (read) separated with their Handlers
- Repository: interfaces in Domain, Eloquent implementations in Infrastructure
- Strategy: ports (interfaces) for external services — interchangeable implementations
- Observer: Domain Events (PaymentProcessed, AnomalyFound, DocumentProcessed, DocumentUploaded, TenantRegistered)

## SOLID — strict rules
- S: each Handler has a single responsibility
- O: new providers (payments, AI) = new class, do not modify existing ones
- L: any implementation of an interface is substitutable without breaking handlers
- I: small and specific interfaces
- D: Handlers receive interfaces via constructor, never `new ConcreteClass()`

## Base Docker setup
With the base configuration, the project runs with:
- **app** — PHP 8.4 built-in server (`php artisan serve`), ports 80
- **node** — Vite HMR dev server, port 5173
- **postgres** — external container on network `postgresql_postgres-network`, port 5432

Cache: `file` driver. Queue: `sync` driver (jobs execute immediately). Storage: local disk.

PostgreSQL runs in a separate Docker Compose project. The app container joins the external network `postgresql_postgres-network` to reach it. `DB_HOST=postgres` in .env.

## Common commands
```bash
# Start PostgreSQL (external container)
docker start postgres

# Dev
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d

# Migrations
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate

# Tests
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan test --parallel
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan test --filter=TestName

# Code quality
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app ./vendor/bin/pint

# Reset DB
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate:fresh --seed

# Node dependencies (use 'run', not 'exec' — container won't start without node_modules)
docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm node npm install
```

## Frontend structure
```
resources/js/
├── Components/      ← Reusable UI (Breeze components: Modal, Dropdown, TextInput, etc.)
├── Layouts/         ← AuthenticatedLayout, GuestLayout
├── Pages/
│   ├── Auth/        ← Login, Register, ForgotPassword, ResetPassword, VerifyEmail, ConfirmPassword
│   ├── Profile/     ← Edit + Partials (UpdateProfileInfo, UpdatePassword, DeleteUser)
│   ├── Documents/   ← Index (upload + list table)
│   ├── Audit/       ← Chat interface
│   ├── Dashboard.tsx
│   └── Welcome.tsx
├── types/           ← global.d.ts, index.d.ts, vite-env.d.ts
├── app.tsx          ← Inertia app entry
└── ssr.tsx          ← SSR entry
```

## Routes
- `routes/web.php` — `/` (dashboard, auth required), `/documents`, `/audit`, `/profile`
- `routes/auth.php` — Breeze auth routes (login, register, password reset, email verification, logout)
- `routes/api.php` — `/api/webhooks/stripe`, `/api/webhooks/culqi`
- `routes/channels.php` — broadcast channel authorization

## Authentication
Laravel Breeze with Inertia/React stack. Session-based auth via `auth` middleware.
- Auth controllers live in `app/Http/Controllers/Auth/` (Breeze scaffolding)
- Business controllers live in `src/Presentation/Http/Controllers/` (clean architecture)
- All app routes (`/`, `/documents`, `/audit`) require authentication — unauthenticated users redirect to `/login`

## Code conventions
- PHP 8.4: readonly classes, named arguments, enums, typed properties always
- All Commands and DTOs are readonly
- Domain Events extend a base DomainEvent class
- Tests with Pest PHP — no raw PHPUnit
- React: functional components + hooks, no class components
- Strict TypeScript — no `any`
- Inertia: use `useForm` for forms, `usePage` for shared data

## Test structure
```
tests/
├── Unit/
│   ├── Domain/        ← pure, no DB, no Laravel (DocumentTest, MoneyTest)
│   └── Application/   ← Handlers with in-memory repos (IngestDocumentHandlerTest)
└── Feature/
    ├── Auth/          ← Breeze auth tests (login, register, password, email verification)
    ├── Api/           ← (empty — full HTTP endpoint tests go here)
    └── Jobs/          ← (empty — jobs with Queue::fake() go here)
```

## Database migrations
1. `create_tenants_table`
2. `create_documents_table`
3. `create_payments_table`
4. `create_anomaly_reports_table`

Note: users table migration is provided by Laravel framework defaults.

## Key environment variables (base)
```
DB_CONNECTION=pgsql
DB_HOST=postgres
CACHE_STORE=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=database
FILESYSTEM_DISK=local
```

## What NOT to do
- Do not put business logic in Controllers or Jobs
- Do not use Eloquent inside `src/Domain/`
- Do not do `new ConcreteAdapter()` — always inject port interfaces
- Do not hardcode queue strings — use constants in `app/Enums/QueueName.php`
- Do not use `docker compose` without both `-f` flags in dev — ports won't be mapped
- Do not modify Breeze auth controllers in `app/Http/Controllers/Auth/` for business logic

## New feature workflow
1. **Explore** relevant existing files before writing anything — do not assume structure
2. **Plan** in `PLAN.md`: list files by layer, design pattern applied, SOLID principle, and tests to write — wait for approval
3. **Implement** in layer order: Domain/Application interface → Infrastructure implementation → Handler → Controller + Inertia page
4. **Verify**: run tests after each significant file; run Pint at the end
