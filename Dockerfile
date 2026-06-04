FROM php:8.2-apache

# Instalar dependencias del sistema
RUN apt-get update && apt-get install -y \
    libpq-dev \
    git \
    curl \
    && docker-php-ext-install pdo_pgsql pgsql \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configurar Apache para usar public/ como directorio raíz
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && a2enmod rewrite

# Copiar archivos del proyecto
COPY . /var/www/html/

# Instalar dependencias de PHP
RUN cd /var/www/html && composer install --no-interaction --optimize-autoloader --no-dev

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

# Exponer puerto 80 (Apache)
EXPOSE 80

# Iniciar Apache
CMD ["apache2-foreground"]