FROM php:8.3-apache
WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y unzip && docker-php-ext-install pdo_mysql
RUN a2enmod rewrite && sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf

COPY . .
RUN composer install --no-dev --no-interaction --optimize-autoloader
RUN chown -R www-data:www-data storage bootstrap/cache

CMD ["sh", "start.sh"]