FROM php:8.4-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN apt-get update && apt-get install -y --no-install-recommends unzip libzip-dev libonig-dev libxml2-dev libcurl4-openssl-dev \
    && docker-php-ext-install pdo_mysql bcmath mbstring xml curl zip opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php-production.ini /usr/local/etc/php/conf.d/99-pawcare.ini
WORKDIR /var/www/html
COPY . .
RUN chmod -R a+rX app bootstrap config database resources routes public \
    && chmod a+r artisan composer.json composer.lock
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /var/cache/pawcare/views \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chown -R www-data:www-data /var/cache/pawcare \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 80
