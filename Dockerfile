# PHP 8.3.36 parchea CVE-2026-109618 / CVE-2026-109619 (PHP2Shell)
# Usamos -bookworm (Debian 12) por estabilidad de nombres de paquetes
FROM php:8.3.36-cli-bookworm

ENV TZ=America/Argentina/San_Juan
ENV LANG=C.UTF-8
ENV LC_ALL=C.UTF-8

WORKDIR /app

# DEBE ser un solo bloque apt-get install con TODOS los paquetes
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
    git unzip zip \
    libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev \
    libcurl4-openssl-dev libsqlite3-dev sqlite3 \
    pkg-config tzdata \
    && docker-php-ext-install \
    pdo pdo_mysql pdo_sqlite mbstring xml bcmath curl zip gd intl \
    && rm -rf /var/lib/apt/lists/* \
    && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime \
    && echo $TZ > /etc/timezone

# Configuración PHP
RUN echo "upload_max_filesize = 10M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 64M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "date.timezone = America/Argentina/San_Juan" >> /usr/local/etc/php/conf.d/uploads.ini

# Composer
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin --filename=composer

# Dependencias primero (mejor cache)
COPY composer.json composer.lock* ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# Código de la app
COPY . .

# Permisos Laravel
RUN mkdir -p database storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache database

#RUN chmod +x deploy.sh

EXPOSE 8080

#CMD ["./deploy.sh"]