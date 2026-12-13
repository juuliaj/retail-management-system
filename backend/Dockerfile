FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-progress
COPY . .

EXPOSE 8000
CMD ["sh", "-c", "php bin/console doctrine:migrations:migrate --no-interaction && php -d memory_limit=512M -S 0.0.0.0:8000 -t public public/index.php"]
