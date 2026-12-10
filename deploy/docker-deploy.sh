#!/usr/bin/env bash
# ==============================================================================
# LMSOUT Prebuilt Unified Docker Bridge Deployment Script (`out-bridge`)
# Zero-Compile Production Rollout — pulls prebuilt GHCR images only:
#   - ghcr.io/wolinet-renatus/lmsout-app   (Laravel 13 + PHP 8.3 + FFmpeg HLS)
#   - ghcr.io/wolinet-renatus/lmsout-web   (Nginx Edge + X-Accel-Redirect)
#   - ghcr.io/wolinet-renatus/out-moodle   (OUT Branded Moodle + ObjectFS + SSO)
#   - ghcr.io/wolinet-renatus/out-rustfs   (OUT Sovereign S3 Object Vault)
#   - ghcr.io/wolinet-renatus/out-db       (MariaDB 10.11 multi-DB init)
#   - redis:7-alpine                       (Shared cache/session/queue store)
#
# Usage:
#   bash deploy/docker-deploy.sh --pull --seed
#   bash deploy/docker-deploy.sh --pull --seed --app-url="https://lmsout.wolinet.com" --moodle-url="https://moodle.lmsout.wolinet.com" --vault-url="https://vault.lmsout.wolinet.com"
#   bash deploy/docker-deploy.sh --no-build          # Routine restart / cache refresh
#   bash deploy/docker-deploy.sh --build --seed      # Local source build only (dev)
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
DOCKER_DIR="${APP_DIR}/docker"

MODE="pull"
IMAGE_TAG="${IMAGE_TAG:-latest}"
RUN_SEED="false"
SKIP_HEALTH="false"
INTERACTIVE="false"

GHCR_USER="${GHCR_USER:-}"
GHCR_TOKEN="${GHCR_TOKEN:-}"
GHCR_OWNER="${GHCR_OWNER:-wolinet-renatus}"

APP_URL="${APP_URL:-}"
MOODLE_WWWROOT="${MOODLE_WWWROOT:-}"
RUSTFS_PUBLIC_URL="${RUSTFS_PUBLIC_URL:-}"
DB_NAME="${DB_DATABASE:-}"
DB_USER="${DB_USERNAME:-}"
DB_PASS="${DB_PASSWORD:-}"
DB_ROOT_PASS="${DB_ROOT_PASSWORD:-}"
MOODLE_ADMIN_USER="${MOODLE_ADMIN_USER:-}"
MOODLE_ADMIN_PASS="${MOODLE_ADMIN_PASS:-}"
MOODLE_SHARED_SECRET="${MOODLE_SHARED_SECRET:-}"
RUSTFS_ACCESS_KEY="${RUSTFS_ACCESS_KEY:-}"
RUSTFS_SECRET_KEY="${RUSTFS_SECRET_KEY:-}"
WOLINET_AI_URL="${WOLINET_AI_URL:-}"
WOLINET_AI_KEY="${WOLINET_AI_KEY:-}"
WOLINET_AI_MODEL="${WOLINET_AI_MODEL:-}"
PESAPAL_CONSUMER_KEY="${PESAPAL_CONSUMER_KEY:-}"
PESAPAL_CONSUMER_SECRET="${PESAPAL_CONSUMER_SECRET:-}"
PESAPAL_IPN_ID="${PESAPAL_IPN_ID:-}"
PESAPAL_MODE="${PESAPAL_MODE:-}"

for arg in "$@"; do
  case "${arg}" in
    --pull) MODE="pull" ;;
    --no-build) MODE="up" ;;
    --build) MODE="build" ;;
    --tag=*) IMAGE_TAG="${arg#*=}" ;;
    --ghcr-user=*) GHCR_USER="${arg#*=}" ;;
    --ghcr-token=*) GHCR_TOKEN="${arg#*=}" ;;
    --seed) RUN_SEED="true" ;;
    --skip-health) SKIP_HEALTH="true" ;;
    --interactive) INTERACTIVE="true" ;;
    --app-url=*) APP_URL="${arg#*=}" ;;
    --moodle-url=*) MOODLE_WWWROOT="${arg#*=}" ;;
    --vault-url=*) RUSTFS_PUBLIC_URL="${arg#*=}" ;;
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --db-root-pass=*) DB_ROOT_PASS="${arg#*=}" ;;
    --moodle-admin-user=*) MOODLE_ADMIN_USER="${arg#*=}" ;;
    --moodle-admin-pass=*) MOODLE_ADMIN_PASS="${arg#*=}" ;;
    --moodle-secret=*) MOODLE_SHARED_SECRET="${arg#*=}" ;;
    --rustfs-key=*) RUSTFS_ACCESS_KEY="${arg#*=}" ;;
    --rustfs-secret=*) RUSTFS_SECRET_KEY="${arg#*=}" ;;
    --ai-url=*) WOLINET_AI_URL="${arg#*=}" ;;
    --ai-key=*) WOLINET_AI_KEY="${arg#*=}" ;;
    --ai-model=*) WOLINET_AI_MODEL="${arg#*=}" ;;
    --pesapal-key=*) PESAPAL_CONSUMER_KEY="${arg#*=}" ;;
    --pesapal-secret=*) PESAPAL_CONSUMER_SECRET="${arg#*=}" ;;
    --pesapal-ipn=*) PESAPAL_IPN_ID="${arg#*=}" ;;
    --pesapal-mode=*) PESAPAL_MODE="${arg#*=}" ;;
    -h|--help)
      sed -n '2,20p' "$0"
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

set_docker_env() {
  local key="$1"
  local val="$2"
  local env_file="${DOCKER_DIR}/.env.docker"
  [[ -z "${val}" ]] && return 0

  local escaped_val="${val}"
  local special_re='[[:space:]#"'\''\\$!]'
  if [[ "${escaped_val}" =~ ${special_re} ]]; then
    escaped_val="${escaped_val//\\/\\\\}"
    escaped_val="\"${escaped_val//\"/\\\"}\""
  fi

  local tmp_file="${env_file}.tmp"
  grep -vE "^${key}=" "${env_file}" > "${tmp_file}" || true
  printf '%s=%s\n' "${key}" "${escaped_val}" >> "${tmp_file}"
  mv "${tmp_file}" "${env_file}"
}

rand_secret() {
  openssl rand -hex 20
}

cd "${DOCKER_DIR}"

if [[ ! -f ".env.docker" ]]; then
  cp .env.docker.example .env.docker
  chmod 600 .env.docker
  log "Created ${DOCKER_DIR}/.env.docker from .env.docker.example"

  # Replace template placeholder passwords with strong random credentials on first setup
  set_docker_env "APP_KEY" "base64:$(openssl rand -base64 32)"
  set_docker_env "DB_PASSWORD" "$(rand_secret)"
  set_docker_env "DB_ROOT_PASSWORD" "$(rand_secret)"
  set_docker_env "MOODLE_DBPASS" "$(rand_secret)"
  set_docker_env "MOODLE_SHARED_SECRET" "$(rand_secret)"
  set_docker_env "RUSTFS_SECRET_KEY" "$(rand_secret)"
fi

if [[ "${INTERACTIVE}" == "true" ]] && [[ -t 0 ]]; then
  echo "=== LMSOUT Prebuilt Stack Credential Prompt ==="
  [[ -z "${APP_URL}" ]] && read -r -p "Primary App URL (leave blank to keep current): " APP_URL
  [[ -z "${MOODLE_WWWROOT}" ]] && read -r -p "Public Moodle URL (leave blank to keep current): " MOODLE_WWWROOT
  [[ -z "${RUSTFS_PUBLIC_URL}" ]] && read -r -p "Public RustFS Vault URL (leave blank to keep current): " RUSTFS_PUBLIC_URL
  [[ -z "${WOLINET_AI_KEY}" ]] && read -r -s -p "Wolinet AI API Key (hidden, leave blank to skip): " WOLINET_AI_KEY && echo ""
  [[ -z "${MOODLE_ADMIN_PASS}" ]] && read -r -s -p "Moodle Admin Password (hidden, leave blank to keep current): " MOODLE_ADMIN_PASS && echo ""
fi

if ! grep -qE '^APP_KEY=base64:[A-Za-z0-9+/=]{20,}' .env.docker; then
  set_docker_env "APP_KEY" "base64:$(openssl rand -base64 32)"
  log "Generated fresh APP_KEY inside ${DOCKER_DIR}/.env.docker"
fi

set_docker_env "APP_URL" "${APP_URL}"
set_docker_env "MOODLE_WWWROOT" "${MOODLE_WWWROOT}"
set_docker_env "RUSTFS_PUBLIC_URL" "${RUSTFS_PUBLIC_URL}"
set_docker_env "DB_DATABASE" "${DB_NAME}"
set_docker_env "DB_USERNAME" "${DB_USER}"
set_docker_env "DB_PASSWORD" "${DB_PASS}"
set_docker_env "DB_ROOT_PASSWORD" "${DB_ROOT_PASS}"
set_docker_env "MOODLE_ADMIN_USER" "${MOODLE_ADMIN_USER}"
set_docker_env "MOODLE_ADMIN_PASS" "${MOODLE_ADMIN_PASS}"
set_docker_env "MOODLE_SHARED_SECRET" "${MOODLE_SHARED_SECRET}"
set_docker_env "RUSTFS_ACCESS_KEY" "${RUSTFS_ACCESS_KEY}"
set_docker_env "RUSTFS_SECRET_KEY" "${RUSTFS_SECRET_KEY}"
set_docker_env "WOLINET_AI_URL" "${WOLINET_AI_URL}"
set_docker_env "WOLINET_AI_KEY" "${WOLINET_AI_KEY}"
set_docker_env "WOLINET_AI_MODEL" "${WOLINET_AI_MODEL}"
set_docker_env "PESAPAL_CONSUMER_KEY" "${PESAPAL_CONSUMER_KEY}"
set_docker_env "PESAPAL_CONSUMER_SECRET" "${PESAPAL_CONSUMER_SECRET}"
set_docker_env "PESAPAL_IPN_ID" "${PESAPAL_IPN_ID}"
set_docker_env "PESAPAL_MODE" "${PESAPAL_MODE}"
chmod 600 .env.docker

export LMSOUT_APP_IMAGE="${LMSOUT_APP_IMAGE:-ghcr.io/${GHCR_OWNER}/lmsout-app:${IMAGE_TAG}}"
export LMSOUT_WEB_IMAGE="${LMSOUT_WEB_IMAGE:-ghcr.io/${GHCR_OWNER}/lmsout-web:${IMAGE_TAG}}"
export OUT_DB_IMAGE="${OUT_DB_IMAGE:-ghcr.io/${GHCR_OWNER}/out-db:${IMAGE_TAG}}"
export OUT_MOODLE_IMAGE="${OUT_MOODLE_IMAGE:-ghcr.io/${GHCR_OWNER}/out-moodle:${IMAGE_TAG}}"
export OUT_RUSTFS_IMAGE="${OUT_RUSTFS_IMAGE:-ghcr.io/${GHCR_OWNER}/out-rustfs:${IMAGE_TAG}}"

if [[ -n "${GHCR_TOKEN}" ]]; then
  log "Authenticating with GitHub Container Registry (ghcr.io)..."
  printf '%s' "${GHCR_TOKEN}" | docker login ghcr.io -u "${GHCR_USER:-${GHCR_OWNER}}" --password-stdin >/dev/null
fi

if [[ "${MODE}" == "pull" ]]; then
  log "Pulling prebuilt GHCR images (tag=${IMAGE_TAG}, zero server-side compilation)..."
  docker compose --env-file .env.docker pull
  log "Starting core data & vault services (out-db, out-redis, out-rustfs)..."
  docker compose --env-file .env.docker up -d --no-build --remove-orphans --wait out-db out-redis out-rustfs
elif [[ "${MODE}" == "build" ]]; then
  log "Building unified stack images locally..."
  docker compose --env-file .env.docker build
  docker compose --env-file .env.docker up -d --remove-orphans --wait out-db out-redis out-rustfs
else
  log "Starting core data & vault services (--no-build)..."
  docker compose --env-file .env.docker up -d --no-build --remove-orphans --wait out-db out-redis out-rustfs
fi

# Ensure MariaDB users/passwords in out-db always match docker/.env.docker (even with generated secrets)
ROOT_PW="$(grep -E '^DB_ROOT_PASSWORD=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
ROOT_PW="${ROOT_PW:-OutDbRootSecret2026!}"
MDB_NAME="$(grep -E '^MOODLE_DBNAME=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
MDB_NAME="${MDB_NAME:-moodle_db}"
MDB_USER="$(grep -E '^MOODLE_DBUSER=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
MDB_USER="${MDB_USER:-moodle_user}"
MDB_PASS="$(grep -E '^MOODLE_DBPASS=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
MDB_PASS="${MDB_PASS:-moodle_secret_change_me}"
LDB_NAME="$(grep -E '^DB_DATABASE=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
LDB_NAME="${LDB_NAME:-lmsout_db}"
LDB_USER="$(grep -E '^DB_USERNAME=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
LDB_USER="${LDB_USER:-lmsout_user}"
LDB_PASS="$(grep -E '^DB_PASSWORD=' .env.docker | head -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/' || true)"
LDB_PASS="${LDB_PASS:-lmsout_secret_change_me}"

docker compose --env-file .env.docker exec -T out-db mariadb -uroot -p"${ROOT_PW}" -e "
CREATE DATABASE IF NOT EXISTS \`${MDB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${MDB_USER}'@'%' IDENTIFIED BY '${MDB_PASS}';
ALTER USER '${MDB_USER}'@'%' IDENTIFIED BY '${MDB_PASS}';
GRANT ALL PRIVILEGES ON \`${MDB_NAME}\`.* TO '${MDB_USER}'@'%';
CREATE DATABASE IF NOT EXISTS \`${LDB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${LDB_USER}'@'%' IDENTIFIED BY '${LDB_PASS}';
ALTER USER '${LDB_USER}'@'%' IDENTIFIED BY '${LDB_PASS}';
GRANT ALL PRIVILEGES ON \`${LDB_NAME}\`.* TO '${LDB_USER}'@'%';
FLUSH PRIVILEGES;
" >/dev/null 2>&1 || true

log "Starting application, worker, Moodle, and Nginx Edge services..."
docker compose --env-file .env.docker up -d --no-build --remove-orphans --wait

log "Waiting for OUT Moodle database readiness..."
for i in $(seq 1 45); do
  if docker compose --env-file .env.docker exec -T out-moodle php /var/www/moodle/admin/cli/cfg.php --name=version >/dev/null 2>&1; then
    break
  fi
  sleep 3
done

log "Running Laravel database migrations..."
docker compose --env-file .env.docker exec -T lmsout-app php artisan migrate --force --no-interaction

if [[ "${RUN_SEED}" == "true" ]]; then
  log "Seeding institutional RBAC, OUT courses, branches, payment gateways, and settings..."
  docker compose --env-file .env.docker exec -T lmsout-app php artisan db:seed --force --no-interaction

  log "Bootstrapping OUT RustFS 4 private buckets & policies..."
  docker compose --env-file .env.docker exec -T lmsout-app php artisan ecosystem:sync --bootstrap-buckets --no-interaction || true

  log "Provisioning OUT Moodle unified bridge token & syncing academic catalog..."
  if ! docker compose --env-file .env.docker exec -T out-moodle test -f /var/www/moodle/local/outsso/cli/bootstrap_bridge.php; then
    docker cp "${APP_DIR}/services/out-moodle/local/outsso/." out-moodle:/var/www/moodle/local/outsso/
    docker compose --env-file .env.docker exec -T out-moodle sh -c "chown -R root:www-data /var/www/moodle/local/outsso && chmod -R a+rX,go-w /var/www/moodle/local/outsso && php /var/www/moodle/admin/cli/upgrade.php --non-interactive" || true
  fi

  BRIDGE_JSON=""
  for i in $(seq 1 10); do
    BRIDGE_JSON="$(docker compose --env-file .env.docker exec -T out-moodle php /var/www/moodle/local/outsso/cli/bootstrap_bridge.php 2>&1 || true)"
    if printf '%s' "${BRIDGE_JSON}" | grep -q '"token":"'; then
      break
    fi
    sleep 3
  done
  MOODLE_TOKEN="$(printf '%s' "${BRIDGE_JSON}" | sed -n 's/.*"token":"\([^"]*\)".*/\1/p' | tail -n 1)"
  if [[ -n "${MOODLE_TOKEN}" ]]; then
    set_docker_env "MOODLE_WS_TOKEN" "${MOODLE_TOKEN}"
    docker compose --env-file .env.docker exec -T lmsout-app php artisan lmsout:sync-academic-engine --token="${MOODLE_TOKEN}" --seed-banks --no-interaction || true
  else
    docker compose --env-file .env.docker exec -T lmsout-app php artisan lmsout:sync-academic-engine --seed-banks --no-interaction || true
  fi

  log "Provisioning sovereign RustFS video vault assets..."
  docker compose --env-file .env.docker exec -T lmsout-app php artisan lmsout:provision-sovereign-media --sync-engine --no-interaction || true
fi

log "Refreshing Laravel caches and restarting background workers..."
docker compose --env-file .env.docker exec -T lmsout-app php artisan optimize:clear --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan config:cache --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan route:cache --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan view:cache --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan queue:restart --no-interaction || true
docker compose --env-file .env.docker restart lmsout-worker >/dev/null 2>&1 || true

docker compose --env-file .env.docker ps

if [[ "${SKIP_HEALTH}" != "true" ]] && command -v curl >/dev/null 2>&1; then
  OUT_PORT="$(grep -E '^OUT_HTTP_PORT=' .env.docker | cut -d= -f2 | tr -d '\"' || true)"
  OUT_PORT="${OUT_PORT:-8088}"
  MOODLE_PORT="$(grep -E '^MOODLE_HTTP_PORT=' .env.docker | cut -d= -f2 | tr -d '\"' || true)"
  MOODLE_PORT="${MOODLE_PORT:-8089}"
  RUSTFS_PORT="$(grep -E '^RUSTFS_API_PORT=' .env.docker | cut -d= -f2 | tr -d '\"' || true)"
  RUSTFS_PORT="${RUSTFS_PORT:-9000}"

  log "Running multi-product live health checks..."
  printf '  LMSOUT Web   (:%s/): HTTP %s\n' "${OUT_PORT}" "$(curl -sS -o /dev/null -w '%{http_code}' "http://localhost:${OUT_PORT}/")"
  printf '  OUT Moodle   (:%s/): HTTP %s\n' "${MOODLE_PORT}" "$(curl -sS -o /dev/null -w '%{http_code}' "http://localhost:${MOODLE_PORT}/")"
  printf '  OUT RustFS   (:%s/health/ready): HTTP %s\n' "${RUSTFS_PORT}" "$(curl -sS -o /dev/null -w '%{http_code}' "http://localhost:${RUSTFS_PORT}/health/ready")"
  curl -fsS "http://localhost:${OUT_PORT}/api/ecosystem/health" && echo ""
fi
