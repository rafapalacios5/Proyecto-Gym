FROM php:8.1-fpm-alpine

RUN apk add --no-cache libpq-dev oniguruma-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring

WORKDIR /var/www/gym
