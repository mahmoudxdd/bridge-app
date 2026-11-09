FROM php:8.2-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libsodium-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql sodium zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts

RUN touch .env

COPY --chown=www-data:www-data . .
COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/bridge-entrypoint

RUN mkdir -p var/cache var/log var/uploads config/jwt \
    && chown -R www-data:www-data var config/jwt

USER www-data

EXPOSE 8000

ENTRYPOINT ["bridge-entrypoint"]
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/router.php"]
