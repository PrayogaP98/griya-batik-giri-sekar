FROM php:8.3-apache

WORKDIR /var/www/html

RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork rewrite \
    && printf "ServerName localhost\n" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && apache2ctl -t

COPY . /var/www/html/

RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/data

EXPOSE 8080

CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; PORT_TO_USE=${PORT:-8080}; sed -ri \"s/^Listen [0-9]+/Listen ${PORT_TO_USE}/\" /etc/apache2/ports.conf && sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/\" /etc/apache2/sites-available/000-default.conf && mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data && exec apache2-foreground"]
