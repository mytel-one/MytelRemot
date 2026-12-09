# Development image: runs the console's PHP test suite in containers.
# Not a production image.
FROM php:8.5-cli-alpine

RUN apk add --no-cache icu-dev icu-libs oniguruma-dev libzip-dev sqlite-dev zip unzip git rsync bash mariadb-client \
 && docker-php-ext-install pdo_mysql pdo_sqlite bcmath intl ftp pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
