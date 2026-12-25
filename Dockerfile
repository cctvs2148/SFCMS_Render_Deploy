FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint
RUN chmod +x /usr/local/bin/render-entrypoint

WORKDIR /var/www/html
COPY . /var/www/html

RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000
CMD ["/usr/local/bin/render-entrypoint"]
