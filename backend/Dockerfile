FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql
RUN a2enmod rewrite headers

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/uploads /var/www/html/cache/ratelimit \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/cache \
    && chmod -R 755 /var/www/html/uploads /var/www/html/cache

RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

EXPOSE 80
