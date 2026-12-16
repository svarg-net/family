FROM php:8.5-cli-alpine AS base

# 1) Системные пакеты
#    linux-headers — ОБЯЗАТЕЛЕН для компиляции sockets в PHP 8.5 (нужен linux/sock_diag.h)
RUN apk add --no-cache \
        curl \
        git \
        unzip \
        libpq \
        libpq-dev \
        linux-headers \
        $PHPIZE_DEPS \
    && docker-php-ext-install \
        pcntl \
        posix \
        sockets \
        pdo_pgsql \
        bcmath \
    && apk del \
        libpq-dev \
        linux-headers \
        $PHPIZE_DEPS

RUN { \
      echo 'opcache.enable=1'; \
      echo 'opcache.enable_cli=1'; \
      echo 'opcache.memory_consumption=256'; \
      echo 'opcache.max_accelerated_files=20000'; \
      echo 'opcache.validate_timestamps=0'; \
      echo 'opcache.interned_strings_buffer=16'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction

RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && apk del $PHPIZE_DEPS

COPY . .

RUN composer dump-autoload --optimize --no-dev

RUN php -d memory_limit=512M ./vendor/bin/rr get-binary && chmod +x ./rr

RUN mkdir -p storage/framework/{cache,sessions,views} bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000

CMD ["php", "artisan", "octane:start", "--server=roadrunner", "--host=0.0.0.0", "--port=8000"]
