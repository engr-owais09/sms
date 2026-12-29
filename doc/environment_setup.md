# EduCore SMS — Environment & Database Setup Guide

This guide documents the separation between development, isolated testing, schema migrations, and least-privilege runtime database access.

---

## 1. Database Isolation (Dev vs Testing)

- **Development DB:** `educore_saas` (configured in `.env`)
- **Automated Testing DB:** `educore_saas_testing` (configured in `phpunit.xml`)
- `phpunit.xml` forces `APP_ENV=testing`, `DB_DATABASE=educore_saas_testing`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, and `MAIL_MAILER=array` so running `php artisan test` never mutates development data.

---

## 2. Database Roles (`educore_migrator` vs `educore_app`)

PostgreSQL Row-Level Security (RLS) is bypassed by `SUPERUSER` or `BYPASSRLS` roles. Therefore:

1. **Migration / Schema Role (`pgsql` connection -> `educore_migrator`):**
   - Used exclusively by `php artisan migrate` and schema DDL operations.
2. **Runtime Application Role (`pgsql_app` connection -> `educore_app`):**
   - Non-superuser, no `BYPASSRLS` privilege.
   - Granted least-privilege `SELECT, INSERT, UPDATE, DELETE` via migration `0001_01_01_000051_grant_runtime_privileges_to_educore_app.php`.
   - Set `DB_APP_USERNAME=educore_app` and `DB_APP_PASSWORD=...` in `.env` so runtime queries enforce PostgreSQL RLS policies (`app.current_tenant_id`).

---

## 3. Local Verification Commands (Dry-Run CI)

```powershell
# Dependency security audit
composer audit

# Code style check
php vendor/bin/pint --test

# Full test suite against isolated educore_saas_testing
php artisan test
```

---

## 4. Super Admin & Pilot Seeding (No Hardcoded Credentials)

`RoleAndPermissionSeeder` seeds roles and permissions only; it no longer embeds a default Super Admin password.

- **Provision Super Admin interactively or via CLI options:**
  ```powershell
  php artisan educore:create-super-admin
  ```
  (Or set `EDUCORE_SUPER_ADMIN_EMAIL` and `EDUCORE_SUPER_ADMIN_PASSWORD` with at least 12 characters before running `RoleAndPermissionSeeder`.)
- **Seed local pilot campus (development/staging only, never production):**
  ```powershell
  php artisan educore:seed-pilot
  ```

---

## 5. Daily Local Run (Windows)

Run the development server on port **`8088`** (to avoid conflicts if port `8000` is used by another local app):

```powershell
# Start Laravel dev server
& "C:\laragon\bin\php\php-8.3.15-Win32-vs16-x64\php.exe" artisan serve --host=127.0.0.1 --port=8088

# Rebuild CSS/JS assets after frontend edits (in a separate terminal if needed)
npm run build
# or for hot-reload during UI development:
npm run dev
```

**Local URLs:**
- **Central Landing & Super Admin:** `http://127.0.0.1:8088/` and `http://127.0.0.1:8088/login`
- **Pilot Tenant Portal:** `http://pilot-lgs.localhost:8088/` and `http://pilot-lgs.localhost:8088/login`
- **Health Check:** `http://127.0.0.1:8088/health` (verifies database, cache, and storage connectivity)

---

## 6. Checking & Starting PostgreSQL on Windows

Use any of the following methods to check whether PostgreSQL is running locally:

```powershell
# 1. Check PostgreSQL Windows service status
Get-Service *postgres*

# 2. Start PostgreSQL if Status is Stopped (run PowerShell as Administrator)
Start-Service postgresql-x64-16

# 3. Verify TCP port 5432 is accepting connections
Test-NetConnection 127.0.0.1 -Port 5432
```

- **GUI option:** Press `Win + R`, type `services.msc`, locate **`postgresql-x64-16`**, and confirm Status is **Running** (right-click → **Start** if stopped).
- **App-level check:** Open `http://127.0.0.1:8088/health` — it reports `"database": "ok"` when Laravel can reach PostgreSQL cleanly.

---

## 7. Accessing Local PostgreSQL (pgAdmin 4, DBeaver & `psql`)

### Connection Settings (GUI Tools: pgAdmin 4 / DBeaver)

| Setting | Value |
| :--- | :--- |
| Host | `127.0.0.1` |
| Port | `5432` |
| Database | `educore_saas` |
| Username (Inspection / Admin) | `educore_migrator` |
| Password | Your `DB_PASSWORD` from local `.env` |

> **Why use `educore_migrator` for inspection?**  
> `educore_app` is restricted by PostgreSQL Row-Level Security (RLS). When you open tables in pgAdmin or DBeaver without setting `app.current_tenant_id`, `educore_app` hides tenant rows (looks empty!). Use **`educore_migrator`** in database GUI tools to inspect all records, and keep **`educore_app`** for the running Laravel app.

### Command Line (`psql`)

```powershell
# Set path if psql is not in PATH (adjust version folder if needed)
$psql = "C:\Program Files\PostgreSQL\16\bin\psql.exe"
& $psql -h 127.0.0.1 -p 5432 -U educore_migrator -d educore_saas
```

Useful quick commands inside `psql`:
- `\dt` — list all tables
- `\du` — list database roles (`educore_migrator` vs `educore_app`)
- `SELECT name, slug, status FROM tenants;` — list registered institutes
- `\q` — exit `psql`

