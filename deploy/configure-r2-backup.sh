#!/usr/bin/env bash
# ==============================================================================
# LMSOUT Cloudflare R2 Offsite Backup Configuration & Verification Script
# Configures R2 S3-compatible credentials in .env, optionally creates the R2
# bucket via Cloudflare v4 API, refreshes config cache, and runs a live backup.
#
# Usage:
#   bash deploy/configure-r2-backup.sh \
#     --deploy-path="/home/lmsout.wolinet.com/public_html" \
#     --account-id="YOUR_CLOUDFLARE_ACCOUNT_ID" \
#     --cf-token="YOUR_CLOUDFLARE_API_TOKEN" \
#     --r2-key="YOUR_R2_ACCESS_KEY_ID" \
#     --r2-secret="YOUR_R2_SECRET_ACCESS_KEY" \
#     --r2-endpoint="https://YOUR_ACCOUNT_ID.r2.cloudflarestorage.com" \
#     --r2-bucket="lmsout-backups"
# ==============================================================================
set -Eeuo pipefail

DEPLOY_PATH="${DEPLOY_PATH:-/home/lmsout.wolinet.com/public_html}"
ACCOUNT_ID="${R2_ACCOUNT_ID:-}"
CF_API_TOKEN="${CF_API_TOKEN:-}"
R2_KEY="${R2_ACCESS_KEY_ID:-}"
R2_SECRET="${R2_SECRET_ACCESS_KEY:-}"
R2_ENDPOINT="${R2_ENDPOINT:-}"
R2_BUCKET="${R2_BUCKET:-lmsout-backups}"
R2_PREFIX="${R2_BACKUP_PREFIX:-backups}"
SKIP_TEST="false"

for arg in "$@"; do
  case "${arg}" in
    --deploy-path=*) DEPLOY_PATH="${arg#*=}" ;;
    --account-id=*) ACCOUNT_ID="${arg#*=}" ;;
    --cf-token=*) CF_API_TOKEN="${arg#*=}" ;;
    --r2-key=*) R2_KEY="${arg#*=}" ;;
    --r2-secret=*) R2_SECRET="${arg#*=}" ;;
    --r2-endpoint=*) R2_ENDPOINT="${arg#*=}" ;;
    --r2-bucket=*) R2_BUCKET="${arg#*=}" ;;
    --r2-prefix=*) R2_PREFIX="${arg#*=}" ;;
    --skip-test) SKIP_TEST="true" ;;
    -h|--help)
      sed -n '2,18p' "$0"
      exit 0
      ;;
    *)
      echo "Unknown option: ${arg}" >&2
      exit 1
      ;;
  esac
done

if [[ -z "${R2_KEY}" ]] || [[ -z "${R2_SECRET}" ]] || [[ -z "${R2_ENDPOINT}" ]]; then
  echo "ERROR: --r2-key, --r2-secret, and --r2-endpoint are required." >&2
  exit 1
fi

cd "${DEPLOY_PATH}"
PHP_BIN="${PHP_BIN:-$(command -v php || /usr/local/lsws/lsphp83/bin/php)}"

if [[ ! -f "${DEPLOY_PATH}/.env" ]]; then
  echo "ERROR: ${DEPLOY_PATH}/.env not found. Run deploy/setup-cyberpanel-full.sh first." >&2
  exit 1
fi

# Optionally ensure R2 bucket exists via Cloudflare R2 API when token + account ID are provided
if [[ -n "${CF_API_TOKEN}" ]] && [[ -n "${ACCOUNT_ID}" ]]; then
  echo "==> Ensuring Cloudflare R2 bucket '${R2_BUCKET}' exists (account ${ACCOUNT_ID})..."
  TMP_R2="$(mktemp)"
  HTTP_R2="$(curl -sS -o "${TMP_R2}" -w '%{http_code}' -X POST \
    "https://api.cloudflare.com/client/v4/accounts/${ACCOUNT_ID}/r2/buckets" \
    -H "Authorization: Bearer ${CF_API_TOKEN}" \
    -H "Content-Type: application/json" \
    --data "{\"name\":\"${R2_BUCKET}\"}" || true)"
  if [[ "${HTTP_R2}" =~ ^2 ]]; then
    echo "    Created R2 bucket '${R2_BUCKET}'."
  elif grep -qiE 'already exists|10004' "${TMP_R2}"; then
    echo "    R2 bucket '${R2_BUCKET}' already exists."
  else
    echo "    Note: R2 API returned HTTP ${HTTP_R2}: $(cat "${TMP_R2}")"
  fi
  rm -f "${TMP_R2}"
fi

echo "==> Writing Cloudflare R2 backup configuration into ${DEPLOY_PATH}/.env..."
PAYLOAD="$("${PHP_BIN}" -r '
  echo json_encode([
    "R2_BACKUP_ENABLED" => "true",
    "R2_ACCOUNT_ID" => $argv[1],
    "R2_ACCESS_KEY_ID" => $argv[2],
    "R2_SECRET_ACCESS_KEY" => $argv[3],
    "R2_ENDPOINT" => rtrim($argv[4], "/"),
    "R2_BUCKET" => $argv[5],
    "R2_REGION" => "auto",
    "R2_BACKUP_PREFIX" => $argv[6],
  ]);
' "${ACCOUNT_ID}" "${R2_KEY}" "${R2_SECRET}" "${R2_ENDPOINT}" "${R2_BUCKET}" "${R2_PREFIX}")"

ENV_FILE="${DEPLOY_PATH}/.env" "${PHP_BIN}" -r '
  $file = getenv("ENV_FILE");
  $content = file_get_contents($file);
  $updates = json_decode($argv[1], true) ?: [];
  foreach ($updates as $key => $val) {
      $str = (string) $val;
      if ($str === "") continue;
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
' "${PAYLOAD}"
chmod 600 "${DEPLOY_PATH}/.env"

echo "==> Refreshing Laravel config cache..."
"${PHP_BIN}" artisan optimize:clear --no-interaction
"${PHP_BIN}" artisan config:cache --no-interaction
"${PHP_BIN}" artisan route:cache --no-interaction
"${PHP_BIN}" artisan view:cache --no-interaction

if [[ "${SKIP_TEST}" != "true" ]]; then
  echo "==> Running live database backup + dual mirror (OUT RustFS + Cloudflare R2)..."
  "${PHP_BIN}" artisan ecosystem:sync --backup-vault --no-interaction
fi

echo "Cloudflare R2 backup configuration complete."
