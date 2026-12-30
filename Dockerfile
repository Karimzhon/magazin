# PHP 8.1.34 с исправлением уязвимости PHP2Shell (CVE-2026-109618, CVE-2026-109619).
# Готового выпуска 8.1 с исправлением нет, поэтому PHP собирается с патчем
# из официальной ветки PHP-8.1-CVE-2026-109618-109619.
FROM php:8.1.34-cli-trixie AS php-build

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libonig-dev \
        libsqlite3-dev \
        libssl-dev \
        libxml2-dev \
        patch \
        zlib1g-dev

COPY docker/php/php2shell.patch /tmp/php2shell.patch

RUN docker-php-source extract \
    && cd /usr/src/php \
    && patch -p1 --fuzz=0 < /tmp/php2shell.patch \
    && ./configure \
        --prefix=/usr/local \
        --with-config-file-path=/usr/local/etc/php \
        --with-config-file-scan-dir=/usr/local/etc/php/conf.d \
        --disable-cgi \
        --disable-phpdbg \
        --enable-mbstring \
        --enable-opcache \
        --enable-pcntl \
        --with-openssl \
        --with-pdo-sqlite \
        --with-sqlite3 \
        --with-zlib \
    && make -j"$(nproc)" \
    && make install


# Чистый образ, в котором стандартный PHP заменён исправленным.
FROM php:8.1.34-cli-trixie AS php

RUN rm -f /usr/local/etc/php/conf.d/docker-php-ext-*.ini

COPY --from=php-build /usr/local/bin/php /usr/local/bin/php
COPY --from=php-build /usr/local/lib/php/extensions /usr/local/lib/php/extensions
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

# Сборка остановится, если версия PHP не та или не хватает расширения.
RUN php --version | grep -q 'PHP 8.1.34' \
    && php -r 'exit(extension_loaded("pdo_sqlite") && extension_loaded("Zend OPcache") ? 0 : 1);'


FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --no-interaction \
    --ignore-platform-reqs


FROM vendor AS vendor-dev

RUN composer install \
    --no-scripts \
    --no-autoloader \
    --no-interaction \
    --ignore-platform-reqs


FROM node:22-slim AS frontend

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build


FROM php AS source

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .
COPY .env.example .env
RUN chmod +x docker/entrypoint.sh \
    && mkdir -p /data \
    && chown -R www-data:www-data /data app bootstrap/cache lang routes storage


# Автотесты: docker compose run --rm test
FROM source AS test

COPY --from=vendor-dev /app/vendor ./vendor
RUN composer dump-autoload --no-scripts
USER www-data
CMD ["php", "artisan", "test"]


# Рабочая система
FROM source AS app

COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize --no-scripts
USER www-data
VOLUME /data
EXPOSE 8000
ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
