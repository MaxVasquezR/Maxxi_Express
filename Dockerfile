FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install mysqli curl mbstring \
    && a2enmod rewrite \
    && printf 'date.timezone=America/Lima\n' > /usr/local/etc/php/conf.d/timezone.ini \
    && printf 'session.cookie_httponly=1\nsession.use_strict_mode=1\n' > /usr/local/etc/php/conf.d/session.ini \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html/
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh \
    && chown -R www-data:www-data /var/www/html \
    && printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
        > /etc/apache2/conf-available/mx-override.conf \
    && a2enconf mx-override

ENV START_EMBEDDED_DB=1
ENV APP_ENV=production
ENV MX_SEED_DEMO_DATA=0
ENV DB_HOST=127.0.0.1
ENV DB_USER=maxxi
ENV DB_PASSWORD=maxxi_prod
ENV DB_NAME=sistema
ENV PORT=80

EXPOSE 80

CMD ["/usr/local/bin/start.sh"]
