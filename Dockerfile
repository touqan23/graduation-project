FROM php:8.4-fpm

# تثبيت متطلبات النظام وإضافات PHP مع إضافة Redis
RUN apt-get update && apt-get install -y \
    libpq-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql \
    && docker-php-ext-install pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis

WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]
