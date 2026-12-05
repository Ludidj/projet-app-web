
FROM node:22-alpine AS frontend

WORKDIR /workspace
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM php:8.2-apache AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates git unzip libonig-dev libsqlite3-dev libpng-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . .
COPY --from=frontend /workspace/public/build ./public/build

FROM php-base AS testing

RUN composer install --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

FROM php-base AS production

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

RUN chmod +x docker/entrypoint-prod.sh

CMD ["./docker/entrypoint-prod.sh"]
