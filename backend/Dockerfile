FROM php:8.3-cli
RUN apt-get update && apt-get install -y git unzip libonig-dev libpng-dev libjpeg-dev libfreetype6-dev && docker-php-ext-configure gd --with-freetype --with-jpeg && docker-php-ext-install pdo_mysql mbstring gd && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
 && test -s composer.lock && composer validate --no-check-publish \
 && composer install --no-interaction --prefer-dist
EXPOSE 8000
CMD ["php","artisan","serve","--host=0.0.0.0"]
