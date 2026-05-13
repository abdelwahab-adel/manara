FROM php:8.2-apache

# Install extensions
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libzip-dev zip unzip ffmpeg python3 python3-pip \
    && docker-php-ext-install pdo pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# Install Vosk Python bridge
RUN pip3 install vosk --break-system-packages 2>/dev/null || pip3 install vosk

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader

# Apache config
RUN a2enmod rewrite
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN mkdir -p uploads/audio models && chmod -R 775 uploads

EXPOSE 80
