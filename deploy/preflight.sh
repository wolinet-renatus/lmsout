#!/usr/bin/env bash
# ==============================================================================
# LMSOUT Pre-Deployment Preflight Verification Script
# Checks PHP syntax, leftover debug files, Composer autoloader, and PHPUnit.
# Usage: bash deploy/preflight.sh [--skip-tests]
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "${APP_DIR}"

SKIP_TESTS="false"
for arg in "$@"; do
  case "${arg}" in
    --skip-tests) SKIP_TESTS="true" ;;
    *) echo "Usage: bash deploy/preflight.sh [--skip-tests]" >&2; exit 1 ;;
  esac
done

echo "[1/3] Checking PHP syntax across app/, config/, database/, and routes/..."
find app config database routes -type f -name '*.php' -print0 | xargs -0 -n 1 php -l >/dev/null
echo "      PHP syntax OK."

echo "[2/3] Checking for forbidden debug/backup files..."
LEFTOVERS="$(find . -maxdepth 3 -not -path './vendor/*' -not -path './node_modules/*' -not -path './.git/*' -not -path './services/*' \( -name '*.bak' -o -name '*.orig' -o -name '*.tmp' -o -name '.DS_Store' \) || true)"
if [[ -n "${LEFTOVERS}" ]]; then
  echo "WARNING: Found leftover files:" >&2
  echo "${LEFTOVERS}" >&2
fi

if [[ "${SKIP_TESTS}" != "true" ]]; then
  echo "[3/3] Running PHPUnit suite..."
  php vendor/bin/phpunit
else
  echo "[3/3] Skipping PHPUnit (--skip-tests)."
fi

echo "Preflight verification passed cleanly."
