#!/usr/bin/env bash
# ==============================================================================
# CyberPanel / OpenLiteSpeed Subdomain Reverse Proxy Setup for LMSOUT Ecosystem
# Configures HTTPS virtual hosts on CyberPanel to proxy:
#   - moodle.lmsout.wolinet.com -> http://127.0.0.1:8089 (OUT Moodle Edge)
#   - vault.lmsout.wolinet.com  -> http://127.0.0.1:9001 (OUT RustFS Console)
# And verifies /etc/hosts / local loopback + OpenLiteSpeed reload cleanly.
#
# Usage:
#   bash deploy/cyberpanel-subdomains.sh \
#     --parent-domain="lmsout.wolinet.com" \
#     --moodle-host="moodle.lmsout.wolinet.com" \
#     --vault-host="vault.lmsout.wolinet.com" \
#     --email="iemt@out.ac.tz" \
#     --create-vhosts \
#     --issue-ssl
# ==============================================================================
set -Eeuo pipefail

PARENT_DOMAIN="${PARENT_DOMAIN:-lmsout.wolinet.com}"
MOODLE_HOST="${MOODLE_HOST:-moodle.lmsout.wolinet.com}"
VAULT_HOST="${VAULT_HOST:-vault.lmsout.wolinet.com}"
ADMIN_EMAIL="${ADMIN_EMAIL:-iemt@out.ac.tz}"
CREATE_VHOSTS="false"
ISSUE_SSL="false"

for arg in "$@"; do
  case "${arg}" in
    --parent-domain=*) PARENT_DOMAIN="${arg#*=}" ;;
    --moodle-host=*) MOODLE_HOST="${arg#*=}" ;;
    --vault-host=*) VAULT_HOST="${arg#*=}" ;;
    --email=*) ADMIN_EMAIL="${arg#*=}" ;;
    --create-vhosts) CREATE_VHOSTS="true" ;;
    --issue-ssl) ISSUE_SSL="true" ;;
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

log() {
  printf '\n[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

if [[ "$(id -u)" -ne 0 ]]; then
  echo "ERROR: Run this script as root on the CyberPanel server." >&2
  exit 1
fi

ensure_vhost() {
  local domain="$1"
  local vhost_dir="/usr/local/lsws/conf/vhosts/${domain}"
  if [[ ! -d "${vhost_dir}" ]]; then
    if [[ "${CREATE_VHOSTS}" == "true" ]] && command -v cyberpanel >/dev/null 2>&1; then
      log "Creating CyberPanel child domain/website for ${domain}..."
      cyberpanel createChildDomain \
        --masterDomain "${PARENT_DOMAIN}" \
        --childDomain "${domain}" \
        --php "8.3" >/dev/null 2>&1 \
      || cyberpanel createWebsite \
        --package Default \
        --owner admin \
        --domainName "${domain}" \
        --email "${ADMIN_EMAIL}" \
        --php "8.3" || true
    fi
  fi

  if [[ ! -d "${vhost_dir}" ]]; then
    echo "WARNING: CyberPanel vHost '${domain}' not found at ${vhost_dir}." >&2
    echo "         Create '${domain}' as a Child Domain under ${PARENT_DOMAIN} in CyberPanel (or pass --create-vhosts), then re-run." >&2
    return 1
  fi

  if [[ "${ISSUE_SSL}" == "true" ]] && command -v cyberpanel >/dev/null 2>&1; then
    log "Issuing/renewing SSL certificate for ${domain}..."
    cyberpanel issueSSL --domainName "${domain}" >/dev/null 2>&1 || true
  fi
  return 0
}

configure_ols_proxy() {
  local domain="$1"
  local ext_name="$2"
  local target_addr="$3"
  local vhost_conf="/usr/local/lsws/conf/vhosts/${domain}/vhost.conf"

  if [[ ! -f "${vhost_conf}" ]]; then
    echo "WARNING: Missing ${vhost_conf}; skipping proxy injection for ${domain}." >&2
    return 1
  fi

  cp "${vhost_conf}" "${vhost_conf}.bak.$(date +%Y%m%d%H%M%S)"

  python3 - "${vhost_conf}" "${ext_name}" "${target_addr}" <<'PY' || php -r '
    [$file, $name, $addr] = [$argv[1], $argv[2], $argv[3]];
    $text = file_get_contents($file);
    $text = preg_replace("/\n?# BEGIN LMSOUT PROXY " . preg_quote($name, "/") . "[\s\S]*?# END LMSOUT PROXY " . preg_quote($name, "/") . "\n?/m", "\n", $text);
    $block = "\n# BEGIN LMSOUT PROXY {$name}\nextprocessor {$name} {\n  type                    proxy\n  address                 {$addr}\n  maxConns                200\n  pcKeepAliveTimeout      60\n  initTimeout             60\n  retryTimeout            0\n  respBuffer              0\n}\n\ncontext / {\n  type                    proxy\n  handler                 {$name}\n  addDefaultCharset       off\n  extraHeaders            <<<END_HEADERS\nX-Forwarded-Proto https\nEND_HEADERS\n}\n# END LMSOUT PROXY {$name}\n";
    file_put_contents($file, rtrim($text) . "\n" . $block);
  ' "${vhost_conf}" "${ext_name}" "${target_addr}"
import sys, re, pathlib
p = pathlib.Path(sys.argv[1])
name, addr = sys.argv[2], sys.argv[3]
text = p.read_text()
text = re.sub(rf"\n?# BEGIN LMSOUT PROXY {re.escape(name)}[\s\S]*?# END LMSOUT PROXY {re.escape(name)}\n?", "\n", text)
block = f"""
# BEGIN LMSOUT PROXY {name}
extprocessor {name} {{
  type                    proxy
  address                 {addr}
  maxConns                200
  pcKeepAliveTimeout      60
  initTimeout             60
  retryTimeout            0
  respBuffer              0
}}

context / {{
  type                    proxy
  handler                 {name}
  addDefaultCharset       off
  extraHeaders            <<<END_HEADERS
X-Forwarded-Proto https
END_HEADERS
}}
# END LMSOUT PROXY {name}
"""
p.write_text(text.rstrip() + "\n" + block)
PY

  log "Configured OpenLiteSpeed reverse proxy: https://${domain} -> http://${target_addr}"
}

CHANGED="false"
if ensure_vhost "${MOODLE_HOST}"; then
  configure_ols_proxy "${MOODLE_HOST}" "out_moodle_edge" "127.0.0.1:8089" && CHANGED="true"
fi

if ensure_vhost "${VAULT_HOST}"; then
  configure_ols_proxy "${VAULT_HOST}" "out_vault_edge" "127.0.0.1:9001" && CHANGED="true"
fi

if [[ "${CHANGED}" == "true" ]] && [[ -x /usr/local/lsws/bin/lswsctrl ]]; then
  log "Testing and reloading OpenLiteSpeed configuration..."
  /usr/local/lsws/bin/lswsctrl restart
fi

log "Testing subdomain origin routing via local HTTPS/SNI..."
for pair in "${MOODLE_HOST}:/" "${VAULT_HOST}:/out/console/auth/login/"; do
  host="${pair%%:*}"
  path="${pair#*:}"
  code="$(curl -k -sS -o /dev/null -w '%{http_code}' --resolve "${host}:443:127.0.0.1" --resolve "${host}:80:127.0.0.1" "https://${host}${path}" 2>/dev/null || echo 000)"
  printf '  https://%s%s (local origin proxy): HTTP %s\n' "${host}" "${path}" "${code}"
done
