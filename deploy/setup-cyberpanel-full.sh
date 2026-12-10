#!/usr/bin/env bash
# ==============================================================================
# LMSOUT Full Automated CyberPanel + Prebuilt Ecosystem Setup Script
# Zero Server-Side Compilation — Pulls Prebuilt GHCR Images Only:
#   - Host OpenLiteSpeed PHP 8.3 at /home/lmsout.wolinet.com/public_html
#     connected to existing CyberPanel MySQL (e.g. 127.0.0.1:3306 / lmso_lmsout)
#   - Prebuilt Docker Ecosystem on out-bridge (NO server build/compile):
#       * ghcr.io/wolinet-renatus/out-rustfs:latest  (127.0.0.1:9000 / 9001)
#       * ghcr.io/wolinet-renatus/out-moodle:latest  (proxied on 127.0.0.1:8089)
#       * ghcr.io/wolinet-renatus/out-db:latest      (Moodle MariaDB)
#       * ghcr.io/wolinet-renatus/lmsout-web:latest  (Nginx Edge :8089/:9001)
#       * redis:7-alpine                             (Moodle Redis session/cache)
#
# Usage:
#   bash deploy/setup-cyberpanel-full.sh \
#     --deploy-path="/home/lmsout.wolinet.com/public_html" \
#     --app-url="https://lmsout.wolinet.com" \
#     --moodle-url="https://moodle.lmsout.wolinet.com" \
#     --vault-url="https://vault.lmsout.wolinet.com" \
#     --db-host="127.0.0.1" --db-port="3306" \
#     --db-name="lmso_lmsout" --db-user="lmso_lms" --db-pass="YOUR_DB_PASS" \
#     --ai-key="YOUR_WOLINET_AI_KEY"
# ==============================================================================
set -Eeuo pipefail

DEPLOY_PATH="${DEPLOY_PATH:-/home/lmsout.wolinet.com/public_html}"
REPO_URL="${REPO_URL:-https://github.com/wolinet-renatus/lmsout.git}"
BRANCH="${DEPLOY_BRANCH:-main}"
IMAGE_TAG="${IMAGE_TAG:-latest}"
GHCR_OWNER="${GHCR_OWNER:-wolinet-renatus}"
GHCR_USER="${GHCR_USER:-}"
GHCR_TOKEN="${GHCR_TOKEN:-}"

APP_URL="${APP_URL:-https://lmsout.wolinet.com}"
MOODLE_WWWROOT="${MOODLE_WWWROOT:-https://moodle.lmsout.wolinet.com}"
RUSTFS_PUBLIC_URL="${RUSTFS_PUBLIC_URL:-https://vault.lmsout.wolinet.com}"

DB_CONNECTION="${DB_CONNECTION:-mysql}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_DATABASE:-${DB_NAME:-}}"
DB_USER="${DB_USERNAME:-${DB_USER:-}}"
DB_PASS="${DB_PASSWORD:-${DB_PASS:-}}"

WOLINET_AI_URL="${WOLINET_AI_URL:-https://lango.wolinet.com/v1}"
WOLINET_AI_KEY="${WOLINET_AI_KEY:-}"
WOLINET_AI_MODEL="${WOLINET_AI_MODEL:-Wolinet Max}"
WOLINET_KNOWLEDGE_ID="${WOLINET_KNOWLEDGE_ID:-}"

PESAPAL_CONSUMER_KEY="${PESAPAL_CONSUMER_KEY:-}"
PESAPAL_CONSUMER_SECRET="${PESAPAL_CONSUMER_SECRET:-}"
PESAPAL_IPN_ID="${PESAPAL_IPN_ID:-}"
PESAPAL_MODE="${PESAPAL_MODE:-sandbox}"

SKIP_DOCKER="false"
SKIP_SEED="false"
NON_INTERACTIVE="false"
PHP_BIN="${PHP_BIN:-}"

for arg in "$@"; do
  case "${arg}" in
    --deploy-path=*) DEPLOY_PATH="${arg#*=}" ;;
    --repo-url=*) REPO_URL="${arg#*=}" ;;
    --branch=*) BRANCH="${arg#*=}" ;;
    --tag=*) IMAGE_TAG="${arg#*=}" ;;
    --ghcr-user=*) GHCR_USER="${arg#*=}" ;;
    --ghcr-token=*) GHCR_TOKEN="${arg#*=}" ;;
    --php=*) PHP_BIN="${arg#*=}" ;;
    --app-url=*) APP_URL="${arg#*=}" ;;
    --moodle-url=*) MOODLE_WWWROOT="${arg#*=}" ;;
    --vault-url=*) RUSTFS_PUBLIC_URL="${arg#*=}" ;;
    --db-host=*) DB_HOST="${arg#*=}" ;;
    --db-port=*) DB_PORT="${arg#*=}" ;;
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --ai-url=*) WOLINET_AI_URL="${arg#*=}" ;;
    --ai-key=*) WOLINET_AI_KEY="${arg#*=}" ;;
    --ai-model=*) WOLINET_AI_MODEL="${arg#*=}" ;;
    --ai-kb=*) WOLINET_KNOWLEDGE_ID="${arg#*=}" ;;
    --pesapal-key=*) PESAPAL_CONSUMER_KEY="${arg#*=}" ;;
    --pesapal-secret=*) PESAPAL_CONSUMER_SECRET="${arg#*=}" ;;
    --pesapal-ipn=*) PESAPAL_IPN_ID="${arg#*=}" ;;
    --pesapal-mode=*) PESAPAL_MODE="${arg#*=}" ;;
    --skip-docker) SKIP_DOCKER="true" ;;
    --skip-seed) SKIP_SEED="true" ;;
    --non-interactive) NON_INTERACTIVE="true" ;;
    -h|--help)
      sed -n '2,24p' "$0"
      exit 0
      ;;
    *)
      echo "Unknown option: ${arg}" >&2
      exit 1
      ;;
  esac
done

log() {
  printf '\n[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

if [[ "${NON_INTERACTIVE}" != "true" ]] && [[ -t 0 ]]; then
  echo "=== LMSOUT Automated CyberPanel + Prebuilt Ecosystem Setup ==="
  [[ -z "${DB_NAME}" ]] && read -r -p "Existing MySQL Database Name (e.g. lmso_lmsout): " DB_NAME
  [[ -z "${DB_USER}" ]] && read -r -p "Existing MySQL Username (e.g. lmso_lms): " DB_USER
  [[ -z "${DB_PASS}" ]] && read -r -s -p "Existing MySQL Password (hidden): " DB_PASS && echo ""
  [[ -z "${WOLINET_AI_KEY}" ]] && read -r -s -p "Wolinet AI API Key (hidden, optional): " WOLINET_AI_KEY && echo ""
fi

if [[ -z "${DB_NAME}" ]] || [[ -z "${DB_USER}" ]] || [[ -z "${DB_PASS}" ]]; then
  echo "ERROR: --db-name, --db-user, and --db-pass (or DB_DATABASE/DB_USERNAME/DB_PASSWORD env vars) are required." >&2
  exit 1
fi

# ------------------------------------------------------------------------------
# 1. Initialize or sync Git cleanly inside /home/lmsout.wolinet.com/public_html
# ------------------------------------------------------------------------------
log "Preparing repository in ${DEPLOY_PATH}..."
mkdir -p "${DEPLOY_PATH}"
cd "${DEPLOY_PATH}"

if [[ ! -d "${DEPLOY_PATH}/.git" ]]; then
  rm -f "${DEPLOY_PATH}/index.html" "${DEPLOY_PATH}/index.htm"
  git init -b "${BRANCH}"
  git remote add origin "${REPO_URL}"
fi

git config --global --add safe.directory "${DEPLOY_PATH}" >/dev/null 2>&1 || true
git fetch origin "${BRANCH}" --prune
git checkout -f -B "${BRANCH}" "origin/${BRANCH}"
git reset --hard "origin/${BRANCH}"

detect_php_bin() {
  for candidate in \
    "${PHP_BIN:-}" \
    "$(command -v php || true)" \
    /usr/local/lsws/lsphp85/bin/php \
    /usr/local/lsws/lsphp84/bin/php \
    /usr/local/lsws/lsphp83/bin/php \
    /usr/local/bin/ea-php83 \
    /usr/bin/php8.3; do
    if [[ -n "${candidate}" ]] && [[ -x "${candidate}" ]]; then
      if "${candidate}" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' >/dev/null 2>&1; then
        printf '%s' "${candidate}"
        return 0
      fi
    fi
  done
  command -v php || true
}

PHP_BIN="$(detect_php_bin)"
if [[ -z "${PHP_BIN}" ]] || ! command -v "${PHP_BIN}" >/dev/null 2>&1; then
  echo "ERROR: PHP 8.3+ binary not found. Pass --php=/usr/local/lsws/lsphp83/bin/php." >&2
  exit 1
fi
log "Using PHP binary: ${PHP_BIN}"

# Safe PHP-based .env writer (handles !, $, #, quotes, backslashes cleanly)
write_env_vars() {
  local target_file="$1"
  local json_payload="$2"
  ENV_FILE="${target_file}" "${PHP_BIN}" -r '
    $file = getenv("ENV_FILE");
    $content = @file_get_contents($file);
    if ($content === false) { $content = ""; }
    $updates = json_decode($argv[1], true) ?: [];
    foreach ($updates as $key => $val) {
        if ($val === null || $val === "") continue;
        $str = (string) $val;
        $needsQuotes = preg_match("/[\s#\"'\''\\\\\$!]/", $str) === 1;
        $formatted = $needsQuotes
            ? "\"" . str_replace(["\\", "\"", "\$"], ["\\\\", "\\\"", "\\\$"], $str) . "\""
            : $str;
        $pattern = "/^" . preg_quote($key, "/") . "=.*$/m";
        $line = $key . "=" . $formatted;
        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, str_replace(["\\", "\$"], ["\\\\", "\\\$"], $line), $content, 1);
        } else {
            $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
        }
    }
    file_put_contents($file, $content);
  ' "${json_payload}"
  chmod 600 "${target_file}"
}

rand_secret() {
  "${PHP_BIN}" -r 'echo bin2hex(random_bytes(20));'
}

# ------------------------------------------------------------------------------
# 2. Configure docker/.env.docker and boot prebuilt OUT RustFS + Moodle + Redis
# ------------------------------------------------------------------------------
DOCKER_DIR="${DEPLOY_PATH}/docker"
DOCKER_ENV="${DOCKER_DIR}/.env.docker"

if [[ "${SKIP_DOCKER}" != "true" ]]; then
  if ! command -v docker >/dev/null 2>&1; then
    log "Installing Docker Engine + Compose v2 plugin..."
    curl -fsSL https://get.docker.com | sh
    systemctl enable --now docker >/dev/null 2>&1 || true
  fi

  if [[ ! -f "${DOCKER_ENV}" ]]; then
    cp "${DOCKER_DIR}/.env.docker.example" "${DOCKER_ENV}"
    chmod 600 "${DOCKER_ENV}"
    FIRST_DOCKER_ENV="$( "${PHP_BIN}" -r '
      echo json_encode([
        "APP_KEY" => "base64:" . base64_encode(random_bytes(32)),
        "DB_PASSWORD" => bin2hex(random_bytes(16)),
        "DB_ROOT_PASSWORD" => bin2hex(random_bytes(16)),
        "MOODLE_DBPASS" => bin2hex(random_bytes(16)),
        "MOODLE_ADMIN_PASS" => "OutMdl@" . bin2hex(random_bytes(8)),
        "MOODLE_SHARED_SECRET" => bin2hex(random_bytes(20)),
        "RUSTFS_SECRET_KEY" => bin2hex(random_bytes(20)),
      ]);
    ')"
    write_env_vars "${DOCKER_ENV}" "${FIRST_DOCKER_ENV}"
    log "Generated strong random secrets inside ${DOCKER_ENV}."
  fi

  DOCKER_URL_PAYLOAD="$("${PHP_BIN}" -r '
    echo json_encode([
      "APP_URL" => $argv[1],
      "MOODLE_WWWROOT" => $argv[2],
      "MOODLE_INTERNAL_URL" => "http://out-edge:8089",
      "RUSTFS_PUBLIC_URL" => $argv[3],
      "RUSTFS_ENDPOINT" => "http://out-rustfs:9000",
      "WOLINET_AI_URL" => $argv[4],
      "WOLINET_AI_KEY" => $argv[5],
      "WOLINET_AI_MODEL" => $argv[6],
      "WOLINET_KNOWLEDGE_ID" => $argv[7],
    ]);
  ' "${APP_URL}" "${MOODLE_WWWROOT}" "${RUSTFS_PUBLIC_URL}" "${WOLINET_AI_URL}" "${WOLINET_AI_KEY}" "${WOLINET_AI_MODEL}" "${WOLINET_KNOWLEDGE_ID}")"
  write_env_vars "${DOCKER_ENV}" "${DOCKER_URL_PAYLOAD}"

  export LMSOUT_WEB_IMAGE="ghcr.io/${GHCR_OWNER}/lmsout-web:${IMAGE_TAG}"
  export OUT_DB_IMAGE="ghcr.io/${GHCR_OWNER}/out-db:${IMAGE_TAG}"
  export OUT_MOODLE_IMAGE="ghcr.io/${GHCR_OWNER}/out-moodle:${IMAGE_TAG}"
  export OUT_RUSTFS_IMAGE="ghcr.io/${GHCR_OWNER}/out-rustfs:${IMAGE_TAG}"

  if [[ -n "${GHCR_TOKEN}" ]]; then
    printf '%s' "${GHCR_TOKEN}" | docker login ghcr.io -u "${GHCR_USER:-${GHCR_OWNER}}" --password-stdin >/dev/null
  fi

  log "Pulling prebuilt GHCR images for OUT RustFS, OUT Moodle, MariaDB, Redis, and Nginx Edge..."
  (
    cd "${DOCKER_DIR}"
    docker compose --env-file .env.docker pull out-db out-redis out-rustfs out-moodle out-edge
    docker compose --env-file .env.docker up -d --no-build --no-deps --remove-orphans out-db out-redis out-rustfs
  )

  log "Waiting for OUT MariaDB (out-db) and OUT RustFS (:9000) to become healthy..."
  for i in $(seq 1 30); do
    if curl -fsS http://127.0.0.1:9000/health/ready >/dev/null 2>&1; then
      break
    fi
    sleep 2
  done

  # Sync MariaDB user credentials inside out-db so random MOODLE_DBPASS always matches init.sql grants
  MARIADB_SYNC_VARS="$("${PHP_BIN}" -r '
    $lines = @file($argv[1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $map = [];
    foreach ($lines as $line) {
      $line = trim($line);
      if ($line === "" || str_starts_with($line, "#") || !str_contains($line, "=")) continue;
      [$k, $v] = explode("=", $line, 2);
      $v = trim($v);
      if (strlen($v) >= 2 && $v[0] === "\"" && str_ends_with($v, "\"")) {
        $v = str_replace(["\\\\", "\\\"", "\\\$"], ["\\", "\"", "\$"], substr($v, 1, -1));
      }
      $map[trim($k)] = $v;
    }
    echo json_encode([
      "root" => $map["DB_ROOT_PASSWORD"] ?? "OutDbRootSecret2026!",
      "mdb"  => $map["MOODLE_DBNAME"] ?? "moodle_db",
      "musr" => $map["MOODLE_DBUSER"] ?? "moodle_user",
      "mpwd" => $map["MOODLE_DBPASS"] ?? "moodle_secret_change_me",
      "ldb"  => $map["DB_DATABASE"] ?? "lmsout_db",
      "lusr" => $map["DB_USERNAME"] ?? "lmsout_user",
      "lpwd" => $map["DB_PASSWORD"] ?? "lmsout_secret_change_me",
    ]);
  ' "${DOCKER_ENV}")"

  ROOT_PW="$("${PHP_BIN}" -r 'echo json_decode($argv[1], true)["root"];' "${MARIADB_SYNC_VARS}")"
  GRANT_SQL="$("${PHP_BIN}" -r '
    $d = json_decode($argv[1], true);
    $esc = fn($s) => str_replace(["\\", "\x27"], ["\\\\", "\\\x27"], $s);
    echo "CREATE DATABASE IF NOT EXISTS `{$d["mdb"]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
    echo "CREATE USER IF NOT EXISTS \x27{$esc($d["musr"])}\x27@\x27%\x27 IDENTIFIED BY \x27{$esc($d["mpwd"])}\x27;\n";
    echo "ALTER USER \x27{$esc($d["musr"])}\x27@\x27%\x27 IDENTIFIED BY \x27{$esc($d["mpwd"])}\x27;\n";
    echo "GRANT ALL PRIVILEGES ON `{$d["mdb"]}`.* TO \x27{$esc($d["musr"])}\x27@\x27%\x27;\n";
    echo "CREATE DATABASE IF NOT EXISTS `{$d["ldb"]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
    echo "CREATE USER IF NOT EXISTS \x27{$esc($d["lusr"])}\x27@\x27%\x27 IDENTIFIED BY \x27{$esc($d["lpwd"])}\x27;\n";
    echo "ALTER USER \x27{$esc($d["lusr"])}\x27@\x27%\x27 IDENTIFIED BY \x27{$esc($d["lpwd"])}\x27;\n";
    echo "GRANT ALL PRIVILEGES ON `{$d["ldb"]}`.* TO \x27{$esc($d["lusr"])}\x27@\x27%\x27;\n";
    echo "FLUSH PRIVILEGES;\n";
  ' "${MARIADB_SYNC_VARS}")"

  (
    cd "${DOCKER_DIR}"
    for i in $(seq 1 20); do
      if docker compose --env-file .env.docker exec -T out-db mariadb -uroot -p"${ROOT_PW}" -e "SELECT 1" >/dev/null 2>&1; then
        printf '%s' "${GRANT_SQL}" | docker compose --env-file .env.docker exec -T out-db mariadb -uroot -p"${ROOT_PW}" >/dev/null
        break
      fi
      sleep 2
    done
    log "Starting OUT Moodle and Nginx Edge (out-edge)..."
    docker compose --env-file .env.docker up -d --no-build --no-deps --force-recreate out-moodle out-edge
  )

  log "Waiting for OUT Moodle database auto-install & bridge readiness (up to 180s on first boot)..."
  for i in $(seq 1 60); do
    if (cd "${DOCKER_DIR}" && docker compose --env-file .env.docker exec -T out-moodle php /var/www/moodle/admin/cli/cfg.php --name=version >/dev/null 2>&1); then
      break
    fi
    sleep 3
  done
fi

# ------------------------------------------------------------------------------
# 3. Provision host .env with existing CyberPanel MySQL + RustFS/Moodle/AI keys
# ------------------------------------------------------------------------------
if [[ ! -f "${DEPLOY_PATH}/.env" ]]; then
  cp "${DEPLOY_PATH}/.env.production.example" "${DEPLOY_PATH}/.env"
  chmod 600 "${DEPLOY_PATH}/.env"
fi

# Read generated RustFS & Moodle secrets back from docker/.env.docker so host .env matches 100%
DOCKER_READS="$("${PHP_BIN}" -r '
  $lines = @file($argv[1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
  $map = [];
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === "" || str_starts_with($line, "#") || !str_contains($line, "=")) continue;
    [$k, $v] = explode("=", $line, 2);
    $v = trim($v);
    if (strlen($v) >= 2 && $v[0] === "\"" && str_ends_with($v, "\"")) {
      $v = str_replace(["\\\\", "\\\"", "\\\$"], ["\\", "\"", "\$"], substr($v, 1, -1));
    }
    $map[trim($k)] = $v;
  }
  echo json_encode([
    "FILESYSTEM_DISK" => $argv[13] === "true" ? "local" : "rustfs_media",
    "RUSTFS_ENABLED" => $argv[13] === "true" ? "false" : "true",
    "RUSTFS_ENDPOINT" => "http://127.0.0.1:9000",
    "RUSTFS_PUBLIC_URL" => $argv[3],
    "RUSTFS_CONSOLE_URL" => "http://127.0.0.1:9001",
    "RUSTFS_REGION" => $map["RUSTFS_REGION"] ?? "af-east-tz-1",
    "RUSTFS_ACCESS_KEY" => $map["RUSTFS_ACCESS_KEY"] ?? "outvaultadmin",
    "RUSTFS_SECRET_KEY" => $map["RUSTFS_SECRET_KEY"] ?? "",
    "MOODLE_BRIDGE_ENABLED" => $argv[13] === "true" ? "false" : "true",
    "MOODLE_WWWROOT" => $argv[2],
    "MOODLE_INTERNAL_URL" => "http://127.0.0.1:8089",
    "MOODLE_SHARED_SECRET" => $map["MOODLE_SHARED_SECRET"] ?? "",
    "MOODLE_LTI_CLIENT_ID" => $map["MOODLE_LTI_CLIENT_ID"] ?? "lmsout-lti-client",
    "MOODLE_LTI_KEY_ID" => $map["MOODLE_LTI_KEY_ID"] ?? "lmsout-lti-key-1",
    "WOLINET_AI_URL" => $argv[4],
    "WOLINET_AI_KEY" => $argv[5],
    "WOLINET_AI_MODEL" => $argv[6],
    "WOLINET_KNOWLEDGE_ID" => $argv[7],
    "PESAPAL_CONSUMER_KEY" => $argv[8],
    "PESAPAL_CONSUMER_SECRET" => $argv[9],
    "PESAPAL_IPN_ID" => $argv[10],
    "PESAPAL_MODE" => $argv[11],
    "SUPPORT_HELP_CENTER_URL" => rtrim($argv[12], "/") . "/contact-us",
    "QUEUE_CONNECTION" => "database",
    "CACHE_STORE" => "file",
    "SESSION_DRIVER" => "database",
  ]);
' "${DOCKER_ENV}" "${MOODLE_WWWROOT}" "${RUSTFS_PUBLIC_URL}" "${WOLINET_AI_URL}" "${WOLINET_AI_KEY}" "${WOLINET_AI_MODEL}" "${WOLINET_KNOWLEDGE_ID}" "${PESAPAL_CONSUMER_KEY}" "${PESAPAL_CONSUMER_SECRET}" "${PESAPAL_IPN_ID}" "${PESAPAL_MODE}" "${APP_URL}" "${SKIP_DOCKER}")"

write_env_vars "${DEPLOY_PATH}/.env" "${DOCKER_READS}"

# ------------------------------------------------------------------------------
# 4. Run Laravel setup against existing CyberPanel MySQL (migrate + seed + perms)
# ------------------------------------------------------------------------------
SETUP_ARGS=(
  --non-interactive
  --php="${PHP_BIN}"
  --app-url="${APP_URL}"
  --db-host="${DB_HOST}"
  --db-port="${DB_PORT}"
  --db-name="${DB_NAME}"
  --db-user="${DB_USER}"
  --db-pass="${DB_PASS}"
)
[[ "${SKIP_SEED}" == "true" ]] && SETUP_ARGS+=(--skip-seed)

log "Running Laravel database setup, migrations, seeders, and permissions..."
bash "${DEPLOY_PATH}/deploy/first-time-server-setup.sh" "${SETUP_ARGS[@]}"

# ------------------------------------------------------------------------------
# 5. Wire RustFS 4 Private Buckets, OUT Moodle REST Token, Question Banks & Media
# ------------------------------------------------------------------------------
if [[ "${SKIP_DOCKER}" != "true" ]] && [[ "${SKIP_SEED}" != "true" ]]; then
  log "Enforcing 4 private OUT RustFS buckets..."
  "${PHP_BIN}" artisan ecosystem:sync --bootstrap-buckets --no-interaction || true

  log "Provisioning OUT Moodle bridge REST token & syncing catalog + Question Banks..."
  if ! (cd "${DOCKER_DIR}" && docker compose --env-file .env.docker exec -T out-moodle test -f /var/www/moodle/local/outsso/cli/bootstrap_bridge.php); then
    log "Syncing latest local_outsso bridge plugin into running out-moodle container..."
    docker cp "${DEPLOY_PATH}/services/out-moodle/local/outsso/." out-moodle:/var/www/moodle/local/outsso/
    (cd "${DOCKER_DIR}" && docker compose --env-file .env.docker exec -T out-moodle sh -c "chown -R root:www-data /var/www/moodle/local/outsso && chmod -R a+rX,go-w /var/www/moodle/local/outsso && php /var/www/moodle/admin/cli/upgrade.php --non-interactive") || true
  fi

  BRIDGE_JSON=""
  for i in $(seq 1 10); do
    BRIDGE_JSON="$(cd "${DOCKER_DIR}" && docker compose --env-file .env.docker exec -T out-moodle php /var/www/moodle/local/outsso/cli/bootstrap_bridge.php 2>&1 || true)"
    if printf '%s' "${BRIDGE_JSON}" | grep -q '"token":"'; then
      break
    fi
    sleep 3
  done
  MOODLE_TOKEN="$(printf '%s' "${BRIDGE_JSON}" | sed -n 's/.*"token":"\([^"]*\)".*/\1/p' | tail -n 1)"
  if [[ -n "${MOODLE_TOKEN}" ]]; then
    TOKEN_JSON="$("${PHP_BIN}" -r 'echo json_encode(["MOODLE_WS_TOKEN" => $argv[1]]);' "${MOODLE_TOKEN}")"
    write_env_vars "${DEPLOY_PATH}/.env" "${TOKEN_JSON}"
    write_env_vars "${DOCKER_ENV}" "${TOKEN_JSON}"
    "${PHP_BIN}" artisan lmsout:sync-academic-engine --token="${MOODLE_TOKEN}" --seed-banks --no-interaction || true
  else
    echo "WARNING: Moodle bridge token not returned yet. Output: ${BRIDGE_JSON}" >&2
    "${PHP_BIN}" artisan lmsout:sync-academic-engine --seed-banks --no-interaction || true
  fi

  log "Provisioning sovereign RustFS demo video vault..."
  "${PHP_BIN}" artisan lmsout:provision-sovereign-media --sync-engine --no-interaction || true

  log "Refreshing production Laravel caches after ecosystem sync..."
  "${PHP_BIN}" artisan optimize:clear --no-interaction
  "${PHP_BIN}" artisan config:cache --no-interaction
  "${PHP_BIN}" artisan route:cache --no-interaction
  "${PHP_BIN}" artisan view:cache --no-interaction
fi

# Install non-overlapping database queue worker cron alongside schedule:run
if command -v crontab >/dev/null 2>&1; then
  QUEUE_CRON="* * * * * flock -n /tmp/lmsout-queue.lock ${PHP_BIN} ${DEPLOY_PATH}/artisan queue:work --stop-when-empty --tries=3 --timeout=300 >> /dev/null 2>&1"
  EXISTING_CRON="$(crontab -l 2>/dev/null || true)"
  if ! printf '%s\n' "${EXISTING_CRON}" | grep -Fq "lmsout-queue.lock"; then
    (printf '%s\n' "${EXISTING_CRON}"; printf '%s\n' "${QUEUE_CRON}") | awk 'NF' | crontab - || true
    log "Installed Laravel queue worker cron job."
  fi
fi

# ------------------------------------------------------------------------------
# 6. Multi-Product Live Smoke Checks
# ------------------------------------------------------------------------------
log "Running multi-product verification..."
if [[ "${SKIP_DOCKER}" != "true" ]]; then
  printf '  OUT RustFS (127.0.0.1:9000/health/ready): HTTP %s\n' "$(curl -sS -o /dev/null -w '%{http_code}' http://127.0.0.1:9000/health/ready || echo 000)"
  MOODLE_HTTP="$(curl -sS -o /dev/null -w '%{http_code}' -H "Host: $(printf '%s' "${MOODLE_WWWROOT}" | sed -E 's|^https?://([^/]+).*|\1|')" -H "X-Forwarded-Proto: https" http://127.0.0.1:8089/ || echo 000)"
  printf '  OUT Moodle (127.0.0.1:8089/): HTTP %s\n' "${MOODLE_HTTP}"
  if [[ "${MOODLE_HTTP}" == "000" ]]; then
    (cd "${DOCKER_DIR}" && docker compose --env-file .env.docker ps && docker compose --env-file .env.docker logs --tail=20 out-edge out-moodle) || true
  fi
fi
"${PHP_BIN}" artisan ecosystem:sync --no-interaction || true

echo ""
echo "======================================================================"
echo " LMSOUT Full CyberPanel + Prebuilt Ecosystem Provisioning Complete!"
echo " App Path      : ${DEPLOY_PATH}"
echo " Primary URL   : ${APP_URL}"
echo " Moodle Proxy  : Proxy ${MOODLE_WWWROOT} -> http://127.0.0.1:8089 in CyberPanel OpenLiteSpeed"
echo " Vault Proxy   : Proxy ${RUSTFS_PUBLIC_URL} -> http://127.0.0.1:9001 in CyberPanel OpenLiteSpeed"
echo "======================================================================"
