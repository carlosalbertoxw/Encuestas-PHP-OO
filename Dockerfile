FROM composer:2 AS composer

# Etapa 1: PHP 8.6 + Apache con las extensiones de la aplicación.
FROM php:8.6-apache AS base

# Parches de seguridad del sistema base, extensiones (las imágenes de PHP 8.6 ya no incluyen
# mbstring; pcntl permite que el despachador de correos se detenga sin cortar un envío) y
# módulos de Apache (rewrite para el front controller, headers para las cabeceras de
# seguridad, deflate para compresión gzip).
RUN apt-get update && apt-get upgrade -y --no-install-recommends \
    && apt-get install -y --no-install-recommends libonig5 libonig-dev \
    && docker-php-ext-install mbstring pcntl pdo_mysql \
    && apt-get purge -y --auto-remove libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers deflate

# Etapa 2: autoloader optimizado de Composer, sin dependencias de desarrollo (la aplicación no
# tiene dependencias de runtime; Composer solo genera el mapa de clases). Parte de la imagen que
# se despliega, así que el build falla si su versión de PHP o sus extensiones no cumplen composer.json.
FROM base AS vendor
WORKDIR /app
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
COPY src ./src
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-progress --prefer-dist --classmap-authoritative

# Etapa 3: imagen de la aplicación, usuario no root, puerto 8080.
FROM base

# Apache escucha en 8080 para poder ejecutarse sin root, con el DocumentRoot
# apuntando a public/ (el resto del código queda fuera del árbol servible).
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && mkdir -p /var/run/apache2 /var/lock/apache2 \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 /var/log/apache2

# Configuración de PHP para producción (los errores van al log, no a la respuesta).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /var/www/html/var \
    && chown -R www-data:www-data /var/www/html/var

USER www-data
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
    CMD ["curl", "-fsS", "-o", "/dev/null", "http://localhost:8080/health/live"]
ENTRYPOINT ["entrypoint.sh"]
