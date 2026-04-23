FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    git \
    curl \
    libicu-dev \
    libxml2-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-install \
    intl \
    pdo \
    pdo_mysql \
    xml \
    zip \
    opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN useradd -ms /bin/bash appuser

WORKDIR /var/www/backend

COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

RUN chown -R appuser:appuser /var/www

USER appuser

EXPOSE 9000

CMD ["php-fpm"]
