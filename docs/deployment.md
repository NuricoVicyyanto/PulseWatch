# Deployment and operations (native, no Docker)

PulseWatch runs as a standard Laravel application on the host: PHP-FPM (or `php artisan serve` for small installs), PostgreSQL, Redis, queue workers and the scheduler. No container runtime is required or supported by this guide.

## Topology

| Component | Recommendation |
|---|---|
| Web server | nginx + PHP-FPM 8.3 (or IIS/FrankenPHP if required) |
| Database | PostgreSQL 15+ with daily backups |
| Cache/queue/session | Redis 7+ with persistence enabled |
| Queue workers | 1+ monitoring worker, 1+ notification worker |
| Scheduler | `php artisan schedule:run` every minute via cron/Task Scheduler |
| TLS | Reverse proxy or nginx with a valid certificate |

## Environment

Set at minimum:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pulsewatch.example.com
APP_FORCE_HTTPS=true
TRUSTED_PROXIES=127.0.0.1
APP_KEY=base64:...

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pulsewatch
DB_USERNAME=pulsewatch
DB_PASSWORD=...
DB_SSLMODE=prefer

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=...
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true

PULSEWATCH_REQUIRE_EMAIL_VERIFICATION=true

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=alerts@example.com
```

Keep `APP_KEY` backed up: encrypted monitor headers/bodies and Telegram tokens cannot be decrypted without it.

## Release procedure

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=PlanSeeder --force
npm ci
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
php artisan pulsewatch:doctor
```

Create the first administrator after registering the account:

```bash
php artisan users:promote admin@example.com
```

Restart queue workers after every deploy (`php artisan queue:restart`).

## Queue workers

Run with a process supervisor. Monitoring and notifications must be separate so slow checks cannot delay alerts.

Systemd (Linux):

```ini
# /etc/systemd/system/pulsewatch-monitoring.service
[Unit]
Description=PulseWatch monitoring worker
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/pulsewatch
ExecStart=/usr/bin/php artisan queue:work redis --queue=monitoring --sleep=1 --tries=3 --timeout=90
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Duplicate with `--queue=notifications` and `--queue=default`. On Windows, use NSSM or Task Scheduler with the same commands.

## Scheduler

Linux cron:

```
* * * * * cd /var/www/pulsewatch && php artisan schedule:run >> /dev/null 2>&1
```

`schedule:run` executes:

- `monitors:dispatch` every minute (Redis locks, atomic claim);
- `monitors:scan-ssl` hourly;
- `monitors:prune` daily at 02:15.

For a single machine, run one scheduler. The commands use `onOneServer()` and will use Redis atomic locks.

## Agents

Agents run inside customer networks and poll the central API. Run `php artisan agent:run --server=https://pulsewatch.example.com --token=...` under systemd or Task Scheduler. Tokens are hashed at rest and shown once; rotate them from the workspace Agents page. Agent checks allow private addresses but still block cloud metadata endpoints. Use HTTPS for the agent API.

## Health and observability

- `/health` returns 200 when PostgreSQL and Redis respond, 503 otherwise. Point your uptime checker at it.
- `/up` is Laravel's built-in health route.
- Application logs: `storage/logs/laravel.log` (JSON or daily channels recommended).
- Monitor checks log `monitor.checked` with monitor/workspace IDs, status, code, latency and error type. Headers/bodies are never logged.
- Notification delivery is queryable in `notification_logs`.
- Sensitive actions are queryable in `audit_logs`.

## Backup and recovery

### PostgreSQL

Daily logical backup:

```bash
pg_dump -Fc -h 127.0.0.1 -U pulsewatch pulsewatch > /backups/pulsewatch-$(date +%F).dump
```

Retain at least 14 daily + 4 weekly copies off-host. Restore:

```bash
createdb -h 127.0.0.1 -U pulsewatch pulsewatch_restore
pg_restore -h 127.0.0.1 -U pulsewatch -d pulsewatch_restore /backups/pulsewatch-2026-01-01.dump
```

Test restores quarterly.

### Redis

Redis holds sessions, cache, queue payloads and locks. It is not the system of record, but losing it:

- logs out users (sessions),
- loses queued jobs (checks will be re-scheduled; notifications may be lost).

Enable AOF (`appendonly yes`) for queue durability, or accept replay loss. Back up the Redis dump if using persistence:

```bash
redis-cli BGSAVE
cp /var/lib/redis/dump.rdb /backups/redis-$(date +%F).rdb
```

### Application

Back up `.env` and `APP_KEY` to a secret manager. Monitor result binaries/assets live in the repository/build, not user uploads.

## Security checklist

- [ ] `php artisan pulsewatch:doctor` reports no FAIL items.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] HTTPS only, `SESSION_SECURE_COOKIE=true`, HSTS via the security header middleware.
- [ ] Strong PostgreSQL and Redis passwords; bind both to localhost/private network.
- [ ] Firewall: expose only 80/443; block 5432 and 6379 publicly.
- [ ] `APP_KEY` stored in a secret manager and included in backups.
- [ ] Queue workers run as an unprivileged user.
- [ ] Log rotation and alerting on 5xx/queue failures.
- [ ] Restrict `/admin` to administrators (enforced in the app) and protect the host account.
- [ ] Review `config/pulsewatch.php` SSRF ranges for your infrastructure and add internal CIDRs you use.
- [ ] CSP and HSTS are enabled automatically in production; verify with browser devtools.
- [ ] Keep the monitoring egress path separate from management networks where possible.

## Scaling notes

- Add monitoring workers before increasing intervals. Queue concurrency is controlled by the number of worker processes.
- At high volume, partition `monitor_results` by month and roll up daily uptime into aggregates.
- Redis locks (`monitors:dispatch`, `WithoutOverlapping`, SSL alerts) require a shared Redis when running multiple hosts.
- Keep scheduler leadership on one node (`onOneServer`).

## Billing

Billing is disabled for now. Every workspace uses the free plan (5 monitors, 5-minute interval). The `PaymentGateway` interface and billing tables remain for a later provider integration. Do not re-enable paid plans without implementing a provider and invoice flow.
