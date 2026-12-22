#!/bin/sh
set -eu

# Адрес сайта: SITE_ORIGIN (свой домен) или адрес, который выдал Render
SITE_ORIGIN="${SITE_ORIGIN:-${RENDER_EXTERNAL_URL:-}}"
export SITE_ORIGIN
export FLAZER_STAGE=staging

PORT="${PORT:-10000}"
export PORT
sed -i -E "s/^Listen [0-9]+$/Listen $PORT/" /etc/apache2/ports.conf

php /opt/flazer/wait-db.php
# Дальше как на локальном стенде: конфиги MODX, перехват писем, configure.php
exec /opt/flazer/entrypoint-dev.sh "$@"
