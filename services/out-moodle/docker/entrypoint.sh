#!/bin/sh
set -e

cd /var/www/moodle

mkdir -p /var/www/moodledata
chown -R www-data:www-data /var/www/moodledata

if [ ! -f /var/www/moodle/config.php ]; then
  cp /var/www/moodle/docker/config.docker.php /var/www/moodle/config.php
fi

# Wait briefly for MariaDB on out-bridge
DB_HOST="${MOODLE_DBHOST:-out-db}"
DB_PORT="${MOODLE_DBPORT:-3306}"
echo "Waiting for OUT database ${DB_HOST}:${DB_PORT}..."
i=0
until php -r "exit(@fsockopen('${DB_HOST}', ${DB_PORT}) ? 0 : 1);" 2>/dev/null; do
  i=$((i + 1))
  if [ "$i" -ge 30 ]; then
    echo "Database unreachable after 60s; continuing startup."
    break
  fi
  sleep 2
done

# Auto-install database schema if fresh
if ! php admin/cli/cfg.php --name=version >/dev/null 2>&1; then
  echo "Installing OUT Moodle database schema..."
  php admin/cli/install_database.php \
    --agree-license \
    --fullname="${MOODLE_SITE_FULLNAME:-OUT Open Educational Resources & Virtual Labs}" \
    --shortname="${MOODLE_SITE_SHORTNAME:-OUT-OER}" \
    --adminuser="${MOODLE_ADMIN_USER:-outadmin}" \
    --adminpass="${MOODLE_ADMIN_PASS:-OutMoodleAdmin2026!}" \
    --adminemail="${MOODLE_ADMIN_EMAIL:-iemt@out.ac.tz}" || true

  php admin/cli/upgrade.php --non-interactive || true

  # Enable Web Services + REST protocol & RustFS ObjectFS settings
  php admin/cli/cfg.php --name=enablewebservices --set=1 || true
  php admin/cli/cfg.php --name=webserviceprotocols --set=rest || true

  if [ -n "${MOODLE_RUSTFS_ENDPOINT:-}" ] && [ -d admin/tool/objectfs ]; then
    php admin/cli/cfg.php --component=tool_objectfs --name=enabletasks --set=1 || true
    php admin/cli/cfg.php --component=tool_objectfs --name=filesystem --set='\tool_objectfs\s3_file_system' || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_base_url --set="${MOODLE_RUSTFS_ENDPOINT}" || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_key --set="${MOODLE_RUSTFS_KEY:-}" || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_secret --set="${MOODLE_RUSTFS_SECRET:-}" || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_bucket --set="${MOODLE_RUSTFS_BUCKET:-out-moodle-objects}" || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_bucket_acl --set="private" || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_region --set="${RUSTFS_REGION:-af-east-tz-1}" || true
    php admin/cli/cfg.php --component=tool_objectfs --name=s3_usesdkcreds --set=0 || true
  fi
else
  # Existing database: run upgrade-safe plugin upgrades if new plugins were added
  php admin/cli/upgrade.php --non-interactive || true
fi

# Always ensure LMSOUT Unified Bridge Web Service & token are initialized
if [ -f /var/www/moodle/local/outsso/cli/bootstrap_bridge.php ]; then
  php /var/www/moodle/local/outsso/cli/bootstrap_bridge.php >/dev/null 2>&1 || true
fi

# Ensure cron daemon runs in background
cron || crond -b -l 8 || true

exec "$@"
