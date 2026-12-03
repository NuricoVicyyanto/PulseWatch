# PulseWatch

PulseWatch is a SaaS platform for monitoring websites and REST APIs: uptime checks, response times, SSL expiry, incidents, notifications, analytics and public status pages.

> **Phase 1 (Foundation) is complete.** Authentication, monitors, the monitoring engine and later phases are tracked in [docs/roadmap.md](docs/roadmap.md). Navigation items that are not implemented yet are visibly marked "Soon".

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3, Laravel 12 |
| Frontend | Vue 3, TypeScript, Inertia.js, Tailwind CSS 4, Vite 7 |
| Database | PostgreSQL 18 |
| Cache / queues / sessions | Redis 5 (native Windows build) |
| Tests | PHPUnit 11 |
| Tooling | Composer 2, npm 11, Pint, vue-tsc |

**No Docker. No Docker Compose. Every service runs natively on the host.**

## Requirements

- PHP 8.3+ with `pdo_pgsql`, `openssl`, `curl`, `mbstring`, `fileinfo`
- Composer 2
- Node.js 20+ and npm
- PostgreSQL 14+ running locally
- Redis 6+ (or Memurai) running locally on port 6379

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
```

Create the database and role (adjust to your PostgreSQL install):

```sql
CREATE ROLE pulsewatch LOGIN PASSWORD 'change-me';
CREATE DATABASE pulsewatch OWNER pulsewatch;
```

Set the credentials in `.env`, then:

```bash
php artisan migrate
npm run build
```

Run the application and its workers in separate terminals:

```bash
php artisan serve            # http://localhost:8000
npm run dev                  # Vite dev server
php artisan queue:work --queue=monitoring,notifications,default
php artisan schedule:work
```

Health check: <http://localhost:8000/health> (JSON) and `/up` (Laravel built-in).

## Native services on this machine

This repository was bootstrapped on Windows 11. See [docs/local-development.md](docs/local-development.md) for full details, including how to start the dedicated PostgreSQL development cluster on port **5433** and the portable Redis binary.

Short version:

```bash
# PostgreSQL dev cluster (port 5433, trust auth, local only)
"C:/Program Files/PostgreSQL/18/bin/pg_ctl.exe" \
  -D "C:/Users/<you>/AppData/Local/PulseWatch/pgdata" \
  -o "-p 5433" -l "C:/Users/<you>/AppData/Local/PulseWatch/pg.log" start

# Redis
C:/tools/redis/redis-server.exe --port 6379 --save "" --appendonly no
```

The checked-in `.env.example` targets the conventional PostgreSQL port `5432`. The local `.env` on this workstation points at the isolated dev cluster on `5433` because the pre-existing PostgreSQL service's superuser password was not available.

## Testing and quality

```bash
php artisan test        # feature + unit tests against PostgreSQL
./vendor/bin/pint       # PHP formatting
npm run typecheck       # vue-tsc
npm run build           # production assets
```

Tests use the separate `pulsewatch_test` PostgreSQL database (see `phpunit.xml`). Create it once:

```bash
createdb -h 127.0.0.1 -p 5433 -U pulsewatch pulsewatch_test
```

## Project structure

```
app/
  Console/          scheduled commands (later phases)
  Enums/            backed enums for statuses and roles
  Events/           domain events
  Http/
    Controllers/    thin HTTP layer
    Middleware/     Inertia shared props, security headers
    Requests/       form request validation
  Jobs/             queued monitoring and notification work
  Listeners/        event side effects
  Models/           Eloquent models
  Notifications/    email and Telegram channels
  Policies/         workspace-scoped authorization
  Services/         business logic (URL safety, monitoring, analytics)
config/pulsewatch.php   plan limits, queues, retention, SSRF rules
database/migrations/
resources/js/
  Components/       reusable UI (sidebar, header, metrics, badges, empty states)
  Layouts/          application shell
  Pages/            Inertia pages
  types/            shared TypeScript contracts
routes/
tests/Unit, tests/Feature
docs/
```

Architecture and the target database design are documented in [docs/architecture.md](docs/architecture.md).

## Security posture (foundation)

- CSRF protection and secure session cookies via Laravel defaults.
- Session, cache and queue data stored in Redis.
- Baseline security headers on every web response.
- Sensitive monitoring configuration will be encrypted at rest with Laravel's `encrypted` casts.
- All user-supplied monitor URLs will pass through a single SSRF-safe HTTP client before any request is made.
- Workspace authorization will be enforced by policies on the backend, never by hiding UI.
- `.env` is git-ignored; `.env.example` contains placeholders only.

## Status

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation, environment, Inertia/Vue, health checks | ✅ Complete |
| 2 | Authentication, workspaces, RBAC | Next |
| 3 | Monitor management, SSRF protection | Planned |
| 4 | Queue-based monitoring engine | Planned |
| 5 | Incident lifecycle | Planned |
| 6 | Email / Telegram notifications | Planned |
| 7 | Dashboard and analytics | Planned |
| 8 | SSL, status pages, billing, audit logs | Planned |
| 9 | Production hardening | Planned |
