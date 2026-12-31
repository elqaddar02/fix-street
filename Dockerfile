# Production image. DEPLOYMENT.md explains how it is used.

# PHP libraries, first: the styles are built from some of their templates too.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# Styles and scripts.
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit
COPY --from=vendor /app .
RUN npm run build

# The site: nginx and PHP, running as an ordinary user on port 8080.
FROM serversideup/php:8.3-fpm-nginx

# When the container starts: update the database tables, link the photo folder
# and cache the settings. It never seeds or empties the database.
ENV AUTORUN_ENABLED=true \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=8M \
    PHP_POST_MAX_SIZE=10M \
    HEALTHCHECK_PATH=/up

COPY --from=vendor --chown=www-data:www-data /app /var/www/html
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build
RUN php artisan package:discover --ansi
