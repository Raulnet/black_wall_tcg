FROM php:8.4-fpm

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libicu-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        intl \
        gd \
        zip \
        opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./

RUN composer install --no-scripts --no-autoloader --prefer-dist

COPY . .

# Add custom php config
RUN mkdir -p /usr/local/etc/php/conf.d
RUN echo "memory_limit = 512M" > /usr/local/etc/php/conf.d/memory-limit.ini

RUN composer dump-autoload --optimize \
    && composer run-script post-install-cmd --no-interaction 2>/dev/null || true

RUN mkdir -p var/cache var/log var/share \
    && chown -R www-data:www-data var

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
