# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Base PHP 8.4 FPM + GD (FreeType/PNG/JPEG) + MySQL + DejaVu Fonts
# ==============================================================================
FROM docker.io/library/php:8.4-fpm-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        unzip \
        git \
        fonts-dejavu-core \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        gd \
        pdo_mysql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        zip \
        intl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-phqrueue.ini

WORKDIR /var/www/html

# ==============================================================================
# Stage 2: Composer Production Dependencies
# ==============================================================================
FROM php-base AS vendor

COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY artisan ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY routes ./routes

RUN composer dump-autoload --no-dev --optimize --no-scripts

# ==============================================================================
# Stage 3: Frontend Assets Build (Bun + Vite + Tailwind CSS v4)
# ==============================================================================
FROM docker.io/oven/bun:1 AS assets

WORKDIR /app

COPY package.json bun.lock ./
RUN bun install --frozen-lockfile

COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
    ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN mkdir -p storage/framework/views \
    && bun --bun run build

# ==============================================================================
# Stage 4: Laravel PHP-FPM Runtime Image (target: app)
# ==============================================================================
FROM php-base AS app

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && rm -rf docker node_modules tests .git \
    && rm -f bootstrap/cache/*.php \
    && mkdir -p \
        storage/app/private \
        storage/app/public/tickets \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        qr-codes-1080 \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache qr-codes-1080

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# ==============================================================================
# Stage 5: Nginx Web Server Image with Built Static Assets (target: nginx)
# ==============================================================================
FROM docker.io/library/nginx:1.27-alpine AS nginx

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

RUN mkdir -p /var/www/html/storage/app/public \
    && rm -rf /var/www/html/public/storage \
    && ln -s /var/www/html/storage/app/public /var/www/html/public/storage

EXPOSE 80
