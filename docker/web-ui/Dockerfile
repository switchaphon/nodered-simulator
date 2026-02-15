# Web UI (Laravel) Docker Image
# Multi-stage build for optimized production image

# =============================================
# Build stage: Full toolchain for compiling
# =============================================
FROM php:8.2-fpm-alpine AS build

# Install ALL dependencies (build + runtime)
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
    icu-dev \
    openssl

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_sqlite zip gd bcmath pcntl intl

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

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

# Clear stale view cache before building frontend
RUN php artisan view:clear

# Build frontend assets
RUN npm run build

# Remove build-only artifacts that must NOT ship to production
RUN rm -rf node_modules

# =============================================
# Production stage: Minimal runtime image
# =============================================
FROM php:8.2-fpm-alpine AS production

# Install ONLY runtime dependencies (no -dev packages, no nodejs/npm/git)
RUN apk add --no-cache \
    curl \
    libpng \
    libzip \
    zip \
    unzip \
    sqlite-libs \
    nginx \
    supervisor \
    icu-libs \
    openssl

# Copy pre-compiled PHP extensions from build stage (same base image)
COPY --from=build /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=build /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

# Install Composer (kept for potential future entrypoint needs)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy application from build stage (node_modules already removed)
COPY --from=build /var/www/html /var/www/html

# Copy default configuration from source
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
