FROM php:8.3-fpm-alpine

RUN apk add --no-cache icu-dev libzip-dev libpng-dev libwebp-dev libjpeg-turbo-dev \
    && docker-php-ext-configure gd --with-webp --with-jpeg \
    && docker-php-ext-install pdo_mysql intl zip opcache gd \
    && apk del icu-dev libzip-dev libpng-dev libwebp-dev libjpeg-turbo-dev \
    && apk add --no-cache icu-libs libzip libpng libwebp libjpeg-turbo git unzip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
