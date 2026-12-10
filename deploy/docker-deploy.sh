#!/usr/bin/env bash
# ==============================================================================
# LMSOUT Unified Docker Bridge Deployment Script (out-bridge)
# Integrates: out-edge (Nginx), lmsout-app, lmsout-worker (FFmpeg HLS),
#             out-moodle, out-rustfs, out-db (MariaDB 10.11), out-redis
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
DOCKER_DIR="${APP_DIR}/docker"

MODE="pull"
RUN_SEED="false"
SKIP_HEALTH="false"

for arg in "$@"; do
  case "${arg}" in
    --build) MODE="build" ;;
    --pull) MODE="pull" ;;
    --no-build) MODE="up" ;;
    --seed) RUN_SEED="true" ;;
    --skip-health) SKIP_HEALTH="true" ;;
    *)
      echo "Usage: bash deploy/docker-deploy.sh [--pull|--build|--no-build] [--seed] [--skip-health]" >&2
      exit 1
      ;;
  esac
done

cd "${DOCKER_DIR}"

if [[ ! -f ".env.docker" ]]; then
  cp .env.docker.example .env.docker
  echo "Created ${DOCKER_DIR}/.env.docker from example. Review secrets before production go-live!"
fi

if ! grep -qE '^APP_KEY=base64:[A-Za-z0-9+/=]{20,}' .env.docker; then
  GEN_KEY="base64:$(openssl rand -base64 32)"
  sed -i.bak "s|^APP_KEY=.*|APP_KEY=${GEN_KEY}|" .env.docker && rm -f .env.docker.bak
  echo "Generated fresh APP_KEY inside ${DOCKER_DIR}/.env.docker"
fi

if [[ "${MODE}" == "build" ]]; then
  docker compose --env-file .env.docker build lmsout-app out-edge
elif [[ "${MODE}" == "pull" ]]; then
  docker compose --env-file .env.docker pull
fi

docker compose --env-file .env.docker up -d

echo "Waiting for lmsout-app to run migrations..."
docker compose --env-file .env.docker exec -T lmsout-app php artisan migrate --force --no-interaction

if [[ "${RUN_SEED}" == "true" ]]; then
  docker compose --env-file .env.docker exec -T lmsout-app php artisan db:seed --force --no-interaction
fi

docker compose --env-file .env.docker exec -T lmsout-app php artisan optimize:clear --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan config:cache --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan route:cache --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan view:cache --no-interaction
docker compose --env-file .env.docker exec -T lmsout-app php artisan queue:restart --no-interaction || true

docker compose --env-file .env.docker ps

if [[ "${SKIP_HEALTH}" != "true" ]] && command -v curl >/dev/null 2>&1; then
  OUT_PORT="$(grep -E '^OUT_HTTP_PORT=' .env.docker | cut -d= -f2 | tr -d '\"' || true)"
  OUT_PORT="${OUT_PORT:-8088}"
  echo "Verifying http://localhost:${OUT_PORT}/api/ecosystem/health ..."
  curl -fsS "http://localhost:${OUT_PORT}/api/ecosystem/health" && echo ""
fi
