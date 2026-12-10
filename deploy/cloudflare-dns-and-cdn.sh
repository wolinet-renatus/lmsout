#!/usr/bin/env bash
# ==============================================================================
# LMSOUT Cloudflare DNS Zone Check, Subdomain Setup & CDN Performance Script
# Covers: lmsout.wolinet.com, moodle.lmsout.wolinet.com, vault.lmsout.wolinet.com
#
# Modes:
#   1. Read-only DNS & CDN Speed Audit (no API token required):
#        bash deploy/cloudflare-dns-and-cdn.sh --check
#   2. Full Automated DNS Subdomain + Proxy + CDN Cache Rules + Speed Tuning:
#        bash deploy/cloudflare-dns-and-cdn.sh --apply \
#          --cf-token="YOUR_CLOUDFLARE_API_TOKEN" \
#          --zone="wolinet.com" \
#          --server-ip="37.60.224.71" \
#          --app-host="lmsout.wolinet.com" \
#          --moodle-host="moodle.lmsout.wolinet.com" \
#          --vault-host="vault.lmsout.wolinet.com" \
#          --purge
#   3. Purge Cloudflare Edge Cache Only:
#        bash deploy/cloudflare-dns-and-cdn.sh --purge --cf-token="..." --zone="wolinet.com"
# ==============================================================================
set -Eeuo pipefail

MODE="check"
CF_API_TOKEN="${CF_API_TOKEN:-}"
ZONE_NAME="${CF_ZONE_NAME:-wolinet.com}"
SERVER_IP="${SERVER_IP:-}"
APP_HOST="${APP_HOST:-lmsout.wolinet.com}"
MOODLE_HOST="${MOODLE_HOST:-moodle.lmsout.wolinet.com}"
VAULT_HOST="${VAULT_HOST:-vault.lmsout.wolinet.com}"
SSL_MODE="${CF_SSL_MODE:-full}"
PURGE_CACHE="false"
CLEAN_CONFLICTS="false"

for arg in "$@"; do
  case "${arg}" in
    --check) MODE="check" ;;
    --apply) MODE="apply" ;;
    --purge-only) MODE="purge" ;;
    --purge) PURGE_CACHE="true" ;;
    --cf-token=*) CF_API_TOKEN="${arg#*=}" ;;
    --zone=*) ZONE_NAME="${arg#*=}" ;;
    --server-ip=*) SERVER_IP="${arg#*=}" ;;
    --app-host=*) APP_HOST="${arg#*=}" ;;
    --moodle-host=*) MOODLE_HOST="${arg#*=}" ;;
    --vault-host=*) VAULT_HOST="${arg#*=}" ;;
    --ssl-strict) SSL_MODE="strict" ;;
    --ssl-mode=*) SSL_MODE="${arg#*=}" ;;
    --clean-conflicts) CLEAN_CONFLICTS="true" ;;
    -h|--help)
      sed -n '2,22p' "$0"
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

PYTHON_BIN="$(command -v python3 || command -v python || true)"
PHP_BIN="$(command -v php || true)"

json_helper() {
  local mode="$1"
  shift
  if [[ -n "${PYTHON_BIN}" ]]; then
    "${PYTHON_BIN}" -c '
import sys, json

mode = sys.argv[1]
raw = sys.stdin.read().strip() or "{}"
data = json.loads(raw)
if mode == "doh_ips":
    ans = data.get("Answer") or []
    print(", ".join("%s (type=%s, ttl=%s)" % (a.get("data"), a.get("type"), a.get("TTL")) for a in ans) or "NXDOMAIN / no records")
elif mode == "zone_id":
    if not data.get("success"):
        errs = "; ".join(e.get("message", "err") for e in (data.get("errors") or []))
        sys.stderr.write("Cloudflare API error: %s\n" % errs)
        sys.exit(1)
    res = data.get("result") or []
    print(res[0]["id"] if res else "")
elif mode == "record_match":
    for r in (data.get("result") or []):
        print("%s|%s|%s|%s" % (r.get("id"), r.get("type"), r.get("content"), str(r.get("proxied")).lower()))
elif mode == "ruleset_id":
    print((data.get("result") or {}).get("id") or "")
elif mode == "api_ok":
    print("true" if data.get("success") else "false")
elif mode == "api_err":
    print("; ".join(e.get("message", str(e)) for e in (data.get("errors") or [])))
' "$mode"
  elif [[ -n "${PHP_BIN}" ]]; then
    "${PHP_BIN}" -r '
      $mode = $argv[1];
      $data = json_decode(stream_get_contents(STDIN) ?: "{}", true) ?: [];
      if ($mode === "doh_ips") {
          $ans = $data["Answer"] ?? [];
          echo $ans ? implode(", ", array_map(fn($a) => "{$a[\"data\"]} (type={$a[\"type\"]}, ttl={$a[\"TTL\"]})", $ans)) : "NXDOMAIN / no records";
      } elseif ($mode === "zone_id") {
          if (empty($data["success"])) { fwrite(STDERR, "Cloudflare API error\n"); exit(1); }
          echo $data["result"][0]["id"] ?? "";
      } elseif ($mode === "record_match") {
          foreach (($data["result"] ?? []) as $r) {
              echo "{$r[\"id\"]}|{$r[\"type\"]}|{$r[\"content\"]}|" . ($r["proxied"] ? "true" : "false") . "\n";
          }
      } elseif ($mode === "ruleset_id") {
          echo $data["result"]["id"] ?? "";
      } elseif ($mode === "api_ok") {
          echo !empty($data["success"]) ? "true" : "false";
      } elseif ($mode === "api_err") {
          echo implode("; ", array_map(fn($e) => $e["message"] ?? "error", $data["errors"] ?? []));
      }
    ' "$mode"
  else
    echo "ERROR: Either python3 or php is required to parse Cloudflare JSON responses." >&2
    exit 1
  fi
}

cf_api() {
  local method="$1"
  local path="$2"
  local body="${3:-}"
  local tmp_resp http_code
  tmp_resp="$(mktemp)"
  if [[ -n "${body}" ]]; then
    http_code="$(curl -sS -o "${tmp_resp}" -w '%{http_code}' -X "${method}" "https://api.cloudflare.com/client/v4${path}" \
      -H "Authorization: Bearer ${CF_API_TOKEN}" \
      -H "Content-Type: application/json" \
      --data "${body}")" || true
  else
    http_code="$(curl -sS -o "${tmp_resp}" -w '%{http_code}' -X "${method}" "https://api.cloudflare.com/client/v4${path}" \
      -H "Authorization: Bearer ${CF_API_TOKEN}" \
      -H "Content-Type: application/json")" || true
  fi

  if [[ ! "${http_code}" =~ ^2 ]]; then
    local api_err
    api_err="$(cat "${tmp_resp}")"
    rm -f "${tmp_resp}"
    echo "Cloudflare API HTTP ${http_code} on ${method} ${path}: ${api_err}" >&2
    return 1
  fi
  cat "${tmp_resp}"
  rm -f "${tmp_resp}"
}

check_host() {
  local host="$1"
  local probe_path="${2:-/}"
  local asset_path="${3:-}"

  printf '\n--- %s ---\n' "${host}"
  local a_res aaaa_res
  a_res="$(curl -fsS -H 'accept: application/dns-json' "https://cloudflare-dns.com/dns-query?name=${host}&type=A" | json_helper doh_ips || true)"
  aaaa_res="$(curl -fsS -H 'accept: application/dns-json' "https://cloudflare-dns.com/dns-query?name=${host}&type=AAAA" | json_helper doh_ips || true)"
  printf '  DNS A (1.1.1.1)    : %s\n' "${a_res}"
  printf '  DNS AAAA (1.1.1.1) : %s\n' "${aaaa_res}"

  local headers metrics code proto ttfb cfray cfcache enc alt
  headers="$(curl -sS -D - -o /dev/null --max-time 15 -H "Accept-Encoding: br, gzip" "https://${host}${probe_path}" 2>&1 | tr -d '\r' || true)"
  if printf '%s' "${headers}" | grep -qiE '^curl:'; then
    printf '  HTTPS %s : FAILED (%s)\n' "${probe_path}" "$(printf '%s' "${headers}" | head -n1)"
  else
    code="$(printf '%s' "${headers}" | awk 'toupper($1) ~ /^HTTP\// {c=$2} END{print c}')"
    proto="$(printf '%s' "${headers}" | awk 'toupper($1) ~ /^HTTP\// {p=$1} END{print p}')"
    cfray="$(printf '%s' "${headers}" | grep -i '^cf-ray:' | head -n1 | cut -d: -f2- | xargs || true)"
    cfcache="$(printf '%s' "${headers}" | grep -i '^cf-cache-status:' | head -n1 | cut -d: -f2- | xargs || true)"
    enc="$(printf '%s' "${headers}" | grep -i '^content-encoding:' | head -n1 | cut -d: -f2- | xargs || true)"
    alt="$(printf '%s' "${headers}" | grep -i '^alt-svc:' | head -n1 | cut -d: -f2- | xargs || true)"
    ttfb="$(curl -sS -o /dev/null -w '%{time_starttransfer}s (total %{time_total}s)' --max-time 15 "https://${host}${probe_path}" 2>/dev/null || echo 'n/a')"
    printf '  HTTPS %-12s : %s %s | TTFB=%s\n' "${probe_path}" "${proto:-HTTP}" "${code:-000}" "${ttfb}"
    printf '  Cloudflare Edge    : CF-Ray=%s | CF-Cache-Status=%s | Encoding=%s\n' "${cfray:-NONE (Direct/Not Proxied)}" "${cfcache:-n/a}" "${enc:-none}"
    if [[ -n "${alt}" ]]; then
      printf '  HTTP/3 Alt-Svc     : %s\n' "${alt}"
    fi
  fi

  if [[ -n "${asset_path}" ]]; then
    local asset_hdr asset_code asset_cache asset_cc asset_enc
    asset_hdr="$(curl -sS -D - -o /dev/null --max-time 15 -H "Accept-Encoding: br, gzip" "https://${host}${asset_path}" 2>/dev/null | tr -d '\r' || true)"
    asset_code="$(printf '%s' "${asset_hdr}" | awk 'toupper($1) ~ /^HTTP\// {c=$2} END{print c}')"
    asset_cache="$(printf '%s' "${asset_hdr}" | grep -i '^cf-cache-status:' | head -n1 | cut -d: -f2- | xargs || true)"
    asset_cc="$(printf '%s' "${asset_hdr}" | grep -i '^cache-control:' | head -n1 | cut -d: -f2- | xargs || true)"
    asset_enc="$(printf '%s' "${asset_hdr}" | grep -i '^content-encoding:' | head -n1 | cut -d: -f2- | xargs || true)"
    printf '  CDN Static Probe   : %s -> HTTP %s | CF-Cache=%s | Cache-Control="%s" | Encoding=%s\n' "${asset_path}" "${asset_code:-000}" "${asset_cache:-n/a}" "${asset_cc:-none}" "${asset_enc:-none}"
  fi
}

upsert_dns_a() {
  local zone_id="$1"
  local fqdn="$2"
  local ip="$3"

  local existing
  existing="$(cf_api GET "/zones/${zone_id}/dns_records?name=${fqdn}" | json_helper record_match || true)"

  local a_id=""
  while IFS='|' read -r rec_id rec_type rec_content rec_proxied; do
    [[ -z "${rec_id}" ]] && continue
    if [[ "${rec_type}" == "A" ]] && [[ -z "${a_id}" ]]; then
      a_id="${rec_id}"
    elif [[ "${CLEAN_CONFLICTS}" == "true" ]] && [[ "${rec_type}" =~ ^(A|AAAA|CNAME)$ ]]; then
      cf_api DELETE "/zones/${zone_id}/dns_records/${rec_id}" >/dev/null || true
      log "Removed conflicting ${rec_type} record (${rec_content}) for ${fqdn}"
    fi
  done <<< "${existing}"

  local payload
  payload="$(printf '{"type":"A","name":"%s","content":"%s","ttl":1,"proxied":true}' "${fqdn}" "${ip}")"
  if [[ -n "${a_id}" ]]; then
    cf_api PUT "/zones/${zone_id}/dns_records/${a_id}" "${payload}" >/dev/null
    log "Updated Cloudflare proxied A record: ${fqdn} -> ${ip} (CDN Proxied)"
  else
    cf_api POST "/zones/${zone_id}/dns_records" "${payload}" >/dev/null
    log "Created Cloudflare proxied A record: ${fqdn} -> ${ip} (CDN Proxied)"
  fi
}

apply_zone_speed_settings() {
  local zone_id="$1"
  log "Applying Cloudflare Speed, HTTP/3, Brotli, Early Hints & TLS 1.3 settings on ${ZONE_NAME}..."
  local settings=(
    "ssl:${SSL_MODE}"
    "always_use_https:on"
    "automatic_https_rewrites:on"
    "min_tls_version:1.2"
    "tls_1_3:on"
    "http2:on"
    "http3:on"
    "0rtt:on"
    "brotli:on"
    "early_hints:on"
    "websockets:on"
    "browser_cache_ttl:14400"
  )
  for pair in "${settings[@]}"; do
    local key="${pair%%:*}"
    local val="${pair#*:}"
    local body
    if [[ "${val}" =~ ^[0-9]+$ ]]; then
      body="$(printf '{"value":%s}' "${val}")"
    else
      body="$(printf '{"value":"%s"}' "${val}")"
    fi
    if cf_api PATCH "/zones/${zone_id}/settings/${key}" "${body}" >/dev/null 2>&1; then
      printf '  %-26s = %s (OK)\n' "${key}" "${val}"
    else
      printf '  %-26s = %s (skipped — requires Zone Settings Edit permission)\n' "${key}" "${val}"
    fi
  done
}

apply_cache_rules() {
  local zone_id="$1"
  log "Configuring Cloudflare CDN Cache Rules (Cache static assets + Bypass dynamic/Moodle/RustFS/HLS)..."
  local ruleset_payload
  ruleset_payload="$(cat <<JSON
{
  "rules": [
    {
      "action": "set_cache_settings",
      "action_parameters": {
        "cache": false
      },
      "expression": "(http.host eq \"${MOODLE_HOST}\") or (http.host eq \"${VAULT_HOST}\") or (starts_with(http.request.uri.path, \"/api/\")) or (starts_with(http.request.uri.path, \"/_rustfs-internal/\")) or (starts_with(http.request.uri.path, \"/learning/interactive/\")) or (starts_with(http.request.uri.path, \"/admin\")) or (starts_with(http.request.uri.path, \"/instructor\")) or (starts_with(http.request.uri.path, \"/student\")) or (starts_with(http.request.uri.path, \"/payment\")) or (http.request.uri.path in {\"/login\" \"/register\" \"/logout\" \"/cart\" \"/checkout\"})",
      "description": "lmsout-bypass-dynamic-and-signed-streams",
      "enabled": true
    },
    {
      "action": "set_cache_settings",
      "action_parameters": {
        "cache": true,
        "edge_ttl": {
          "mode": "override_origin",
          "default": 2592000
        },
        "browser_ttl": {
          "mode": "override_origin",
          "default": 604800
        }
      },
      "expression": "(http.host eq \"${APP_HOST}\") and (starts_with(http.request.uri.path, \"/assets/\") or starts_with(http.request.uri.path, \"/themes/\") or starts_with(http.request.uri.path, \"/build/\") or http.request.uri.path.extension in {\"css\" \"js\" \"woff\" \"woff2\" \"ttf\" \"svg\" \"webp\" \"png\" \"jpg\" \"jpeg\" \"ico\"})",
      "description": "lmsout-cache-static-assets-30d",
      "enabled": true
    }
  ]
}
JSON
)"
  if cf_api PUT "/zones/${zone_id}/rulesets/phases/http_request_cache_settings/entrypoint" "${ruleset_payload}" >/dev/null 2>&1; then
    echo "  Cloudflare Cache Rules applied cleanly (static 30d + dynamic/Moodle/RustFS bypass)."
  else
    echo "  Skipped Cloudflare Cache Rules API (add Cache Rules:Edit token scope or configure via Cloudflare Dashboard)."
  fi
}

purge_cloudflare_cache() {
  local zone_id="$1"
  log "Purging Cloudflare edge cache for ${ZONE_NAME}..."
  cf_api POST "/zones/${zone_id}/purge_cache" '{"purge_everything":true}' >/dev/null
  echo "  Cloudflare edge cache purged."
}

if [[ "${MODE}" == "check" ]]; then
  log "Running Cloudflare DNS Zone, Subdomain, SSL & CDN Performance Checks..."
  check_host "${APP_HOST}" "/api/ecosystem/health" "/assets/front/css/main.css"
  check_host "${MOODLE_HOST}" "/"
  check_host "${VAULT_HOST}" "/out/console/auth/login/"

  echo ""
  log "Local Origin Loopback Checks (if running on host VPS)..."
  printf '  127.0.0.1:9000 (RustFS S3)      : HTTP %s\n' "$(curl -sS -o /dev/null -w '%{http_code}' http://127.0.0.1:9000/health/ready 2>/dev/null || echo 'unreachable')"
  printf '  127.0.0.1:9001 (RustFS Console) : HTTP %s\n' "$(curl -sS -o /dev/null -w '%{http_code}' http://127.0.0.1:9001/out/console/auth/login/ 2>/dev/null || echo 'unreachable')"
  printf '  127.0.0.1:8089 (Moodle Edge)    : HTTP %s\n' "$(curl -sS -o /dev/null -w '%{http_code}' -H "Host: ${MOODLE_HOST}" -H "X-Forwarded-Proto: https" http://127.0.0.1:8089/ 2>/dev/null || echo 'unreachable')"
  exit 0
fi

if [[ -z "${CF_API_TOKEN}" ]]; then
  echo "ERROR: --cf-token or CF_API_TOKEN is required for --apply / --purge-only." >&2
  exit 1
fi

ZONE_ID="$(cf_api GET "/zones?name=${ZONE_NAME}" | json_helper zone_id)"
if [[ -z "${ZONE_ID}" ]]; then
  echo "ERROR: Cloudflare zone '${ZONE_NAME}' not found for this API token." >&2
  exit 1
fi

if [[ "${MODE}" == "purge" ]]; then
  purge_cloudflare_cache "${ZONE_ID}"
  exit 0
fi

if [[ -z "${SERVER_IP}" ]]; then
  SERVER_IP="$(curl -4 -fsS https://api.ipify.org 2>/dev/null || true)"
fi
if [[ -z "${SERVER_IP}" ]]; then
  echo "ERROR: Could not auto-detect server IPv4. Pass --server-ip=x.x.x.x." >&2
  exit 1
fi

log "Configuring Cloudflare DNS & CDN for zone ${ZONE_NAME} (zone_id=${ZONE_ID}, origin=${SERVER_IP})..."
upsert_dns_a "${ZONE_ID}" "${APP_HOST}" "${SERVER_IP}"
upsert_dns_a "${ZONE_ID}" "${MOODLE_HOST}" "${SERVER_IP}"
upsert_dns_a "${ZONE_ID}" "${VAULT_HOST}" "${SERVER_IP}"

apply_zone_speed_settings "${ZONE_ID}"
apply_cache_rules "${ZONE_ID}"

if [[ "${PURGE_CACHE}" == "true" ]]; then
  purge_cloudflare_cache "${ZONE_ID}"
fi

log "Post-configuration live DNS & CDN verification..."
check_host "${APP_HOST}" "/api/ecosystem/health" "/assets/front/css/main.css"
check_host "${MOODLE_HOST}" "/"
check_host "${VAULT_HOST}" "/out/console/auth/login/"
