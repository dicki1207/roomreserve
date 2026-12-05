FROM php:8.3-fpm-alpine

LABEL maintainer="RoomReserve Team"
LABEL description="Aplikasi Sistem Peminjaman Ruangan GKT & Laboratorium TI (Laravel 13 + PHP 8.3-FPM)"

ENV TZ=Asia/Jakarta

# 1. Install library sistem & ekstensi PHP yang dibutuhkan Laravel + MySQL
RUN apk add --no-cache \
        tzdata \
        libpng \
        libjpeg-turbo \
        freetype \
        libzip \
        icu-libs \
        oniguruma \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        icu-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        zip \
        gd \
        intl \
        opcache \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/*

# 2. Salin binary Composer resmi & konfigurasi optimasi PHP/OPcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/custom.ini /usr/local/etc/php/conf.d/99-roomreserve.ini

WORKDIR /var/www/html

# 3. Install dependency Composer lebih dulu untuk memanfaatkan Docker Layer Caching
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

# 4. Salin seluruh kode sumber aplikasi & optimalkan autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        public/uploads/avatars \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads

# 5. Siapkan script entrypoint otomatis (konversi CRLF Windows -> LF Linux)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
