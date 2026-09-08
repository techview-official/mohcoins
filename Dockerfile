FROM php:8.3-fpm-alpine

# System packages
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    zip \
    unzip \
    libpng-dev \
    libxml2-dev \
    oniguruma-dev \
    icu-dev \
    $PHPIZE_DEPS

# PHP extensions required by Laravel
RUN docker-php-ext-install \
    pdo_mysql \
    bcmath \
    gd \
    mbstring \
    xml \
    intl

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Laravel application
WORKDIR /var/www/html

COPY . /var/www/html

# Install Composer dependencies
# Scripts are disabled because Laravel package:discover
# is currently failing during the Docker build.
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist \
    --no-scripts

# Required Laravel directories
RUN mkdir -p \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/log/supervisor \
    /run/nginx

# Laravel permissions
RUN chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Nginx configuration
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf

# Supervisor configuration
COPY docker/supervisord.conf /etc/supervisord.conf

EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]