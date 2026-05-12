FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server \
    && docker-php-ext-install mysqli \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html/
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh \
    && chown -R www-data:www-data /var/www/html

ENV START_EMBEDDED_DB=1
ENV DB_HOST=127.0.0.1
ENV DB_USER=root
ENV DB_PASSWORD=render_demo
ENV DB_NAME=sistema

EXPOSE 80

CMD ["/usr/local/bin/start.sh"]
