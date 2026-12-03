# Local development (Windows, native services)

PulseWatch does not use Docker. This document records the exact native setup used on the development workstation and how to reproduce it.

## Verified toolchain

| Tool | Version | Path |
|---|---|---|
| PHP | 8.3.36 NTS | `C:\tools\php83\php.exe` |
| Composer | 2.11.3 | `C:\ProgramData\ComposerSetup\bin\composer` |
| Node.js | 24.21.0 | `C:\Program Files\nodejs\node.exe` |
| npm | 11.19.0 | `C:\Program Files\nodejs\npm.cmd` |
| PostgreSQL | 18.7 | `C:\Program Files\PostgreSQL\18\bin` |
| Redis | 5.0.14.1 (portable) | `C:\tools\redis` |

PHP extensions in use: `pdo_pgsql`, `pgsql`, `openssl`, `curl`, `mbstring`, `fileinfo`. The `redis` PHP extension is **not** installed, so the application uses `predis/predis` (`REDIS_CLIENT=predis`).

## PostgreSQL

Two clusters are available on this machine:

1. **Existing service** `postgresql-x64-18` on port **5432**. Its `postgres` password is unknown, so PulseWatch does not use it by default. To use it, create a role/database with an administrator account and point `.env` at port 5432.
2. **Dedicated PulseWatch dev cluster** on port **5433**, created with trust authentication and limited to local connections. This is what the checked-in local `.env` targets.

Start / stop the dev cluster:

```bash
"C:/Program Files/PostgreSQL/18/bin/pg_ctl.exe" \
  -D "C:/Users/User/AppData/Local/PulseWatch/pgdata" \
  -o "-p 5433" \
  -l "C:/Users/User/AppData/Local/PulseWatch/pg.log" \
  start

"C:/Program Files/PostgreSQL/18/bin/pg_ctl.exe" \
  -D "C:/Users/User/AppData/Local/PulseWatch/pgdata" \
  stop
```

Connect:

```bash
"C:/Program Files/PostgreSQL/18/bin/psql.exe" -h 127.0.0.1 -p 5433 -U pulsewatch -d pulsewatch
```

Create the databases if they are missing:

```bash
"C:/Program Files/PostgreSQL/18/bin/createdb.exe" -h 127.0.0.1 -p 5433 -U pulsewatch pulsewatch
"C:/Program Files/PostgreSQL/18/bin/createdb.exe" -h 127.0.0.1 -p 5433 -U pulsewatch pulsewatch_test
```

`initdb` was run with `--auth=trust`, which is acceptable only because the cluster listens on localhost for development. For a shared or production deployment, use `scram-sha-256`, a strong password and TLS, and set `DB_PASSWORD`, `DB_SSLMODE` accordingly.

## Redis

Memurai's MSI failed to install without elevation (Windows Installer error 1603), so the portable community build is used.

Start it:

```bash
C:/tools/redis/redis-server.exe --port 6379 --save "" --appendonly no
```

Verify:

```bash
C:/tools/redis/redis-cli.exe ping   # PONG
```

Persistence is disabled for development speed. For durable local state, remove `--save "" --appendonly no` or run with `redis.windows.conf`.

To run Redis as a Windows service, install Memurai Developer from an elevated shell:

```powershell
winget install --id Memurai.MemuraiDeveloper --accept-package-agreements
```

Then point `.env` at the same host/port. Do not install Docker as a workaround.

## Application setup

```bash
composer install
cp .env.example .env         # then edit DB_PORT/DB_PASSWORD for your cluster
php artisan key:generate
npm install
php artisan migrate --seed
```

The seeder installs the four plans and a populated demo workspace:

| Account | Email | Password | Role |
|---|---|---|---|
| Demo operator | `demo@pulsewatch.test` | `password` | Owner + admin |
| Admin | `admin@pulsewatch.test` | `password` | Admin |
| Member | `member@pulsewatch.test` | `password` | Member |
| Viewer | `viewer@pulsewatch.test` | `password` | Viewer |

Reset to a clean demo at any time (drops all data):

```bash
php artisan migrate:fresh --seed
```

New registrations must verify their email. With the local `log` mailer, the signed link is written to `storage/logs/laravel.log`; search for `verify-email`. Password reset links appear there too.

## Running the stack

Open four terminals in the repository root:

```bash
# 1. HTTP server
php artisan serve

# 2. Frontend with HMR
npm run dev

# 3. Queue worker (monitoring first, then notifications)
php artisan queue:work --queue=monitoring,notifications,default --tries=3 --timeout=90

# 4. Scheduler (dispatches due monitors, SSL scan, retention)
php artisan schedule:work

# Optional, inside a private network (token from Agents page)
php artisan agent:run --server=http://localhost:8000 --token=pw_agent_...
```

Without `npm run dev`, run `npm run build` once so the Blade template can resolve Vite assets.

Useful URLs:

- <http://localhost:8000> - dashboard
- <http://localhost:8000/health> - JSON infrastructure health
- <http://localhost:8000/up> - Laravel health endpoint

## Tests

`phpunit.xml` points at the `pulsewatch_test` database on port 5433 so tests never touch development data.

```bash
php artisan test
./vendor/bin/pint
npm run typecheck
npm run build
```

If your PostgreSQL setup differs, override the `DB_*` values in `phpunit.xml` or in a local `phpunit.xml` copy that is not committed.

## Troubleshooting

| Symptom | Fix |
|---|---|
| `could not find driver` | Enable `pdo_pgsql` in `php.ini` and restart the shell. |
| `SQLSTATE[08006] connection refused` | Start the PostgreSQL cluster (port 5433 for the dev cluster). |
| `Connection refused [tcp://127.0.0.1:6379]` | Start Redis. |
| `Vite manifest not found` | Run `npm run build` or start `npm run dev`. |
| Stale configuration | `php artisan config:clear`. |
| Queue jobs not running | Check `php artisan queue:work --queue=monitoring,notifications,default`. |
| Alerts stuck as `pending` | Start the notification queue worker. |
| Monitoring not running | Start `php artisan schedule:work`. |
| Verification email missing | Check `storage/logs/laravel.log` (local `log` mailer). |
| Port 8000 busy | `php artisan serve --port=8001`. |
