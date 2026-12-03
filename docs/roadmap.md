# Roadmap

Each phase ends with formatting, type checks and passing tests. A feature is not complete until it has implementation and relevant tests.

## Phase 1 — Foundation ✅

- [x] Inspect repository and toolchain.
- [x] Laravel 12 + PHP 8.3 installed.
- [x] PostgreSQL configured (native cluster + test database).
- [x] Redis configured for cache, sessions and queues.
- [x] Inertia.js + Vue 3 + TypeScript + Tailwind 4 wired.
- [x] Application shell (sidebar, header, overview, reusable components).
- [x] Central configuration for plans, queues, retention and SSRF rules.
- [x] Health checks for PostgreSQL and Redis.
- [x] Baseline security headers.
- [x] Feature/unit tests and documentation.

## Phase 2 — Authentication and workspaces

- [ ] Registration, login, logout, email verification, password reset.
- [ ] Profile and account settings.
- [ ] Rate limiting and brute-force protection.
- [ ] Workspace CRUD, invitations, membership, role assignment.
- [ ] Owner/Admin/Member/Viewer policies and gates.
- [ ] Workspace switching and isolation tests.
- [ ] Prevent admins from removing or demoting owners.

## Phase 3 — Monitor management

- [ ] Monitor CRUD with Form Requests.
- [ ] HTTP methods, headers, body, expected status/content, timeout, interval, retries.
- [ ] Encrypted headers and request bodies at rest.
- [ ] Plan limits enforced server-side (monitor count + minimum interval).
- [ ] `SafeHttpClient`: scheme allowlist, DNS/IP validation, metadata blocking, redirect revalidation, response cap.
- [ ] SSRF test suite (IPv4, IPv6, DNS rebinding, redirects).

## Phase 4 — Monitoring engine

- [ ] `CheckMonitor` job on the `monitoring` queue.
- [ ] Scheduler dispatch with per-monitor cache locks (no duplicates).
- [ ] Response time, status code, content assertions, timeout and connection errors.
- [ ] Idempotent result persistence.
- [ ] Retry/backoff policy and structured logging.
- [ ] Retention command with aggregation.

## Phase 5 — Incident management

- [ ] Failure and recovery thresholds.
- [ ] Concurrency-safe incident creation (row locks, unique active incident).
- [ ] Statuses: operational, degraded, down, recovering, resolved.
- [ ] Incident timeline, error details and resolution history.
- [ ] Incident lifecycle tests.

## Phase 6 — Notifications

- [ ] Email and Telegram channels.
- [ ] Queued delivery with retries and logs.
- [ ] Workspace and per-user preferences.
- [ ] Alerts for down, recovery, operational, incident created/resolved, SSL expiry.
- [ ] Credentials encrypted; never logged or exposed to the frontend.

## Phase 7 — Dashboard and analytics

- [ ] Real overview metrics: totals, operational, down, active incidents, uptime, average response.
- [ ] Uptime and response time charts with range filtering.
- [ ] Aggregated queries and indexes; no full-table loads.
- [ ] Monitor detail history.

## Phase 8 — Advanced features

- [ ] SSL certificate inspection and expiry alerts.
- [ ] Public status pages with a dedicated sanitized presentation layer.
- [ ] Plans, subscriptions, usage records, upgrade/downgrade.
- [ ] Payment gateway abstraction (no fabricated integrations or credentials).
- [ ] Audit logs for sensitive actions.

## Phase 9 — Production readiness

- [ ] Security review (SSRF, authorization, headers, secrets).
- [ ] Performance and database review (EXPLAIN, indexes, queue throughput).
- [ ] Observability (structured logs, metrics, alerting).
- [ ] Deployment documentation without container infrastructure.
- [ ] Backup and recovery strategy, including PostgreSQL and Redis responsibilities.
