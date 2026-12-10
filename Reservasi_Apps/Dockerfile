# ---------- Stage 1: build frontend (Vite/Tailwind) ----------
FROM node:20 AS frontend

WORKDIR /app

# Install deps dulu agar layer ini ter-cache selama package*.json tidak berubah
COPY package.json package-lock.json ./
RUN npm ci

# File yang dibutuhkan vite build
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build
# Hasil: /app/public/build (+ manifest.json)


# ---------- Stage 2: PHP + Nginx (production) ----------
FROM serversideup/php:8.3-fpm-nginx

# pdo_pgsql sebenarnya sudah bawaan image serversideup,
# tapi kita install ulang secara eksplisit agar deploy tidak
# tiba-tiba rusak kalau base image berubah.
USER root
RUN install-php-extensions pdo_pgsql pgsql \
    && php -m | grep -E 'pdo_pgsql'

USER www-data
WORKDIR /var/www/html

# Composer: copy manifest dulu agar layer install ter-cache
COPY --chown=www-data:www-data composer.json composer.lock ./

# --no-scripts dulu: artisan belum bisa jalan sebelum source lengkap tersalin
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --no-interaction \
    --no-progress

# Source code aplikasi (.env, vendor, node_modules, public/build, dll.
# dikecualikan via .dockerignore)
COPY --chown=www-data:www-data . .

# Hasil build Vite dari stage 1 (.dockerignore mengabaikan public/build
# dari context, jadi satu-satunya sumber folder ini adalah stage frontend)
COPY --chown=www-data:www-data --from=frontend /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan package:discover --ansi \
    # symlink public/storage -> storage/app/public (AUTORUN di compose
    # akan menjalankannya lagi saat container start, ini cuma bekal image)
    && php artisan storage:link || true

# Laravel butuh tulis ke dua folder ini ( dijalankan sebagai www-data )
USER root
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache
USER www-data

# serversideup fpm-nginx listen di 8080 (cocok dgn mapping 8080:8080 di compose)
EXPOSE 8080
