# Roadmap

All planned application phases are implemented. The remaining items are external integrations or scale work that require a provider decision or production traffic data.

## Phase 1: Foundation ✅

- [x] Laravel 12 + PHP 8.3, native toolchain.
- [x] PostgreSQL and Redis configured natively (no Docker).
- [x] Inertia.js + Vue 3 + TypeScript + Tailwind 4.
- [x] Application shell, reusable components, responsive layout.
- [x] Config for plans, queues, retention, SSL thresholds and SSRF rules.
- [x] Health checks, security headers, tests and documentation.

## Phase 2: Authentication and workspaces ✅

- [x] Registration, login, logout, email verification, password reset.
- [x] Profile and password settings.
- [x] Login rate limiting and session regeneration.
- [x] Workspace CRUD and switching.
- [x] Email invitations and acceptance.
- [x] Owner/Admin/Member/Viewer roles and policies.
- [x] Owner protection from admin demotion/removal; explicit ownership transfer.
- [x] Workspace isolation tests.

## Phase 3: Monitor management ✅

- [x] Monitor CRUD, pause/resume, run-now.
- [x] Methods, headers, body, expected status/content, timeout, interval, thresholds.
- [x] Encrypted monitor headers and bodies.
- [x] Server-side plan limits (count and minimum interval).
- [x] SSRF-safe URL validation: schemes, credentials, DNS, private/reserved ranges, metadata, ports.
- [x] IP pinning, redirect revalidation, redirect cap, response size cap.
- [x] SSRF test suite.

## Phase 4: Monitoring engine ✅

- [x] Queue-based checks on the `monitoring` queue.
- [x] Scheduler dispatch with per-monitor Redis locks and atomic claiming.
- [x] Response time, status codes, content assertions, timeouts and connection errors.
- [x] Idempotent result persistence.
- [x] Job retries/timeout and structured logs.
- [x] Retention command.

## Phase 5: Incident management ✅

- [x] Failure and recovery thresholds.
- [x] Unique active incident per monitor via partial unique index.
- [x] Statuses and recovery transitions.
- [x] Incident timeline, error details and resolution history.
- [x] Acknowledge and lifecycle tests.

## Phase 6: Notifications ✅

- [x] Email and Telegram channels.
- [x] Queued delivery, retries and logs.
- [x] Workspace event toggles and per-user preferences.
- [x] Down, recovering, operational, incident created/resolved, SSL expiry.
- [x] Encrypted Telegram credentials; no secrets in frontend or logs.

## Phase 7: Dashboard and analytics ✅

- [x] Real overview metrics and active incidents.
- [x] Uptime and response-time charts.
- [x] Incident frequency and per-monitor breakdown.
- [x] 7/30/90-day ranges with SQL aggregation.
- [x] Paginated monitoring history and indexes.

## Phase 8: Advanced features ✅

- [x] SSL inspection, issuer/expiry display and alerts.
- [x] Public status pages with sanitized presentation.
- [x] Maintenance announcements.
- [x] Free-plan limits (5 monitors, 5-minute minimum interval).
- [x] Onboarding panel for new workspaces.
- [x] Maintenance windows that suppress alerts.
- [x] Webhook notifications for Slack, Discord and HTTP.
- [x] Private-network agents with hashed tokens and polling API.
- [ ] Billing, paid plans and payment provider integration are disabled for now. Schema and `PaymentGateway` remain in place for later.
- [x] Audit logs.
- [x] System administration.

## Phase 9: Production readiness ✅

- [x] Security review and SSRF/authorization tests.
- [x] Aggregate queries and database indexes.
- [x] Structured logs and health endpoint.
- [x] Native deployment documentation.
- [x] Backup/recovery documentation.
- [x] Retention and cleanup commands.

## Intentionally external / future

- [ ] Connect a real payment provider (Stripe/Paddle) behind `PaymentGateway`.
- [ ] Monthly partitioning of `monitor_results` when row volume requires it.
- [ ] Multi-region probe workers.
- [ ] SSO/SAML and SCIM provisioning.
- [ ] Webhook notification channel.
