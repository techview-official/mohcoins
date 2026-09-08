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

# PHP extensions
RUN docker-php-ext-install \
    pdo_mysql \
    bcmath \
    gd \
    mbstring \
    xml \
    intl

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Application
WORKDIR /var/www/html

COPY . /var/www/html

# Install Composer dependencies
# --no-scripts is temporary so we can see the real Laravel error separately
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist \
    --no-scripts

# Run Laravel package discovery separately
RUN php artisan package:discover --ansi

# Create required Laravel directories
RUN mkdir -p \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/log/supervisor \
    /run/nginx

# Permissions
RUN chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Nginx
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf

# Supervisor
COPY docker/supervisord.conf /etc/supervisord.conf

EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]