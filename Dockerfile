FROM php:8.2-apache

# Install SSL libraries & the MongoDB PHP extension
RUN apt-get update && apt-get install -y libssl-dev pkg-config git unzip \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb

# Install Composer and PHP dependencies
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --optimize-autoloader

# Configure Apache to listen on Render's dynamic PORT
RUN sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf