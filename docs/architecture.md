# Architecture

PulseWatch starts as a **modular monolith**. Modules are separated by responsibility and namespace, not by network boundaries. This keeps transactions simple and avoids premature microservices while preserving a path to extraction if load demands it.

## Modules

| Module | Responsibilities | Primary location |
|---|---|---|
| Authentication | Registration, login, verification, password reset, sessions | `routes/auth.php`, `app/Http/Controllers/Auth`, `app/Http/Requests/Auth` |
| User management | Profile, account settings | `app/Models/User.php`, `app/Http/Controllers/Settings` |
| Workspace management | Workspaces, membership, active workspace | `app/Models/Workspace.php`, `app/Services/Workspaces` |
| RBAC | Owner / Admin / Member / Viewer, policies, gates | `app/Enums/WorkspaceRole.php`, `app/Policies` |
| Monitor management | Monitor CRUD and validation | `app/Http/Controllers/MonitorController.php`, `app/Services/Monitors` |
| Monitoring engine | Scheduling, safe HTTP execution, retries | `app/Jobs`, `app/Services/Monitoring`, `app/Console/Commands` |
| Monitoring results | Result persistence, retention, aggregation | `app/Models/MonitorResult.php`, `app/Services/Monitoring` |
| Incident management | Detection, lifecycle, timeline | `app/Services/Incidents`, `app/Models/Incident.php` |
| Notification management | Channels, preferences, delivery logs | `app/Notifications`, `app/Services/Notifications` |
| Analytics | Uptime, response time, incident trends | `app/Services/Analytics` |
| Public status pages | Read-only public presentation | `app/Http/Controllers/StatusPageController.php` |
| Subscription and billing | Plans, limits, usage, gateway abstraction | `app/Services/Billing`, `app/Models/Subscription.php` |
| Audit logs | Sensitive action trail | `app/Services/Audit`, `app/Models/AuditLog.php` |
| System administration | Platform-level administration | `app/Http/Controllers/Admin` |

## Request flow

```
HTTP request
  → middleware (session, CSRF, Inertia, security headers)
  → Form Request validation
  → Controller (thin)
  → Policy / Gate authorization
  → Service (business rules, transactions)
  → Model / database
  → Inertia response
```

Long-running work never happens inside a controller:

```
Scheduler (every minute)
  → dispatch CheckMonitor job per due monitor
  → Redis locking prevents duplicate checks
  → SafeHttpClient resolves + validates the destination
  → MonitorResult persisted
  → IncidentDetector evaluates thresholds
  → Notification jobs dispatched per channel
```

## Queues

| Queue | Purpose | Notes |
|---|---|---|
| `monitoring` | HTTP checks and incident evaluation | Dedicated workers, strict timeouts |
| `notifications` | Email and Telegram delivery | Retried independently |
| `default` | Everything else | Low latency |

Queue names are configured in `config/pulsewatch.php` and `.env`.

## Database design (target)

All primary keys are UUIDs. Every workspace-owned table carries `workspace_id` and is indexed for workspace-scoped queries.

| Table | Key columns | Notes |
|---|---|---|
| `users` | id, name, email, password | Email unique |
| `workspaces` | id, name, slug, owner_id | Slug unique |
| `workspace_members` | workspace_id, user_id, role | Unique pair; role enum |
| `plans` | id, key, name, max_monitors, min_interval_minutes, price_cents | Seeded from config |
| `subscriptions` | id, workspace_id, plan_id, status, period bounds | One active per workspace |
| `monitors` | id, workspace_id, name, url, method, headers (encrypted), body (encrypted), expected_status, expected_content, timeout, interval, failure_threshold, recovery_threshold, enabled, status | Index `(workspace_id, enabled, next_check_at)` |
| `monitor_results` | id, monitor_id, workspace_id, checked_at, status, status_code, response_time_ms, error_type, error_message, ssl_expires_at | Index `(monitor_id, checked_at)`; retention 90 days |
| `incidents` | id, workspace_id, monitor_id, status, started_at, resolved_at, failure_count | Partial unique index for one active incident per monitor |
| `incident_events` | id, incident_id, type, message, occurred_at | Timeline |
| `notification_channels` | id, workspace_id, type, config (encrypted), enabled | Email / Telegram |
| `notification_preferences` | id, workspace_id, user_id, event, channel_id, enabled | Granular opt-in |
| `notification_logs` | id, workspace_id, incident_id, channel_id, event, status, error, sent_at | Delivery audit |
| `status_pages` | id, workspace_id, name, slug, is_public | Slug unique |
| `status_page_monitors` | status_page_id, monitor_id, display_order | Pivot |
| `usage_records` | id, workspace_id, metric, value, recorded_at | Billing / limits |
| `audit_logs` | id, workspace_id, user_id, action, subject_type, subject_id, metadata, ip_address | Append-only |

### Indexing and volume

- `monitor_results (monitor_id, checked_at DESC)` for history and charts.
- `monitors (workspace_id, enabled, next_check_at)` for due-monitor polling.
- `incidents (workspace_id, status, started_at DESC)` for dashboards.
- Aggregate before pruning. Partition `monitor_results` by month only when row counts justify it; do not add partitioning in the initial schema.

## SSRF model

All monitoring traffic goes through one `SafeHttpClient` service:

1. Accept only `http` and `https` schemes.
2. Resolve the hostname and reject blocked hosts.
3. Reject loopback, private, link-local, multicast, reserved and cloud-metadata addresses (IPv4 and IPv6, including IPv4-mapped IPv6).
4. Pin the validated IP for the request where possible.
5. Disable automatic redirects and revalidate every hop, with a maximum of 3 redirects.
6. Enforce connection and total timeouts and a response size cap.
7. Never log headers, bodies or credentials.

Block lists live in `config/pulsewatch.php` so they can be extended without code changes.

## Authorization model

- Every workspace-scoped query filters by the authenticated user's memberships.
- Policies receive the workspace and membership, not just the model.
- Role hierarchy: Owner > Admin > Member > Viewer.
- An Admin can never demote or remove the Owner; ownership transfer is explicit.
- Server-side enforcement is mandatory; UI hiding is cosmetic only.
