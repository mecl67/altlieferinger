FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd intl pdo_mysql exif zip \
    && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nOptions FollowSymLinks\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-enabled/app.conf \
    && printf 'upload_max_filesize=25M\npost_max_size=200M\nmax_file_uploads=50\nmemory_limit=512M\n' > /usr/local/etc/php/conf.d/app.ini
ENV COMPOSER_HOME=/tmp/composer
