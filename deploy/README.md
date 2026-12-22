# EduCore SaaS — Ubuntu 24.04 LTS Production Deployment Runbook

This directory provides hardened, zero-secret templates for deploying EduCore SaaS to staging or production.

## Contents
- `deploy/.env.production.example` — Hardened environment template (`pgsql_app`, Redis, S3, SMTP, HTTPS cookies)
- `deploy/nginx/educore-saas.conf` — Nginx config for central domain + `*.domain` wildcard subdomains
- `deploy/supervisor/educore-worker.conf` — Supervised Redis queue workers
- `deploy/cron/educore-scheduler` — Laravel scheduler cron (`/etc/cron.d/educore-scheduler`)
- `deploy/scripts/deploy.sh` — Safe, idempotent deployment script (no `migrate:fresh`, no dev seeders)

---

## 1. Wildcard DNS & TLS Certificate
Create two DNS `A` records pointing to your server IP:
- `@` (`educore.example.com`)
- `*` (`*.educore.example.com`)

Obtain a wildcard Let's Encrypt certificate via Certbot DNS-01 (example):
```bash
sudo apt install -y certbot python3-certbot-dns-cloudflare
sudo certbot certonly --dns-cloudflare -d educore.example.com -d '*.educore.example.com'
```

## 2. System Packages (PHP 8.3, PostgreSQL 16, Redis, Node 20, Nginx, Supervisor)
```bash
sudo apt update && sudo apt install -y \
  nginx redis-server supervisor postgresql-16 postgresql-client-16 \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-redis php8.3-bcmath \
  php8.3-intl php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd \
  unzip git curl
```
Install **Composer** globally and **Node.js 20 LTS** (for `npm ci && npm run build`).

## 3. Chromium Headless & Urdu Nastaliq Fonts (PDF Generation)
EduCore's `BrowsershotDriver` invokes Chromium/Chrome headless to generate A4 3-copy fee vouchers, 80mm thermal receipts, and bilingual A4 report cards:
```bash
sudo apt install -y chromium-browser fonts-noto-core fonts-noto-extra fontconfig
sudo fc-cache -fv
which chromium-browser google-chrome chromium
```
Confirm Urdu font availability with `fc-list | grep -i nastaliq` (EduCore also embeds `resources/fonts/NotoNastaliqUrdu-Regular.ttf` as base64 in PDF templates).

> **Note:** On Ubuntu, verify `/usr/bin/chromium-browser` or `/usr/bin/google-chrome` exists, as `BrowsershotDriver::getBinaryPath()` checks `/usr/bin/google-chrome`, `/usr/bin/chromium-browser`, and `/usr/bin/chromium`. Ensure `www-data` can write to `storage/app/temp_pdf`.

## 4. PostgreSQL 16 Dual-Role Setup (Mandatory RLS Security)
Run as PostgreSQL superuser (`sudo -u postgres psql`) with strong unique passwords:
```sql
CREATE DATABASE educore_saas;

-- Migrator / owner role (migrations & full backups ONLY)
CREATE ROLE educore_migrator WITH LOGIN PASSWORD '<STRONG_MIGRATOR_PASSWORD>';
ALTER DATABASE educore_saas OWNER TO educore_migrator;

-- Least-privilege runtime role (NO superuser, NO bypassrls)
CREATE ROLE educore_app WITH LOGIN PASSWORD '<STRONG_APP_PASSWORD>' NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
GRANT CONNECT ON DATABASE educore_saas TO educore_app;
\c educore_saas
GRANT USAGE ON SCHEMA public TO educore_app;
```
After running migrations (`php artisan migrate --database=pgsql --force`), verify role safety:
```bash
php artisan educore:verify-db-roles
```

## 5. Private Object Storage (S3 / Cloudflare R2)
- Create a **private** bucket (block all public access) for student documents and off-site backups.
- Populate `FILESYSTEM_DISK=s3` and `AWS_*` credentials in `.env`.
- If migrating existing local documents, preview first:
  ```bash
  php artisan educore:migrate-documents-to-s3 --dry-run
  ```

## 6. First-Time Application Bootstrap
```bash
sudo mkdir -p /var/www/educore
# Clone repo into /var/www/educore, then:
cp deploy/.env.production.example .env
# Edit .env with real secrets, then generate keys:
php artisan key:generate
# Set APP_BLIND_INDEX_KEY to a unique 32+ byte secret (e.g., openssl rand -base64 32)

composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --database=pgsql --force
php artisan educore:verify-db-roles

# Create the first platform Super Admin (NEVER run educore:seed-pilot in production!)
php artisan educore:create-super-admin

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwx storage bootstrap/cache
```

## 7. Install Nginx, Supervisor & Cron
```bash
sudo cp deploy/nginx/educore-saas.conf /etc/nginx/sites-available/educore-saas.conf
sudo ln -s /etc/nginx/sites-available/educore-saas.conf /etc/nginx/sites-enabled/educore-saas.conf
sudo nginx -t && sudo systemctl reload nginx

sudo cp deploy/supervisor/educore-worker.conf /etc/supervisor/conf.d/educore-worker.conf
sudo supervisorctl reread && sudo supervisorctl update

sudo cp deploy/cron/educore-scheduler /etc/cron.d/educore-scheduler
sudo chmod 644 /etc/cron.d/educore-scheduler
```

## 8. Backup & Restore Drill (Verify Before Onboarding Pilots)
Because `DB_CONNECTION=pgsql_app` restricts cross-tenant reads via RLS, run full logical backups with the migrator connection:
```bash
DB_CONNECTION=pgsql php artisan educore:backup-database --retention-days=14
```
Test restoring the `.dump` file into a scratch PostgreSQL database (`pg_restore`) and verify table counts before going live. See [backup_and_restore_runbook.md](file:///var/www/educore/doc/backup_and_restore_runbook.md) and [production_config_checklist.md](file:///var/www/educore/doc/production_config_checklist.md).

## 9. Routine Releases
```bash
chmod +x deploy/scripts/deploy.sh
APP_DIR=/var/www/educore BRANCH=main HEALTH_URL=https://educore.example.com/health bash deploy/scripts/deploy.sh
```
Check `GET /health` returns HTTP `200` and verify one A4 voucher PDF and one 80mm receipt PDF on staging.
