# Etapa 1: Compilar los assets de Vite (CSS/JS)
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# Etapa 2: Tu imagen PHP actual
FROM php:8.3-cli

# Instalar dependencias del sistema y extensiones de PHP para PostgreSQL (Supabase) y MediaLibrary
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pgsql zip gd bcmath exif \
    && rm -rf /var/lib/apt/lists/*

# Aumentar límites de subida de archivos (fotos y PDFs hasta 20 MB)
RUN printf "upload_max_filesize=20M\npost_max_size=25M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

# Copiar los assets ya compilados (incluye public/build/manifest.json)
COPY --from=frontend /app/public/build ./public/build

# Instalar dependencias de PHP sin paquetes de desarrollo
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Permisos para storage y caché de Laravel
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 10000

# Al arrancar en Render: enlaza storage, ejecuta migraciones, cachea rutas/vistas y levanta el servidor
CMD php artisan storage:link --force || true && \
    php artisan migrate --force && \
    php artisan config:cache && \
    php artisan route:cache && \
    php artisan view:cache && \
    php artisan serve --host=0.0.0.0 --port=${PORT:-10000}