# Architecture

PulseWatch is a **modular monolith**: domains are separated by namespace and responsibility, deployed as one Laravel application. Transactions stay simple, there is no premature network boundary, and modules can be extracted later if load demands it.

## Modules

| Module | Responsibilities | Location |
|---|---|---|
| Authentication | Registration (auto free workspace), login, optional verification, reset, sessions | `app/Http/Controllers/Auth`, requests, routes |
| User management | Profile, password, account settings | `SettingsController` |
| Workspace management | Workspaces, switching, invitations, membership | `app/Services/Workspaces`, `WorkspaceController` |
| RBAC | Owner/Admin/Member/Viewer, policies, gates | `app/Enums/WorkspaceRole.php`, `app/Policies` |
| Monitor management | CRUD, validation, pause/resume, plan limits, agent assignment | `app/Http/Controllers/Workspaces/MonitorController.php` |
| Monitoring engine | Scheduling, safe HTTP checks, retries, SSL | `app/Jobs`, `app/Services/Monitoring`, console commands |
| Monitoring results | Persistence, history, retention | `MonitorResult`, prune command |
| Incident management | Thresholds, lifecycle, timeline, manual notes, duplicates, maintenance suppression | `IncidentManager`, `MaintenanceWindow` |
| Agents | Private-network checks, token auth, job polling | `Agent`, `AgentApiController`, `agent:run` |
| Notification management | Email/Telegram/webhook, preferences, delivery logs | `NotificationService`, jobs, notifications |
| Analytics | Uptime, latency and incident aggregates | `AnalyticsService` |
| Public status pages | Sanitized public presentation, announcements | `PublicStatusPageController`, `StatusPages/*` |
| Subscription and billing | Free-plan limits; billing UI disabled | `app/Services/Billing` |
| Audit logs | Sensitive action trail | `AuditLogger`, `AuditLogController` |
| System administration | Platform stats and administrator management | `AdminController` |

## Request flow

```
HTTP request
  → session, CSRF, Inertia, security headers
  → resolved workspace binding + EnsureWorkspaceMember
  → Form Request validation
  → Controller (thin)
  → Policy / Gate authorization
  → Service (business rules, transactions, audit)
  → Eloquent / PostgreSQL
  → Inertia response (typed Vue page)
```

Long-running work never runs in a web request.

## Monitoring lifecycle

```
schedule:work (every minute)
  → monitors:dispatch
      → select enabled monitors with next_check_at <= now
      → Cache::lock per monitor
      → atomic UPDATE ... WHERE next_check_at <= now
      → CheckMonitor::dispatch on "monitoring" queue
  → worker: CheckMonitor
      → WithoutOverlapping(monitor id)
      → SafeHttpClient::check
          → UrlValidator (scheme, host, DNS, IP ranges, port)
          → Guzzle with CURLOPT_RESOLVE pinning the validated IP
          → manual redirect loop, revalidated each hop, max 3
          → 1 MiB body cap
          → SslInspector for HTTPS
      → MonitorCheckService (row lock)
          → MonitorResult
          → consecutive counters and monitor status
          → IncidentManager (failure/recovery thresholds)
      → NotificationService (after commit)
          → notification_logs + queued email/Telegram jobs
```

### Duplicate and race protection

- Redis lock + atomic claim prevents duplicate scheduler dispatch.
- `WithoutOverlapping` prevents concurrent checks of one monitor.
- `SELECT ... FOR UPDATE` serializes failure/recovery transitions.
- A PostgreSQL partial unique index (`resolved_at IS NULL`) guarantees one active incident per monitor.
- Incident creation catches the unique violation inside a savepoint, so concurrent inserts degrade safely.

### Job failure handling

- `CheckMonitor`: 3 tries, 90s timeout, dedicated queue.
- HTTP failures (timeouts, 5xx, content mismatch) are recorded as results, not job failures.
- Unexpected exceptions retry with backoff.
- Notifications: 3 tries, 30s backoff, per-channel logs.

## Queues

| Queue | Purpose |
|---|---|
| `monitoring` | HTTP checks and incident evaluation |
| `notifications` | Email and Telegram delivery |
| `default` | Everything else |

Names are configurable in `config/pulsewatch.php` and `.env`. Run workers independently so a slow target cannot starve alerts.

## SSRF model

1. Only `http` and `https`.
2. No embedded credentials in URLs.
3. Reject blocked hostnames and single-label hosts.
4. Resolve A/AAAA records; reject when resolution fails.
5. Reject loopback, private, link-local, CGNAT, multicast, reserved and metadata ranges (IPv4, IPv6 and IPv4-mapped IPv6).
6. Reject blocked ports (SSH, SMTP, PostgreSQL, Redis, MongoDB, etc.).
7. Pin the validated IP with curl's `CURLOPT_RESOLVE` to defeat DNS rebinding.
8. Disable automatic redirects; revalidate every `Location`, cap at 3.
9. Strip `Authorization`, `Cookie` and `Proxy-Authorization` on cross-host redirects.
10. Cap the response body at 1 MiB and enforce connection/total timeouts.
11. Never persist or log request headers/bodies in errors.

## Authorization model

- Every workspace route uses `EnsureWorkspaceMember`; non-members receive 403.
- Policies receive the acting user and the model's workspace:
  - Superadmin: platform owner. Opens every workspace, manages all users, can suspend or delete accounts and workspaces.
  - Owner: full control of one workspace, ownership transfer.
  - Admin: monitors, status pages, team, notifications, audit logs.
  - Member: monitors, incidents, status pages.
  - Viewer: read-only.
- Admins cannot modify/remove other admins or the owner.
- Owners cannot be demoted or removed; ownership transfer is an explicit owner action.
- All checks are server-side; hidden UI is cosmetic only.

## Database design

UUID primary keys throughout (Laravel `HasUuids`).

| Table | Purpose / key indexes |
|---|---|
| `users` | UUID, email unique, `is_admin` |
| `workspaces` | slug unique, owner FK, settings JSONB |
| `workspace_members` | unique `(workspace_id,user_id)`, role |
| `workspace_invitations` | unique `(workspace_id,email)`, token, expiry |
| `plans` | string key, monitor/interval limits |
| `subscriptions` | one per workspace, plan FK |
| `subscription_invoices` | billing history |
| `monitors` | interval/thresholds, encrypted headers/body, TLS metadata; indexes `(workspace_id,is_enabled)`, `(is_enabled,next_check_at)` |
| `monitor_results` | `(monitor_id,checked_at)`, `(workspace_id,checked_at)`, status indexes |
| `incidents` | active unique per monitor, workspace/status/started index |
| `incident_events` | timeline |
| `notification_channels` | encrypted config, type/name unique per workspace |
| `notification_preferences` | per-user event toggles, expression unique index |
| `notification_logs` | delivery audit, incident/event index |
| `status_pages` | slug unique, visibility |
| `status_page_monitors` | ordered pivot |
| `status_page_announcements` | maintenance/info messages, active window |
| `maintenance_windows` | per-monitor alert suppression windows |
| `agents` | hashed tokens, heartbeat, workspace scope |
| `usage_records` | metric snapshots |
| `audit_logs` | append-only action trail |

### Query strategy

- Dashboard: single aggregate over the last 30 days + 10 recent results.
- Analytics: `date_trunc` aggregates grouped by day; no result rows loaded into PHP.
- Monitor list: one grouped aggregate for all monitors on the page.
- Monitor detail: paginated results (30 per page).
- Status page: selected monitors only, 90-day uptime, last 30 days of incidents.
- Retention prunes in batches of 1000.

Partition `monitor_results` monthly only when row counts justify it; index and retention are sufficient initially.

## Notification pipeline

```
Domain event → NotificationService
  → check workspace event toggle
  → verified members (email) with per-user preference
  → enabled Telegram channels
  → notification_logs (pending)
  → SendEmailAlert / SendTelegramAlert jobs
  → retry 3× → sent/failed + error
```

Credentials are encrypted with Laravel's `encrypted:array` cast and hidden from serialization. Webhook payloads can be signed with HMAC SHA256. Agents use hashed tokens and a workspace-scoped polling API.

## Public status pages

Only sanitized fields cross the public boundary:

- page name, description, announcement text;
- monitor name, status, 90-day uptime, last-check timestamp;
- monitor name, incident status/timestamps/duration.

Never exposed: URLs, headers, bodies, tokens, internal errors, workspace members or billing data. Private pages return 404.

## Subscription enforcement

`config/pulsewatch.php` defines the free plan: 5 monitors and a 5-minute minimum interval. `PlanLimitService` enforces both on create/update. Every workspace subscription is forced to the free plan by migration, and the subscription UI/routes are disabled until billing returns.

`PaymentGateway` is the integration seam. The default `ManualPaymentGateway` applies changes without charging and records `manual` as the reference. No provider credentials or fabricated API calls are included.
