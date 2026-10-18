FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libpng-dev libicu-dev libonig-dev \
    libxml2-dev libpq-dev libsqlite3-dev \
 && docker-php-ext-install pdo_mysql pdo_pgsql pdo_sqlite zip gd intl mbstring bcmath pcntl \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
