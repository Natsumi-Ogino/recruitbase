# syntax=docker/dockerfile:1
FROM php:8.5-apache AS runtime

ENV PORT=10000 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite remoteip \
    && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/; s@DocumentRoot /var/www/html@DocumentRoot /var/www/html/public@' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' '    AllowOverride None' '    Options +FollowSymLinks -Indexes' '    Include /var/www/html/public/.htaccess' '</Directory>' 'ServerTokens Prod' 'ServerSignature Off' 'RemoteIPHeader CF-Connecting-IP' 'RemoteIPTrustedProxy ::1' > /etc/apache2/conf-available/recruitbase.conf \
    && a2enconf recruitbase

WORKDIR /var/www/html
COPY app/ app/
COPY bootstrap/app.php bootstrap/providers.php bootstrap/
COPY config/ config/
COPY database/migrations/ database/migrations/
COPY database/seeders/ database/seeders/
COPY public/.htaccess public/favicon.ico public/index.php public/robots.txt public/
COPY resources/ resources/
COPY routes/ routes/
COPY artisan composer.json composer.lock ./

RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

FROM runtime AS php-dependencies
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress

FROM node:24-bookworm-slim AS frontend
WORKDIR /build
COPY package.json package-lock.json vite.config.js ./
COPY resources/ resources/
COPY --from=php-dependencies /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ vendor/laravel/framework/src/Illuminate/Pagination/resources/views/
RUN npm ci --no-audit --no-fund && npm run build

FROM runtime
COPY --from=php-dependencies /var/www/html/vendor/ vendor/
COPY --from=frontend /build/public/build/ public/build/
RUN chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000
