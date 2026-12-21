FROM php:8.3-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libpq-dev libonig-dev libxml2-dev curl gnupg2 unixodbc-dev && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install -j$(nproc) dom simplexml pdo_mysql mysqli pdo_pgsql pgsql intl zip gd bcmath pcntl && \
    curl -fsSL https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg && \
    echo "deb [arch=amd64,arm64 signed-by=/usr/share/keyrings/microsoft-prod.gpg] https://packages.microsoft.com/debian/12/prod bookworm main" > /etc/apt/sources.list.d/mssql-release.list && \
    apt-get update && ACCEPT_EULA=Y apt-get install -y msodbcsql18 && pecl install sqlsrv pdo_sqlsrv redis && docker-php-ext-enable sqlsrv pdo_sqlsrv redis && \
    apt-get clean && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends poppler-utils && apt-get clean && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY docker/php/erp.ini /usr/local/etc/php/conf.d/erp.ini
COPY . .
RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 9000
CMD ["php-fpm"]
