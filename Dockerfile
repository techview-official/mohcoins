FROM php:8.3-cli

WORKDIR /var/www/html

# نصب افزونه‌های مورد نیاز سیستم‌عامل و PHP برای لاراول ۱۳ و لایووایر
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
    pdo_mysql \
    mbstring \
    intl \
    zip \
    bcmath \
    gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY . .

# حل مشکل اصلی: فعال‌سازی و اجازه دادن به پلاگین‌ها به صورت خودکار در داکر
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer config --no-plugins allow-plugins.true true

# حالا با خیال راحت و با حفظ تمام پلاگین‌ها و اسکریپت‌ها نصب را انجام می‌دهیم
RUN composer install --no-dev --optimize-autoloader --no-interaction

RUN mkdir -p storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 10000

CMD php artisan migrate --force && php artisan config:cache && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}

