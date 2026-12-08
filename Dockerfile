FROM php:8.2-apache

COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
# Switch Debian package repositories from HTTP to HTTPS
RUN set -eux; \
    sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources; \
    apt-get update; \
    apt-get install -y --no-install-recommends libcurl4-openssl-dev; \
    docker-php-ext-install pdo_mysql curl; \
    a2enmod rewrite; \
    rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

EXPOSE 80

# Configure Apache logging
COPY docker/apache/app-logging.conf /etc/apache2/conf-available/app-logging.conf

RUN printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername app-logging \
    && a2enmod setenvif \
    && sed -i '/CustomLog/d' /etc/apache2/sites-available/000-default.conf \
    && sed -i '/CustomLog/d' /etc/apache2/conf-available/other-vhosts-access-log.conf