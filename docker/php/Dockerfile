FROM php:8.4-fpm-alpine

WORKDIR /var/www/html

RUN apk add --no-cache \
    bash \
    curl \
    git \
    libpng-dev \
    libxml2-dev \
    libzip-dev \
    nodejs \
    npm \
    oniguruma-dev \
    unzip \
    zip

RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/php/zz-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-fpm-pool.conf
COPY docker/php/entrypoint.sh /usr/local/bin/kknm-entrypoint.sh
RUN chmod +x /usr/local/bin/kknm-entrypoint.sh

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/kknm-entrypoint.sh"]
CMD ["php-fpm"]
