
FROM php:8.2-apache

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
