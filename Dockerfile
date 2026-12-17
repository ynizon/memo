# Memo: Laravel (Apache + PHP) with Node and Chromium for the automatic Linxo import
# Everything that must be kept is in the /data volume: .env, database.sqlite, storage/ (see docker/entrypoint.sh)
ARG PHP_VERSION=8.5

# Node dependencies used at runtime (playwright-core only, the front assets are already built in public/build)
FROM node:24-slim AS node-deps
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --ignore-scripts

FROM php:${PHP_VERSION}-apache

# Chromium is driven by scripts/linxo-export.mjs
RUN apt-get update \
    && apt-get install -y --no-install-recommends chromium fonts-liberation unzip ca-certificates \
    && rm -rf /var/lib/apt/lists/*

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl zip bcmath gd opcache pdo_sqlite

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node-deps /usr/local/bin/node /usr/local/bin/node

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    CHROME_PATH=/usr/bin/chromium \
    CHROME_ARGS="--no-sandbox --disable-dev-shm-usage" \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite

RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && a2enmod rewrite headers \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=20M\npost_max_size=20M\n' > "$PHP_INI_DIR/conf.d/memo.ini"

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
COPY --from=node-deps /app/node_modules ./node_modules

# .env and storage/ are links to the /data volume
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover \
    && rm -rf storage .env \
    && mkdir -p /data bootstrap/cache \
    && ln -s /data/storage storage \
    && ln -s /data/.env .env \
    && chown -R www-data:www-data /data bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/memo-entrypoint
RUN chmod +x /usr/local/bin/memo-entrypoint

VOLUME ["/data"]
# Watchtower on the NAS redeploys the container when a new image is published
LABEL com.centurylinklabs.watchtower.enable="true"

EXPOSE 80

ENTRYPOINT ["memo-entrypoint"]
CMD ["apache2-foreground"]
