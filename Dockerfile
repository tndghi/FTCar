FROM node:22-alpine AS assets

WORKDIR /var/www/html
COPY . .
RUN npm install --ignore-scripts --no-audit --no-fund \
    && npm run build

FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libsqlite3-dev libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" mbstring pdo_sqlite zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader \
    && mkdir -p /data \
    && chown -R www-data:www-data storage bootstrap/cache /data \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

COPY --from=assets /var/www/html/public/build /var/www/html/public/build
COPY php/ftcars.ini /usr/local/etc/php/conf.d/ftcars.ini

EXPOSE 80

CMD ["apache2-foreground"]