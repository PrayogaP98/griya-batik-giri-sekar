FROM php:8.3-apache

WORKDIR /var/www/html

RUN a2enmod rewrite \
    && printf "ServerName localhost\n" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

COPY . /var/www/html/

RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/data

EXPOSE 80

CMD ["sh", "-c", "PORT_TO_USE=${PORT:-80}; sed -ri \"s/^Listen [0-9]+/Listen ${PORT_TO_USE}/\" /etc/apache2/ports.conf && sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/\" /etc/apache2/sites-available/000-default.conf && mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data && exec apache2-foreground"]
