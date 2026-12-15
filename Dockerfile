# ==============================================================================
# Stage 1: Base PHP 8.4-FPM + Nginx + Required Extensions + Composer
# ==============================================================================
FROM php:8.4-fpm-bookworm AS base

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        gettext-base \
        sqlite3 \
        libsqlite3-dev \
        libonig-dev \
        libxml2-dev \
        libzip-dev \
        libicu-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libwebp-dev \
        unzip \
        curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_sqlite \
        mbstring \
        bcmath \
        gd \
        xml \
        zip \
        intl \
        opcache \
        pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ==============================================================================
# Stage 2: Composer Production Dependencies
# ==============================================================================
FROM base AS vendor

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader

COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer dump-autoload --optimize --no-dev --no-interaction

# ==============================================================================
# Stage 3: Frontend Asset Build (Vite + Tailwind CSS v4)
# ==============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN npm run build

# ==============================================================================
# Stage 4: Final Production Runtime (Railway Ready)
# ==============================================================================
FROM base AS production

COPY --from=vendor /var/www/html /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY docker/php/production.ini /usr/local/etc/php/conf.d/99-production.ini
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /opt/laravel-database \
    && cp -a /var/www/html/database/migrations /opt/laravel-database/migrations \
    && cp -a /var/www/html/database/seeders /opt/laravel-database/seeders \
    && cp -a /var/www/html/database/factories /opt/laravel-database/factories \
    && rm -rf /var/www/html/public/storage \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

ENV PORT=8080
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS "http://127.0.0.1:${PORT:-8080}/up" || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
