# syntax=docker/dockerfile:1

# -----------------------------------------------------------------------------
# Composer (vendor)
# -----------------------------------------------------------------------------
FROM php:8.4-cli-bookworm AS vendor

ENV COMPOSER_ALLOW_SUPERUSER=1

RUN sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

ARG INSTALL_DEV_DEPS=false

COPY composer.json composer.lock ./

RUN --mount=type=cache,target=/root/.composer/cache \
    if [ "$INSTALL_DEV_DEPS" = "true" ]; then \
        composer install --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs; \
    else \
        composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs; \
    fi

COPY . .

RUN --mount=type=cache,target=/root/.composer/cache \
    if [ "$INSTALL_DEV_DEPS" = "true" ]; then \
        composer dump-autoload --optimize --no-scripts; \
    else \
        composer dump-autoload --optimize --no-dev --classmap-authoritative --no-scripts; \
    fi

# -----------------------------------------------------------------------------
# Assets (Vite) — necesita ziggy desde vendor
# -----------------------------------------------------------------------------
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json vite.config.ts tsconfig.json ./
COPY resources ./resources
COPY public ./public
COPY --from=vendor /var/www/vendor/tightenco/ziggy ./vendor/tightenco/ziggy

RUN --mount=type=cache,target=/root/.npm \
    npm ci && npm run build

# -----------------------------------------------------------------------------
# Runtime (PHP-FPM)
# -----------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS app

ARG INSTALL_XDEBUG=false
ARG USER_ID=33
ARG GROUP_ID=33

# Extensiones: SQLite (default), MySQL central, SQL Server tienda/central.
RUN sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates curl gnupg2 unzip \
        libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev \
        libzip-dev libicu-dev libonig-dev libxml2-dev \
        libsqlite3-dev sqlite3 \
        unixodbc-dev \
    && curl -fsSL https://packages.microsoft.com/keys/microsoft.asc \
        | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg \
    && echo "deb [arch=amd64 signed-by=/usr/share/keyrings/microsoft-prod.gpg] https://packages.microsoft.com/debian/12/prod bookworm main" \
        > /etc/apt/sources.list.d/mssql-release.list \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql pdo_sqlite mbstring exif pcntl bcmath zip intl sockets gd opcache \
    && pecl install sqlsrv-5.13.1 pdo_sqlsrv-5.13.1 \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv \
    && if [ "$INSTALL_XDEBUG" = "true" ]; then \
        pecl install xdebug && docker-php-ext-enable xdebug; \
    fi \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/php/opcache-prod.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/zz-uploads.ini

RUN echo 'log_errors=On' > /usr/local/etc/php/conf.d/zz-logging.ini \
    && echo 'error_log=/proc/self/fd/2' >> /usr/local/etc/php/conf.d/zz-logging.ini \
    && sed -i \
        -e 's/^pm.max_children = .*/pm.max_children = 8/' \
        -e 's/^pm.start_servers = .*/pm.start_servers = 2/' \
        -e 's/^pm.min_spare_servers = .*/pm.min_spare_servers = 1/' \
        -e 's/^pm.max_spare_servers = .*/pm.max_spare_servers = 3/' \
        -e 's/^;\\?pm.max_requests = .*/pm.max_requests = 500/' \
        /usr/local/etc/php-fpm.d/www.conf

WORKDIR /var/www

COPY --from=vendor --chown=${USER_ID}:${GROUP_ID} /var/www /var/www
COPY --from=assets --chown=${USER_ID}:${GROUP_ID} /app/public/build /var/www/public/build

RUN if [ "$USER_ID" != "33" ] || [ "$GROUP_ID" != "33" ]; then \
        groupmod -o -g "$GROUP_ID" www-data \
        && usermod -o -u "$USER_ID" -g "$GROUP_ID" www-data; \
    fi \
    && mkdir -p database storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache database

COPY docker/entrypoint.sh /usr/local/bin/unito-ventas-entrypoint
RUN chmod +x /usr/local/bin/unito-ventas-entrypoint

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD php -r "exit(@stream_socket_client('tcp://127.0.0.1:9000', \$e, \$es, 1) ? 0 : 1);"

EXPOSE 9000
USER www-data
ENTRYPOINT ["/usr/local/bin/unito-ventas-entrypoint"]
CMD ["php-fpm"]
