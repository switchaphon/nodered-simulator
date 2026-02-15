# Web UI (Laravel) Docker Image
# Multi-stage build for optimized production image

FROM php:8.2-fpm-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    sqlite \
    sqlite-dev \
    nodejs \
    npm \
    nginx \
    supervisor \
    icu-dev \
    openssl

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_sqlite zip gd bcmath pcntl intl

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# -----------------------------------
# Build stage: Install dependencies
# -----------------------------------
FROM base AS build

ARG APP_VERSION=dev

# Copy composer files
COPY web-ui/composer.json web-ui/composer.lock ./

# Install PHP dependencies
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy package files for npm
COPY web-ui/package.json web-ui/package-lock.json ./

# Install npm dependencies
RUN npm ci

# Copy application source
COPY web-ui/ .

# Create .env from example (will be overridden by entrypoint if needed)
RUN cp .env.example .env

# Generate optimized autoloader (must come before artisan commands)
RUN composer dump-autoload --optimize

# Generate application key
RUN php artisan key:generate --force

# Stamp version from git tag into config
RUN sed -i "s/'version' => '.*'/'version' => '${APP_VERSION}'/" config/app.php

# Build frontend assets
RUN npm run build

# -----------------------------------
# Production stage
# -----------------------------------
FROM base AS production

# Copy application from build stage
COPY --from=build /var/www/html /var/www/html

# Copy default configuration from source
# Note: With the new architecture, JS files load config at runtime from shared volume.
# We copy the default config to be used for initial DB seeding if needed.
WORKDIR /tmp/nodered
COPY config/managed_config.default.json ./config/managed_config.json
RUN cp config/managed_config.json /var/www/managed_config.json

# Return to application directory
WORKDIR /var/www/html

# Copy nginx configuration
COPY docker/web-ui/nginx.conf /etc/nginx/http.d/default.conf

# Copy supervisor configuration
COPY docker/web-ui/supervisord.conf /etc/supervisord.conf

# Copy entrypoint script
COPY docker/web-ui/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Create necessary directories and set permissions
RUN mkdir -p /var/www/html/storage/logs \
    && mkdir -p /var/www/html/storage/framework/cache \
    && mkdir -p /var/www/html/storage/framework/sessions \
    && mkdir -p /var/www/html/storage/framework/views \
    && mkdir -p /var/www/html/bootstrap/cache \
    && mkdir -p /etc/nginx/ssl \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Expose HTTPS port
EXPOSE 443

# Start with supervisor (manages nginx + php-fpm)
ENTRYPOINT ["/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisord.conf", "-n"]
