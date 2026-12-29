# EduCore — Developer Manual

Accurate engineering reference for setting up, extending, testing, and deploying the EduCore multi-tenant School & Academy Management System.

---

## 1. Tech Stack & Runtime Versions

Verified from `composer.json`, `package.json`, and `Dockerfile`:

| Layer | Technology | Version Constraint |
| :--- | :--- | :--- |
| Language | PHP | `^8.3` |
| Backend Framework | Laravel | `^13.17` |
| Reactive UI | Livewire | `^4.4` |
| Authorization / RBAC | `spatie/laravel-permission` | `^8.5` (team-scoped by `tenant_id`) |
| API Auth | `laravel/sanctum` | `^4.3` |
| Frontend CSS & Bundler | Tailwind CSS / Vite / `laravel-vite-plugin` | `^4.0.0` / `^8.0.0` / `^3.1` |
| Database | PostgreSQL (with Row-Level Security) | `16` |
| Cache / Queue / Session (Prod) | Redis (`phpredis`) | `7` |
| PDF Rendering | Direct headless Chromium CLI (`BrowsershotDriver`) | System Chrome / Chromium |
| Test Runner | PHPUnit | `^12.5.12` |
| Code Formatter | Laravel Pint | `^1.27` |

---

## 2. Repository Structure

```text
app/
  Console/Commands/     Artisan commands (backup, role audit, super-admin, exports, imports)
  Core/
    Audit/              TenantAuditLog model & audit services
    Cache/              Cache helpers
    Import/             Bulk CSV import/export utilities
    Localization/       SetLocaleAndDirection middleware (EN LTR / UR RTL)
    Notifications/      Notification helpers
    Printing/           PdfReportService & BrowsershotDriver
    Security/           Encryption & blind-index helpers
    Tenancy/            TenantContext, PostgresTenantContext, middleware, BelongsToTenant trait
  Http/
    Controllers/        Auth, AccountSecurity, HealthController
    Middleware/         RequestContext, IdleTimeout, PasswordChange, SecurityHeaders
  Modules/
    Academic/           Sessions, classes, sections, subjects, academy programs/courses/batches
    Attendance/         Timetable, clash guards, proxy substitution, roll call, leaves, analytics
    Exam/               Grading scales, terms, papers, marks, tabulation, academy assessments
    Finance/            GL, fiscal years, fee structures, vouchers, POS, shifts, expenses, refunds, concessions
    Institute/          Tenants, branches, domains, staff management, bulk CSV, portals, exports
    Onboarding/         Transactional OnboardingWizard
    Student/            SIS, guardians, encrypted PII, promotions, StudentDocument vault
    SuperAdmin/         Subscription plans, tenant billing, platform control plane
config/                 Laravel config (database.php defines pgsql & pgsql_app; app.php defines base_domain)
database/migrations/    PostgreSQL migrations including RLS policies & CHECK constraints
deploy/                 Production templates, Docker configs, DOCKER_SETUP.md
doc/                    Audits, runbooks, checklists, and manuals/
lang/en/sms.php         English UI translations
lang/ur/sms.php         Urdu (RTL) UI translations
resources/views/        Blade layouts, landing pages, Livewire views, portals, report PDFs
routes/web.php          Web & subdomain routes
routes/console.php      Scheduled Artisan commands
tests/Feature/          Feature, Livewire, security, RLS, PDF, and localization tests
```

---

## 3. Multi-Tenancy & PostgreSQL RLS Architecture

EduCore enforces **defense-in-depth** tenant isolation across PHP and PostgreSQL:

1. **Tenant Resolution (`app/Core/Tenancy/Middleware/IdentifyTenantBySubdomain.php`):**
   - Step 1: Checks custom verified domains via PostgreSQL function `public.resolve_tenant_id_by_domain(?)` (safe under RLS before `app.current_tenant_id` is set), falling back to `domains`.
   - Step 2: Matches subdomains against `config('app.base_domain', 'educore.test')` (plus `'localhost'` when `app()->environment(['local', 'testing'])`). Ignores reserved platform subdomains: `www`, `admin`, `super-admin`, `api`, `central`.
   - Blocks suspended tenants (`403`) and users whose `tenant_id` does not match the resolved tenant (except `isSuperAdmin()`).
   - Sets all three contexts simultaneously:
     - `app(TenantContext::class)->setTenant($tenant)`
     - `PostgresTenantContext::set($tenant->id, isLocal: false)`
     - `setPermissionsTeamId($tenant->id)` (and clears cached `roles`/`permissions` relations)
   - Clears all three contexts in `terminate()`.

2. **Dual PostgreSQL Database Roles (`config/database.php`):**
   - `pgsql` (`DB_USERNAME=educore_migrator`): Used **only** for migrations (`php artisan migrate --database=pgsql --force`) and full logical backups (`DB_CONNECTION=pgsql php artisan educore:backup-database`).
   - `pgsql_app` (`DB_APP_USERNAME=educore_app`): Runtime connection for web, queue workers, and scheduler. Created with `NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS`.
   - Always verify role integrity with `php artisan educore:verify-db-roles`.

3. **Eloquent & Transactions:**
   - Tenant-owned models use `App\Core\Tenancy\Traits\BelongsToTenant`.
   - Multi-step writes execute inside `TenantTransactionManager::run(...)`.
   - Queued jobs must capture and restore tenant context (`TenantContext`, `PostgresTenantContext`, `PermissionRegistrar`) before touching tenant records.

---

## 4. Middleware, Authentication, Sessions & Proxy Rules

Configured in `bootstrap/app.php`:

- **Trusted Proxies (opt-in):** Set `TRUSTED_PROXIES=*` (or comma-separated IPs) behind Nginx/Traefik/Cloudflare so `X-Forwarded-Proto` and `X-Forwarded-Host` are honored.
- **CSRF Exceptions:** Only `webhooks/payments/*` is exempted (signature-verified in `PaymentWebhookController`).
- **Web Middleware Append Order:**
  1. `IdentifyTenantBySubdomain`
  2. `RequestContextMiddleware` (attaches `X-Request-Id` and log context without PII)
  3. `SetLocaleAndDirection`
  4. `EnforceIdleSessionTimeout`
  5. `EnforcePasswordChangeMiddleware`
  6. `SecurityHeadersMiddleware`
- **Middleware Priority (critical):** `IdentifyTenantBySubdomain` runs before `RequireTenantWorkspace` (`tenant` alias), which runs before `Authenticate`. Do not reorder this list.
- **Host-Only Cookies:** Keep `SESSION_DOMAIN=null` so central domain and `*.sms.jwonders.com` cookies never collide.

---

## 5. Key Domain Invariants

- **Finance Double-Entry:** Every journal entry posted for invoices, payments, expenses, refunds, and shift variances must balance (`SUM(debits) == SUM(credits)`).
- **Maker-Checker Refunds:** The user who requests a refund cannot approve or disburse it.
- **Fee Categories & PostgreSQL Transactions:** Always validate `(tenant_id, code)` uniqueness before insert in Livewire/PostgreSQL flows to avoid aborting the active transaction (`SQLSTATE[25P02]`). Never echo raw `$e->getMessage()` in UI flash messages — log via `Log::error()` and display sanitized text.
- **Encrypted PII & Blind Indexing:** Sensitive fields (e.g., guardian CNIC/phone) rely on `APP_KEY` and deterministic lookups rely on `APP_BLIND_INDEX_KEY` (32+ bytes). Never rotate or lose these keys without a re-encryption plan.
- **PDF Rendering (`app/Core/Printing/Drivers/BrowsershotDriver.php`):**
  - Uses direct headless Chromium CLI (`--headless=new --disable-gpu --user-data-dir=<temp> --no-first-run --no-default-browser-check --disable-crash-reporter --print-to-pdf=...`) and cleans up temp files/profile directory in `finally`.
  - Respects `CHROMIUM_BINARY` and `CHROMIUM_NO_SANDBOX=true` (required in Docker Linux containers).
  - PDF templates under `resources/views/reports/` embed `resources/fonts/NotoNastaliqUrdu-Regular.ttf` as base64 (`$urduFontBase64`) and define explicit `@page` dimensions.

---

## 6. Localization, RTL & Theming

- **Translation Files:** All user-facing strings belong in `lang/en/sms.php` and `lang/ur/sms.php` using `__('sms.<group>.<key>')`.
- **Keep Labels Plain & Professional:** Avoid developer jargon (`RBAC`, `PII`, `GL`, `RLS`, `Maker-Checker`) inside tenant-facing views.
- **Locale & Direction:** `SetLocaleAndDirection` switches `?lang=en` / `?lang=ur` in session and exposes `$currentLocale` and `$currentDirection`.
- **RTL Phone / Code Rule:** Always wrap phone numbers (e.g., `+923001122334`) and LTR codes inside `<span dir="ltr" class="inline-block">` so `+` does not flip in Urdu RTL.
- **Responsive Header Breakpoint:** Desktop nav displays at `xl:` (`>= 1280px`); viewports `< 1280px` use the accessible mobile drawer (`#mobile-menu-toggle` / `#mobile-navigation-drawer`) to prevent tablet nav wrapping.
- **Theming:** `resources/views/layouts/app.blade.php` supports `data-theme="dark|light"` (`?theme=dark|light`) and tenant `--brand-primary` hex color validated via regex.

---

## 7. Local Development Setup

### Prerequisites
- PHP 8.3+ (`pdo_pgsql`, `pgsql`, `mbstring`, `xml`, `bcmath`, `intl`, `zip`, `gd`)
- Composer 2+
- Node.js 20+ & npm
- PostgreSQL 16 (databases: `educore_saas` and `educore_saas_testing`)
- Google Chrome / Chromium (for PDF rendering)

### Setup Steps
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Configure DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_BLIND_INDEX_KEY, SESSION_DOMAIN=null
php artisan migrate --database=pgsql --force
php artisan db:seed --class=RoleAndPermissionSeeder
php artisan educore:create-super-admin
npm run build
php artisan serve --host=127.0.0.1 --port=8088
```

> **Windows Tip:** Use port `8088` locally if port `8000` is used by another project. Add `127.0.0.1 pilot-lgs.localhost` only if needed; modern browsers resolve `*.localhost` to `127.0.0.1` automatically. `IdentifyTenantBySubdomain` supports `.localhost` in `local` and `testing` environments.

### Checking PostgreSQL & Local Database Access (Windows)
```powershell
# Check or start local PostgreSQL service
Get-Service *postgres*
Start-Service postgresql-x64-16
Test-NetConnection 127.0.0.1 -Port 5432

# Connect via psql CLI (use educore_migrator for inspection; educore_app enforces RLS and hides rows without tenant context)
& "C:\Program Files\PostgreSQL\16\bin\psql.exe" -h 127.0.0.1 -p 5432 -U educore_migrator -d educore_saas
```
For pgAdmin 4 / DBeaver, connect to `127.0.0.1:5432`, database `educore_saas`, username `educore_migrator`, using `DB_PASSWORD` from `.env`. Full instructions live in `doc/environment_setup.md`.

---

## 8. Testing & CI

### Running Tests
```bash
# Clear config cache if needed and run full suite
php artisan test

# Run a single test file
php artisan test tests/Feature/PdfAndFeeStructureRegressionTest.php

# Code style check
./vendor/bin/pint --test
```

- **Current Baseline:** **223 tests passed, 0 failed, 1,821 assertions**.
- **PostgreSQL Testing Requirements:**
  - Always check PostgreSQL `CHECK` constraints in migrations before inventing fixture values (e.g., `grading_scales.scale_type IN ('percentage', 'gpa')`, `exam_marks.status IN ('draft', 'submitted', 'verified')`).
  - Always test cross-tenant isolation (`404`/`403`) with **two** provisioned tenants wherever tenant-owned IDs appear in routes or Livewire actions.
  - Set `TenantContext`, `PostgresTenantContext`, and `PermissionRegistrar::setPermissionsTeamId($tenant->id)` explicitly in `setUp()`.
- **CI Pipeline (`.github/workflows/ci.yml`):** Runs on pushes/PRs to `main` and `develop` using PostgreSQL 16 (`educore_saas_testing`), executes `composer audit`, `npm audit --audit-level=high`, `php artisan migrate --force`, `php artisan test`, and Pint check.

---

## 9. Artisan Commands & Scheduler

### Key Custom Commands (`app/Console/Commands/`)

| Command | Purpose |
| :--- | :--- |
| `educore:create-super-admin` | Create/update platform Super Admin interactively or via env vars (no hardcoded defaults) |
| `educore:verify-db-roles` | Verify `educore_app` is non-superuser, `NOBYPASSRLS`, and distinct from `educore_migrator` |
| `educore:backup-database` | Run `pg_dump -Fc` with retention pruning (`--retention-days`, `--output`, `--dry-run`) |
| `educore:process-trial-expiry` | Process expired tenant trials |
| `educore:process-subscriptions` | Process overdue subscription lifecycle (`--grace-days=7`) |
| `educore:cleanup-exports` | Remove temporary export archives (`--hours=24`) |
| `educore:migrate-documents-to-s3` | Preview/migrate local documents to S3 (`--dry-run`) |
| `educore:purge-offboarded-tenants` | Purge soft-deleted tenants past retention (`--retention-days=30`) |
| `educore:seed-pilot` | Local dev/pilot demo data only (**never run in production**) |
| `educore:seed-synthetic` | Synthetic load-test data (`--tenants`, `--students`) |
| `finance:benchmark-pdf` | Benchmark PDF engine throughput |

### Scheduled Tasks (`routes/console.php`)

| Schedule (Daily UTC) | Command |
| :--- | :--- |
| `00:30` | `educore:process-trial-expiry` |
| `02:00` | `educore:backup-database --retention-days=14` |
| `03:00` | `educore:verify-db-roles` |
| `04:00` | `educore:cleanup-exports --hours=24` |

---

## 10. Docker & Production Deployment Reference

The production Docker stack (`Dockerfile`, `docker-compose.yml`, `deploy/`) runs 6 services on `educore_net`:

| Service | Image / Target | Responsibility |
| :--- | :--- | :--- |
| `postgres` | `postgres:16-alpine` | Primary DB; runs `deploy/docker/postgres/init-roles.sh` on first init to create `educore_app` |
| `redis` | `redis:7-alpine` | Cache, sessions, and queues (`--appendonly yes`) |
| `app` | `Dockerfile` (`app`) | PHP 8.3-FPM + Redis + PostgreSQL + Chromium + Noto Nastaliq Urdu (`shm_size: 512m`) |
| `worker` | `Dockerfile` (`app`) | `php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=120` |
| `scheduler` | `Dockerfile` (`app`) | `php artisan schedule:work` |
| `web` | `Dockerfile` (`web`, Nginx 1.27) | Serves `/build/` assets & proxies PHP to `app:9000` |

**Deployment Golden Rules:**
- Generate `APP_KEY`, `APP_BLIND_INDEX_KEY`, `DB_PASSWORD`, and `DB_APP_PASSWORD` **before** the first `docker compose up -d --build`.
- Run migrations explicitly with `--database=pgsql --force` and verify roles with `educore:verify-db-roles`.
- Run full logical backups with `DB_CONNECTION=pgsql` so RLS does not hide tenant rows.
- Never run `migrate:fresh`, `migrate:reset`, `educore:seed-pilot`, or `docker compose down -v` in production.
- For nested subdomains like `*.sms.jwonders.com`, the TLS certificate must explicitly cover both `sms.jwonders.com` and `*.sms.jwonders.com`.
- Full server instructions: `deploy/DOCKER_SETUP.md` and `deploy/README.md`.
- **Live DB Inspection:** Check status with `docker compose ps` and `docker compose exec postgres pg_isready -U educore_migrator -d educore_saas`. Connect via CLI (`docker compose exec postgres psql -U educore_migrator -d educore_saas`) or an SSH tunnel (`ssh -L 5433:127.0.0.1:5432 root@<SERVER_IP>`) to pgAdmin/DBeaver — never expose port `5432` publicly.

---

## 11. Contributor Do-Not-Break Checklist

Before opening a PR:
- [ ] Every new tenant-owned table includes `tenant_id`, RLS policy, and grants to `educore_app`.
- [ ] Every new Livewire/controller action checks authorization server-side (`permission:` middleware or policy) and verifies record ownership by `tenant_id`.
- [ ] Every new UI string exists in both `lang/en/sms.php` and `lang/ur/sms.php` with plain, professional wording.
- [ ] Any phone numbers or codes inside RTL views use `dir="ltr"`.
- [ ] Any schema changes are additive/backward-compatible (expand/contract).
- [ ] `npm run build` succeeds when Tailwind classes change.
- [ ] `php artisan test` passes cleanly with regression tests covering two-tenant isolation.
