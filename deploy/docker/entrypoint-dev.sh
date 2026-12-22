#!/bin/sh
set -eu

mkdir -p /var/lib/flazer/mail /var/lib/flazer/sessions /var/lib/flazer/audit \
         /var/www/html/core/config /var/www/html/core/cache /var/www/html/assets/cache_image

if [ ! -f /var/www/html/core/config/config.inc.php ]; then
    cp /opt/flazer/config.inc.php /var/www/html/core/config/config.inc.php
fi

if [ ! -f /var/www/html/core/config/forms.local.php ]; then
    cat > /var/www/html/core/config/forms.local.php <<'EOF'
<?php
return ['capture'=>true,'host'=>'127.0.0.1','port'=>1025];
EOF
fi

if [ ! -f /var/www/html/config.core.php ]; then
    cat > /var/www/html/config.core.php <<'EOF'
<?php
define('MODX_CORE_PATH', __DIR__.'/core/');
define('MODX_CONFIG_KEY','config');
EOF
fi

for sub in manager connectors; do
    if [ -d "/var/www/html/$sub" ] && [ ! -f "/var/www/html/$sub/config.core.php" ]; then
        cat > "/var/www/html/$sub/config.core.php" <<'EOF'
<?php
define('MODX_CORE_PATH', dirname(__DIR__).'/core/');
define('MODX_CONFIG_KEY','config');
EOF
    fi
done

chown -R www-data:www-data /var/lib/flazer /var/www/html/core/cache /var/www/html/assets/cache_image

python3 /opt/flazer/smtp_capture.py &
php /opt/flazer/configure.php

chown -R www-data:www-data /var/lib/flazer /var/www/html/core/cache

exec docker-php-entrypoint "$@"
