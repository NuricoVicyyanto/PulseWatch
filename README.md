<p><img src="public/brand/logo-mark.svg" width="44" height="44" alt="PulseWatch"></p>

# PulseWatch

PulseWatch is a production-oriented SaaS platform for monitoring websites and REST APIs: uptime checks, response times, SSL expiry, incidents, email/Telegram alerts, analytics, public status pages, workspaces and RBAC.

Built with **Laravel 12, PHP 8.3, Vue 3, TypeScript, Inertia.js, Tailwind CSS 4, PostgreSQL and Redis**. Every service runs natively on the host. No Docker or containers.

## Feature overview

- **Authentication**: registration with automatic free workspace, login/logout, password reset, profile settings, rate limiting.
- **Workspaces and RBAC**: multiple workspaces, invitations, Owner/Admin/Member/Viewer roles, server-side policies, ownership protection, workspace switching.
- **Monitors**: create, edit, pause, resume, delete, run now; HTTP methods, headers, body, expected status/content, timeout, interval, failure/recovery thresholds; encrypted headers and bodies.
- **Monitoring engine**: queue-based `CheckMonitor` jobs, Redis locks, atomic due-monitor claiming, scheduler, retries, response-time capture, SSL inspection, structured logs.
- **SSRF protection**: centralized URL validator with DNS resolution, private/loopback/link-local/metadata blocking, IP pinning, redirect revalidation and response size cap.
- **Incidents**: threshold detection, single active incident per monitor (partial unique index), timeline, acknowledgement, recovery and resolution, duplicate prevention.
- **Notifications**: email, Telegram and webhook (Slack, Discord, HTTP), per-event toggles, retries, delivery logs and encrypted credentials.
- **SSL monitoring**: expiry, issuer and remaining days on monitor pages, scheduled expiry alerts.
- **Dashboard and analytics**: live metrics, uptime/response charts, incident frequency, per-monitor breakdowns, 7/30/90-day ranges.
- **Public status pages**: custom name/slug, selected monitors, sanitized status and uptime, incident history, scheduled maintenance announcements.
- **Free plan**: 5 monitors and a 5-minute minimum interval. Billing and paid plans are disabled for now.
- **Private-network agents**: run checks inside your network with hashed agent tokens and a polling API.
- **Maintenance windows**: suppress incidents and alerts during planned work per monitor.
- **Onboarding**: new accounts get a free workspace and a three-step setup panel.
- **Audit logs**: sensitive workspace actions with actor, IP and metadata.
- **System administration**: platform stats, user/workspace listings, administrator toggles.

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3, Laravel 12 |
| Frontend | Vue 3, TypeScript, Inertia.js, Tailwind CSS 4, Vite 7 |
| Database | PostgreSQL 18 |
| Cache / queues / sessions | Redis 5 (native Windows build) |
| Tests | PHPUnit 11 |
| Tooling | Composer 2, npm 11, Pint, vue-tsc |

## Requirements

- PHP 8.3+ with `pdo_pgsql`, `openssl`, `curl`, `mbstring`, `fileinfo`
- Composer 2
- Node.js 20+ and npm
- PostgreSQL 14+ running locally
- Redis 6+ (or Memurai) running on port 6379

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
```

Create the database and role:

```sql
CREATE ROLE pulsewatch LOGIN PASSWORD 'change-me';
CREATE DATABASE pulsewatch OWNER pulsewatch;
CREATE DATABASE pulsewatch_test OWNER pulsewatch;
```

Set credentials in `.env`, then:

```bash
php artisan migrate --seed
npm run build
```

The seeder creates the free plan and, outside production, a fully populated demo workspace. Registration signs the user in and creates a free workspace immediately. Email verification is disabled by default (`PULSEWATCH_REQUIRE_EMAIL_VERIFICATION`).

### Demo credentials

| Account | Email | Password | Role |
|---|---|---|---|
| Demo operator | `demo@pulsewatch.test` | `password` | Owner + system admin |
| Admin | `admin@pulsewatch.test` | `password` | Admin |
| Member | `member@pulsewatch.test` | `password` | Member |
| Viewer | `viewer@pulsewatch.test` | `password` | Viewer |

Reset everything (development only):

```bash
php artisan migrate:fresh --seed
```

## Running the stack

Use four terminals in the repository root:

```bash
php artisan serve                               # http://localhost:8000
npm run dev                                     # Vite HMR (or use npm run build)
php artisan queue:work --queue=monitoring,notifications,default --tries=3 --timeout=90
php artisan schedule:work
```

Useful endpoints:

- `/` - workspace dashboard (redirects to login/demo workspace)
- `/health` - PostgreSQL and Redis health JSON
- `/status/{slug}` - public status page
- `/admin` - system administration (administrators only)

## Monitoring lifecycle

```
schedule:work → monitors:dispatch (every minute)
  → atomic claim of due monitors + Redis lock
  → CheckMonitor job on the monitoring queue
  → SafeHttpClient (URL validation, IP pinning, redirect checks, capped body)
  → MonitorResult persisted
  → IncidentManager evaluates failure/recovery thresholds
  → NotificationService queues email/Telegram alerts
  → messages delivered by workers on the notifications queue
```

`monitors:scan-ssl` runs hourly for certificates inside the warning window. `monitors:prune` removes results older than the configured retention window.

## Security

- Laravel CSRF, secure password hashing, session regeneration and rate limiting.
- Security headers on every web response; HSTS in production over TLS.
- Workspace isolation enforced by middleware and policies on the backend.
- Owner cannot be demoted or removed by admins; ownership transfer is explicit.
- Monitor headers and bodies encrypted at rest with Laravel's encryption key.
- Telegram bot tokens encrypted and never serialized to the frontend.
- SSRF guard blocks localhost, private/reserved IPs (IPv4 and IPv6), cloud metadata endpoints and dangerous ports; redirects are revalidated and redirect counts capped.
- Notification and incident errors never include request headers, bodies or credentials.
- Audit logs record sensitive actions.

## Testing and quality

```bash
php artisan test          # 78 tests, feature + unit, PostgreSQL
./vendor/bin/pint --test  # PSR-12 / Laravel formatting
npm run typecheck         # vue-tsc
npm run build             # production assets
```

Tests use the separate `pulsewatch_test` database configured in `phpunit.xml` (port 5433 on this workstation). Override `DB_*` values if your local PostgreSQL differs.

## Project structure

```
app/
  Console/Commands/   scheduler commands (dispatch, SSL scan, retention)
  Enums/              roles, statuses, notification events
  Http/Controllers/   thin web controllers (auth, workspace, admin)
  Http/Middleware/    Inertia props, workspace membership, admin, security headers
  Http/Requests/      validation (auth, monitors, status pages, notifications)
  Jobs/               CheckMonitor, SendEmailAlert, SendTelegramAlert
  Models/             UUID Eloquent models
  Notifications/      mail notifications and invitations
  Policies/           workspace, monitor, incident, status page authorization
  Services/
    Analytics/        aggregate queries and time series
    Audit/            audit logging
    Billing/          free-plan limits, billing code retained for later
    Monitoring/       SSRF validator, safe HTTP client, incident engine, SSL inspector
    Notifications/    email, Telegram, webhook delivery
    Notifications/    dispatch, Telegram delivery
    System/           health checks
    Workspaces/       creation, invitations, membership rules
config/pulsewatch.php plans, queues, retention, monitoring, SSRF rules
database/migrations/  UUID schema
database/seeders/     plans and demo workspace
resources/js/         Vue pages, layouts and reusable components
routes/web.php        authenticated, workspace, public status and admin routes
docs/                 architecture, local setup, deployment, roadmap
```

## Operational notes

- **Billing is disabled.** Every workspace uses the free plan. The payment gateway interface remains in the codebase for later.
- **Agents** poll `/api/agent/jobs` over HTTPS. Keep the token secret and run the agent under a process supervisor.
- **Redis persistence** is disabled in the documented development command. Enable AOF/RDB or use a managed Redis for production.
- **Email** uses the `log` mailer locally. Configure SMTP in `.env` for production.
- **Scheduler** must run continuously; monitoring stops without `schedule:work` (or cron).
- **Queue workers** must run continuously; alerts stay `pending` otherwise.

Detailed setup: [docs/local-development.md](docs/local-development.md). Architecture: [docs/architecture.md](docs/architecture.md). Deployment and backups: [docs/deployment.md](docs/deployment.md). Roadmap: [docs/roadmap.md](docs/roadmap.md).
