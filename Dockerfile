FROM node:20-alpine AS frontend

WORKDIR /app
COPY package*.json ./

RUN npm install
COPY package-lock.json package.json ./
RUN --mount=type=cache,target=/root/.npm \
    npm ci

COPY . . 
RUN npm run build

FROM composer:latest AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN --mount=type=cache,target=/tmp/cache \
    composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-req=ext-gd

# COPY . .

COPY app ./app
COPY database ./database
COPY routes ./routes

RUN composer dump-autoload --optimize --no-scripts

FROM php:8.5-fpm-alpine


RUN --mount=type=cache,target=/var/cache/apk \ 
    apk add \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    icu-dev \
    && docker-php-ext-install \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    intl

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 9000
