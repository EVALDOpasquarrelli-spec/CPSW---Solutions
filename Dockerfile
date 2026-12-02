FROM composer:2 AS composer
FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libzip-dev unzip \
    && docker-php-ext-install pdo_mysql mbstring zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
COPY . .
RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
    && printf '<Directory %s>\n  Options -Indexes +FollowSymLinks\n  AllowOverride All\n  Require all granted\n</Directory>\n' "$APACHE_DOCUMENT_ROOT" > /etc/apache2/conf-available/lirandzu-public.conf \
    && a2enconf lirandzu-public \
    && mkdir -p storage/logs storage/private/requests storage/private/providers storage/private/contracts \
    && chown -R www-data:www-data storage \
    && chmod -R 0750 storage

COPY docker/start.sh /usr/local/bin/lirandzu-start
RUN chmod 0755 /usr/local/bin/lirandzu-start
EXPOSE 3000
CMD ["/usr/local/bin/lirandzu-start"]
