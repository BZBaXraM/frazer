#!/bin/sh
set -eu
mkdir -p /var/lib/flazer/mail /var/lib/flazer/sessions /var/lib/flazer/audit
chown -R www-data:www-data /var/lib/flazer /var/www/html/core/cache /var/www/html/assets/uploads /var/www/html/assets/cache_image
python3 /opt/flazer/smtp_capture.py &
php /opt/flazer/configure.php
chown -R www-data:www-data /var/lib/flazer /var/www/html/core/cache
exec docker-php-entrypoint "$@"
