FROM php:8.3.36-cli

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev \
 && docker-php-ext-install pdo_mysql bcmath zip \
 && rm -rf /var/lib/apt/lists/*

# Zona waktu PHP CLI (TZ saja tidak memengaruhi PHP)
RUN echo "date.timezone=Asia/Jakarta" > /usr/local/etc/php/conf.d/timezone.ini

COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer

ENV TZ=Asia/Jakarta
WORKDIR /var/www/html
EXPOSE 8000
