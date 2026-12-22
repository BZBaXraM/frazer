FROM php:8.4-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libicu-dev libzip-dev libonig-dev libcurl4-openssl-dev python3 \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j2 gd intl zip mbstring pdo_mysql mysqli curl \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*
COPY public_html/ /var/www/html/
COPY docker/apache.conf /etc/apache2/conf-available/flazer.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/flazer.ini
COPY docker/configure.php docker/smtp_capture.py docker/entrypoint.sh docker/smoke.php /opt/flazer/
RUN a2enconf flazer && chmod +x /opt/flazer/entrypoint.sh \
 && mkdir -p /var/lib/flazer/audit /var/lib/flazer/mail /var/lib/flazer/sessions /var/www/html/core/cache /var/www/html/assets/cache_image \
 && chown -R www-data:www-data /var/www/html /var/lib/flazer \
 && chmod 440 /var/www/html/core/config/config.inc.php
ENTRYPOINT ["/opt/flazer/entrypoint.sh"]
CMD ["apache2-foreground"]
