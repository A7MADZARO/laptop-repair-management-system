FROM node:22-alpine AS ui
WORKDIR /ui
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit
COPY frontend/ ./
RUN npm run build \
 && cp node_modules/swagger-ui-dist/swagger-ui-bundle.js node_modules/swagger-ui-dist/swagger-ui.css dist/

FROM php:8.3-apache-bookworm AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j2 gd pdo_mysql opcache \
 && apt-mark manual libpng16-16 libjpeg62-turbo libfreetype6 \
 && apt-get purge -y --auto-remove libpng-dev libjpeg-dev libfreetype6-dev \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

FROM runtime AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
RUN apt-get update && apt-get install -y unzip git
COPY backend/ ./
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
 && test -s composer.lock && composer validate --no-check-publish \
 && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
 && composer check-platform-reqs --no-dev

FROM runtime
WORKDIR /app
COPY --from=dependencies /app /app
COPY --from=ui /ui/dist /app/public/
COPY deploy/site.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/start.sh /app/start.sh
RUN mkdir -p /var/run/apache2 /var/lock/apache2 && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 && chown -R www-data:www-data storage bootstrap/cache \
 && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr CACHE_STORE=file SESSION_DRIVER=file
USER www-data
EXPOSE 8080
CMD ["sh", "/app/start.sh"]
