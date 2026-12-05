FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY resources resources
COPY public public
COPY vite.config.js ./
RUN npm run build

FROM php:8.3-apache-bookworm
ENV APP_ENV=production APP_DEBUG=false SESSION_SECURE_COOKIE=true
WORKDIR /var/www/anniversary
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql bcmath \
    && a2dismod mpm_event mpm_worker \
    && a2enmod mpm_prefork rewrite headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
COPY --from=assets /build/public/build public/build
COPY docker/anniversary.conf /etc/apache2/sites-available/000-default.conf
COPY docker/uploads.ini /usr/local/etc/php/conf.d/anniversary-uploads.ini
RUN PORT=8080 apache2ctl configtest
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader     && chown -R www-data:www-data storage bootstrap/cache     && chmod 755 docker/start.sh
EXPOSE 8080
CMD ["/var/www/anniversary/docker/start.sh"]
