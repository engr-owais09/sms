# EduCore SaaS — Docker Deployment Guide (`sms.jwonders.com`)

This guide configures the complete containerized stack tailored to your setup:
- **Central Domain:** `https://sms.jwonders.com`
- **Tenant Subdomains:** `https://<tenant-slug>.sms.jwonders.com` (`*.sms.jwonders.com`)
- **Email:** Gmail SMTP (`smtp.gmail.com:587` with Google App Password)
- **Storage:** Local persistent Docker volumes (`educore_storage` + `educore_pgdata`) — no third-party S3 required

---

## 1. DNS Records on `jwonders.com`

In your DNS provider (Cloudflare / registrar / cPanel), add **two `A` records** pointing to your Docker host's public IP:

| Type | Name | Value |
| :--- | :--- | :--- |
| `A` | `sms` | `<YOUR_SERVER_IP>` |
| `A` | `*.sms` | `<YOUR_SERVER_IP>` |

---

## 2. Wildcard TLS / SSL Certificate (Important!)

> **Critical SSL Note:** A standard `*.jwonders.com` wildcard certificate **only** covers one subdomain level (e.g., `sms.jwonders.com`). It does **NOT** cover tenant URLs like `pilot.sms.jwonders.com`.

Issue a certificate specifically covering **both**:
- `sms.jwonders.com`
- `*.sms.jwonders.com`

You can issue this via **Let's Encrypt DNS-01** (Certbot / Caddy / Nginx Proxy Manager / Traefik) or a **Cloudflare Origin Certificate**, then terminate TLS at your host reverse proxy and forward traffic to `http://127.0.0.1:8080` with these headers:

```nginx
proxy_set_header Host $host;
proxy_set_header X-Forwarded-Proto $scheme;
proxy_set_header X-Forwarded-Host $host;
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
```

*(Because `TRUSTED_PROXIES=*` is enabled in `.env`, Laravel will correctly detect HTTPS URLs, secure cookies, and tenant subdomains.)*

---

## 3. Gmail SMTP App Password

1. Sign in to your Google Account → **Security** → enable **2-Step Verification**.
2. Open **App passwords**, create one named `EduCore SMS`, and copy the 16-character password.
3. Put that value in `MAIL_PASSWORD` (no spaces) and set both `MAIL_USERNAME` and `MAIL_FROM_ADDRESS` to your Gmail address.
4. Keep `MAIL_SCHEME=null`, `MAIL_HOST=smtp.gmail.com`, and `MAIL_PORT=587` (Laravel 12 uses STARTTLS automatically on port 587).

> **Limit Note:** Standard Gmail allows ~500 emails/day (Google Workspace ~2,000/day). Great for pilot stage; switch to SES/Postmark/Resend when scaling to many schools.

---

## 4. Launch the Docker Stack

On your server (inside the cloned repository):

```bash
# 1. Prepare environment file
cp deploy/.env.docker.example .env

# Generate APP_KEY and APP_BLIND_INDEX_KEY (paste into .env):
openssl rand -base64 32   # use as: base64:<output> for APP_KEY
openssl rand -base64 32   # use as: APP_BLIND_INDEX_KEY

# Edit .env with strong DB_PASSWORD, DB_APP_PASSWORD, and Gmail App Password

# 2. Build and start all 6 containers (postgres, redis, app, worker, scheduler, web)
docker compose up -d --build

# 3. Run database migrations explicitly on the migrator role (pgsql)
docker compose exec app php artisan migrate --database=pgsql --force

# 4. Verify least-privilege PostgreSQL role separation (educore_app vs educore_migrator)
docker compose exec app php artisan educore:verify-db-roles

# 5. Create the first platform Super Admin (NEVER run educore:seed-pilot on live!)
docker compose exec app php artisan educore:create-super-admin

# 6. Cache configuration, routes, and views
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

---

## 5. Post-Deploy Smoke Checks

```bash
# Health readiness endpoint (checks DB, cache, storage)
curl -fsS http://127.0.0.1:8080/health

# Test Gmail SMTP delivery
docker compose exec app php artisan tinker --execute="Mail::raw('EduCore SMTP test', fn(\$m) => \$m->to('your-email@gmail.com')->subject('EduCore Live Test'));"

# Check Chromium binary and Urdu font inside container
docker compose exec app which chromium
docker compose exec app fc-list | grep -i nastaliq
```

Verify in your browser:
- `https://sms.jwonders.com/` → EduCore central landing page
- `https://sms.jwonders.com/login` → Super Admin login
- `https://<tenant-slug>.sms.jwonders.com/` → branded tenant portal + voucher PDF (`?format=pdf`)

---

## 6. Local Persistent Storage & Off-Host Backups

Because no third-party S3 bucket is connected yet, all uploaded documents, student files, and backups live in Docker named volumes (`educore_storage` and `educore_pgdata`):

- Run an on-demand full PostgreSQL backup (using the migrator role so RLS does not hide tenant rows):
  ```bash
  docker compose exec -e DB_CONNECTION=pgsql app php artisan educore:backup-database --retention-days=14
  ```
- **Important:** Periodically copy backups and `storage/app/private` off the server (e.g., via `scp`/`rsync` to your local PC or another host) so a single disk failure cannot wipe data:
  ```bash
  docker compose cp app:/var/www/html/storage/app/backups/db ./local-db-backups/
  ```
- Never run `docker compose down -v` in production (`-v` deletes database and storage volumes!).

---

## 7. Updating the Running Stack

```bash
git pull origin main
docker compose up -d --build
docker compose exec app php artisan migrate --database=pgsql --force
docker compose exec app php artisan educore:verify-db-roles
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
docker compose exec app php artisan queue:restart
```

---

## 8. Checking PostgreSQL & Accessing the Live Database Safely

In production Docker, PostgreSQL runs on the private internal network (`educore_net`) and is **not** exposed publicly on `0.0.0.0:5432`.

### Check PostgreSQL Status on the Live Server

```bash
# Check all 6 containers and health status
docker compose ps

# Direct PostgreSQL readiness check
docker compose exec postgres pg_isready -U educore_migrator -d educore_saas

# Application-level health endpoint
curl -fsS http://127.0.0.1:8080/health
```

### Live CLI Access (`psql`)

```bash
docker compose exec postgres psql -U educore_migrator -d educore_saas
```

### Live GUI Access (pgAdmin 4 / DBeaver) via SSH Tunnel

Never open port `5432` to the public internet. To inspect the live database with pgAdmin 4 or DBeaver from your PC:

1. Temporarily expose PostgreSQL on the server's **loopback interface only** (`127.0.0.1:5432:5432`) in `docker-compose.yml` under `postgres.ports`, then run `docker compose up -d postgres`. *(Or keep it unexposed and use CLI `psql` above.)*
2. From your local PowerShell / Terminal, open an encrypted SSH tunnel:
   ```powershell
   ssh -L 5433:127.0.0.1:5432 root@<YOUR_SERVER_IP>
   ```
3. While that SSH window stays open, connect pgAdmin 4 / DBeaver to:
   - **Host:** `127.0.0.1`
   - **Port:** `5433`
   - **Database:** `educore_saas`
   - **Username:** `educore_migrator` (use `educore_migrator` to inspect all tenants; `educore_app` hides rows via RLS when `app.current_tenant_id` is unset)
   - **Password:** Your production `DB_PASSWORD` from server `.env`

> **Safety Rule:** Always treat live database edits as high-risk. Prefer read-only queries and take an on-demand backup (`educore:backup-database`) before running any manual data fix.
