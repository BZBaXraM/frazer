# Тестовый сайт (MODX) для Render: код внутри образа. Контекст сборки — корень репозитория.
FROM php:8.4-apache-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
    libicu-dev libzip-dev libonig-dev libcurl4-openssl-dev python3 \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j2 gd intl zip mbstring pdo_mysql mysqli curl \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

COPY deploy/docker/apache.conf /etc/apache2/conf-available/flazer.conf
COPY deploy/render/apache.conf /etc/apache2/conf-available/flazer-render.conf
COPY deploy/render/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/docker/php.ini /usr/local/etc/php/conf.d/flazer.ini
COPY deploy/docker/config.inc.php deploy/docker/configure.php deploy/docker/smtp_capture.py \
     deploy/docker/smoke.php deploy/docker/entrypoint-dev.sh \
     deploy/render/entrypoint.sh deploy/render/start.sh deploy/render/wait-db.php \
     deploy/render/stage.php deploy/render/healthz.php \
     /opt/flazer/
RUN a2enconf flazer flazer-render && chmod +x /opt/flazer/*.sh

COPY --chown=www-data:www-data local-site/ /var/www/html/

ENTRYPOINT ["/opt/flazer/entrypoint.sh"]
CMD ["/opt/flazer/start.sh"]
