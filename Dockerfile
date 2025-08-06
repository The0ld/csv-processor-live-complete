# Using a base image with PHP 8.4 and FPM
FROM php:8.4-fpm

# Set working directory
WORKDIR /var/www/html/

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    zip \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions to Laravel
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Copy custom PHP configuration
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

# Install composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# PHP-FPM user to be same than host
ARG UID=1000
RUN usermod -u ${UID} www-data && groupmod -g ${UID} www-data

# Default command to start PHP-FPM
CMD ["php-fpm"]
