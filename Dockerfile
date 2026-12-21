# Stage 1: Build Vite frontend assets
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm ci && npm run build

# Stage 2: PHP 8.3 FPM application image (with Chromium + Urdu fonts for PDFs)
FROM php:8.3-fpm-bookworm AS app

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    postgresql-client \
    chromium \
    fonts-noto-core \
    fonts-noto-extra \
    fontconfig \
    && fc-cache -fv \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        bcmath \
        intl \
        mbstring \
        zip \
        gd \
        opcache \
        pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY deploy/docker/php/custom.ini /usr/local/etc/php/conf.d/99-educore.ini

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev \
    && cp deploy/docker/entrypoint.sh /usr/local/bin/educore-entrypoint \
    && sed -i 's/\r$//' /usr/local/bin/educore-entrypoint \
    && chmod +x /usr/local/bin/educore-entrypoint \
    && mkdir -p storage/app/private storage/app/public storage/app/temp_pdf storage/app/backups/db \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["/usr/local/bin/educore-entrypoint"]
CMD ["php-fpm"]

# Stage 3: Nginx web container
FROM nginx:1.27-alpine AS web
COPY deploy/docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
EXPOSE 80
