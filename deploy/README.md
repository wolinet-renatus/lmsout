# LMSOUT Deployment & CI/CD Guide (`https://lmsout.wolinet.com/`)

> **Security Notice (Public Repository):** This repository is public. Never commit live `.env` credentials, database passwords, API keys, or real student/applicant SQL dumps to Git. All scripts below configure credentials strictly on your server or via encrypted GitHub Secrets.

---

## 1. Automated CI/CD Workflows (GitHub Actions)

Two workflows live under `.github/workflows/`:

- **`ci.yml`** — runs on every `push` and `pull_request` to `main`:
  - Boots PHP `8.3`, Node `20`, and a fresh MySQL `8.0` service (`lmsout_ci`).
  - Installs Composer and npm dependencies and runs `npm run build`.
  - Runs `php -l` across application files, runs `php artisan migrate --force && php artisan db:seed --force`, warms `php artisan view:cache`, and executes all 5 core feature test suites.
- **`deploy.yml`** — deploys automatically to `https://lmsout.wolinet.com/` when `CI` succeeds on `main` (or manually via **Actions -> Deploy to Production -> Run workflow**).

### GitHub Secrets & Variables (`Settings -> Secrets and variables -> Actions`)

| Kind | Name | Purpose |
| :--- | :--- | :--- |
| Secret | `SSH_HOST` | Live server IP or hostname (e.g. `lmsout.wolinet.com`) |
| Secret | `SSH_USER` | SSH username on server |
| Secret | `SSH_PORT` | SSH port (default `22`) |
| Secret | `SSH_PRIVATE_KEY` | Private SSH key paired with server `~/.ssh/authorized_keys` |
| Secret | `DEPLOY_PATH` | Absolute server path (e.g. `/home/<user>/public_html` or `/var/www/lmsout`) |
| Secret *(optional)* | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Lets CD bootstrap/sync `.env` securely over SSH without storing credentials in Git |
| Secret *(optional)* | `PESAPAL_CONSUMER_KEY`, `PESAPAL_CONSUMER_SECRET`, `PESAPAL_IPN_ID` | Production Pesapal credentials |
| Variable *(optional)* | `RUN_SEED`, `SYNC_ENV`, `APP_URL`, `PESAPAL_MODE` | Set `RUN_SEED=true` for first deploy or `SYNC_ENV=true` when updating secrets |

---

## 2. CyberPanel One-Shot Terminal Setup (`/home/lmsout.wolinet.com/public_html`)

For a live CyberPanel server at `/home/lmsout.wolinet.com/public_html` with an existing MySQL database and zero-compile prebuilt GHCR ecosystem containers (**OUT RustFS**, **OUT Moodle**, **MariaDB**, **Redis**, **Nginx Edge**):

```bash
curl -fsSL https://raw.githubusercontent.com/wolinet-renatus/lmsout/main/deploy/setup-cyberpanel-full.sh -o /tmp/setup-cyberpanel-full.sh
bash /tmp/setup-cyberpanel-full.sh \
  --deploy-path="/home/lmsout.wolinet.com/public_html" \
  --app-url="https://lmsout.wolinet.com" \
  --moodle-url="https://moodle.lmsout.wolinet.com" \
  --vault-url="https://vault.lmsout.wolinet.com" \
  --db-host="127.0.0.1" --db-port="3306" \
  --db-name="YOUR_DB_NAME" --db-user="YOUR_DB_USER" --db-pass='YOUR_DB_PASSWORD' \
  --ai-key="YOUR_WOLINET_AI_KEY"
rm -f /tmp/setup-cyberpanel-full.sh
```

*(Pass `--skip-docker` for PHP-only hosting without Moodle/RustFS containers, or use `deploy/first-time-server-setup.sh` directly.)*

What `first-time-server-setup.sh` + `deploy.sh` do automatically on CyberPanel:
1. Auto-detects CyberPanel PHP `8.3+` (`/usr/local/lsws/lsphp83/bin/php`, `lsphp84`, `lsphp85`, or `php`).
2. Prompts securely (`read -s`) for **Database Name**, **Database User**, and **Database Password** and writes `.env` (`chmod 600`), safely quoting special characters (`!`, `$`, `#`).
3. Installs Composer (`composer` or auto-fetched `composer.phar`) dependencies (`--no-dev --optimize-autoloader`), generates `APP_KEY`, and runs `npm run build` if npm is installed (preserving git-tracked `public/assets/*`, `public/themes/*`, and `storage/app/public/*`).
4. Verifies MySQL PDO connectivity before migrating.
5. Runs `php artisan migrate --force` and `php artisan db:seed --force` (all 12 RBAC roles + 42 permissions, 239 countries, 17 OUT regional branches & 17 labs, all 16 OUT face-to-face short courses in `TZS` + 6 online courses = 22 courses, payment gateways including Pesapal, OUT branding assets, menus, custom pages, demo accounts, and paid + pending GePG invoices).
6. Links `public/storage -> ../storage/app/public`, sets writable permissions on `storage/` & `bootstrap/cache/`, restores CyberPanel vHost ownership if run as `root`, caches config/routes/views, installs cron, and tests `https://lmsout.wolinet.com/`.

---

## 3. Private Mac-to-Server Sync of Exact Local Database & Assets

If you want your **exact local MAMP MySQL dataset** and uploaded files mirrored privately over SSH without ever exposing PII/credentials on public GitHub, run from your local Mac:

```bash
bash deploy/push-db-and-assets-to-server.sh \
  --ssh="root@lmsout.wolinet.com" \
  --port="22" \
  --deploy-path="/home/lmsout.wolinet.com/public_html" \
  --remote-php="/usr/local/lsws/lsphp83/bin/php"
```

---

## 4. Pre-Deploy Preflight & Routine Server Terminal Redeploy

Run locally before deploying or pushing:

```bash
bash deploy/preflight.sh
```

Routine server redeploy over SSH:

```bash
cd /home/lmsout.wolinet.com/public_html
bash deploy/deploy.sh --seed
```

---

## 5. Unified Docker Bridge Stack & GHCR Images (`docker/`)

`LMSOUT` integrates **OUT-branded RustFS** (`out-rustfs`), **OUT-branded Moodle** (`out-moodle`), and **LMSOUT Laravel 13 + FFmpeg HLS** (`lmsout-app`, `lmsout-worker`, `out-edge`) over the isolated `out-bridge` (`172.28.0.0/16`) Docker network:

1. **Unified Monorepo & GHCR Packages (`wolinet-renatus/lmsout`)**:
   - All five stack images are built and published from this single repository via `.github/workflows/docker-publish.yml`:
     - `ghcr.io/wolinet-renatus/lmsout-app:latest` (`docker/lmsout/Dockerfile`)
     - `ghcr.io/wolinet-renatus/lmsout-web:latest` (`docker/nginx/Dockerfile`)
     - `ghcr.io/wolinet-renatus/out-db:latest` (`docker/db/Dockerfile`)
     - `ghcr.io/wolinet-renatus/out-moodle:latest` (`services/out-moodle/Dockerfile.out`)
     - `ghcr.io/wolinet-renatus/out-rustfs:latest` (`services/out-rustfs/Dockerfile.out`)
2. **Zero-Compile Prebuilt Server Deployment (LMSOUT + OUT Moodle + OUT RustFS + MariaDB + Redis)**:
   Pull prebuilt GHCR images only (never compile Rust/Node/Composer on the production server), auto-generate strong secrets, bootstrap all 4 private RustFS buckets, mint & wire the Moodle REST bridge token, seed institutional data & Question Banks, and verify all 3 product endpoints:
   ```bash
   # Pull all 5 prebuilt GHCR images + Redis, provision credentials, seed DB/Moodle/RustFS
   bash deploy/docker-deploy.sh --pull --seed \
     --app-url="https://lmsout.wolinet.com" \
     --moodle-url="https://moodle.lmsout.wolinet.com" \
     --vault-url="https://vault.lmsout.wolinet.com" \
     --ai-key="YOUR_WOLINET_AI_KEY"

   # Routine restart / cache refresh using already-pulled images (no compile)
   bash deploy/docker-deploy.sh --no-build

   # Local development source rebuild only
   bash deploy/docker-deploy.sh --build --seed
   ```
   - `out-edge` routes `lmsout` web/API, Moodle (`moodle.lmsout.wolinet.com` and `:8089`), RustFS (`vault.lmsout.wolinet.com` and `:9001`), and internal `X-Accel-Redirect` streams (`/_rustfs-internal/`).
   - `out-rustfs` + `ecosystem:sync --bootstrap-buckets` automatically enforces 4 private S3 buckets (`out-media-raw`, `out-media-hls`, `out-moodle-objects`, `out-backups`).
   - `out-moodle` + `lmsout:sync-academic-engine --seed-banks` initializes Moodle DB, enables ObjectFS & Web Services, provisions `lmsout_unified_bridge` REST token, and syncs courses/users/banks cleanly.

---

## 6. Cloudflare DNS Zone Checks, Subdomains & CDN Performance

Check live DNS records, Cloudflare proxy (`CF-Ray`), CDN `CF-Cache-Status`, HTTP/3, Brotli compression, and TTFB:
```bash
bash deploy/cloudflare-dns-and-cdn.sh --check
```

Automate Cloudflare proxied `A` records (`lmsout.wolinet.com`, `moodle.lmsout.wolinet.com`, `vault.lmsout.wolinet.com`), TLS 1.3 + HTTP/3 + 0-RTT + Brotli + Early Hints, and static-cache / dynamic-bypass CDN Cache Rules:
```bash
bash deploy/cloudflare-dns-and-cdn.sh --apply \
  --cf-token="YOUR_CLOUDFLARE_API_TOKEN" \
  --zone="wolinet.com" \
  --server-ip="37.60.224.71" \
  --purge
```

Configure CyberPanel OpenLiteSpeed reverse proxies for `moodle.lmsout.wolinet.com` (`127.0.0.1:8089`) and `vault.lmsout.wolinet.com` (`127.0.0.1:9001`):
```bash
bash deploy/cyberpanel-subdomains.sh --create-vhosts --issue-ssl
```
