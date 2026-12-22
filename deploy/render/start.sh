#!/bin/sh
set -eu
php /opt/flazer/stage.php
chown -R www-data:www-data /var/lib/flazer /var/www/html/core/cache
exec apache2-foreground
