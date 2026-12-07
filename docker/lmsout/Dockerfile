# Multi-stage production Dockerfile for LMSOUT (Laravel 13 + FFmpeg + Supervisor)
FROM node:22-bookworm-slim AS assets

WORKDIR /build
COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.3-fpm-bookworm AS app

LABEL org.opencontainers.image.title="LMSOUT Application Runtime" \
      org.opencontainers.image.description="Unified OUT Learning Management & Short Courses MIS (Laravel 13 + FFmpeg HLS Worker)" \
      org.opencontainers.image.vendor="Wolinet Technology (for The Open University of Tanzania — OUT)" \
      org.opencontainers.image.authors="Renatus Bernardo <renatus@wolinet.com>" \
      org.opencontainers.image.source="https://github.com/wolinet-renatus/lmsout" \
      org.opencontainers.image.licenses="Proprietary — Wolinet Licence"

RUN set -eux; \
    export DEBIAN_FRONTEND=noninteractive; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
      bash curl ffmpeg git default-mysql-client supervisor tzdata unzip \
      libfreetype6-dev libicu-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev libxml2-dev libonig-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" bcmath exif gd intl mbstring opcache pcntl pdo_mysql xml zip; \
    pecl install redis; \
    docker-php-ext-enable redis; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
COPY --from=assets /build/public/build ./public/build

COPY docker/lmsout/php.ini /usr/local/etc/php/conf.d/99-lmsout.ini
COPY docker/lmsout/supervisord.conf /etc/supervisord.conf
COPY docker/lmsout/entrypoint.sh /usr/local/bin/lmsout-entrypoint.sh

RUN rm -f bootstrap/cache/*.php && \
    composer dump-autoload --no-dev --optimize --no-scripts && \
    chmod +x /usr/local/bin/lmsout-entrypoint.sh && \
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private storage/app/tmp storage/app/backups bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000

HEALTHCHECK --interval=20s --timeout=5s --start-period=20s --retries=3 \
    CMD php-fpm -t || exit 1

ENTRYPOINT ["/usr/local/bin/lmsout-entrypoint.sh"]
CMD ["php-fpm", "-F"]
