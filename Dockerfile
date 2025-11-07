# ===============================
# Stage Builder
# ===============================
FROM php:8.2-fpm-bullseye AS builder

WORKDIR /var/www/html

# 🧰 Install library dan build dependencies (pakai apt-get, bukan apk)
RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libpng-dev libonig-dev libxml2-dev libpq-dev \
    zip curl autoconf g++ make

# 🧩 Install PHP extensions
RUN docker-php-ext-install pdo pdo_pgsql pgsql zip mbstring bcmath gd

# 🧠 Install gRPC & Protobuf
RUN pecl install grpc protobuf \
 && docker-php-ext-enable grpc protobuf

# 🧹 Hapus build tools agar image lebih kecil
RUN apt-get remove -y autoconf g++ make && apt-get autoremove -y && apt-get clean

# 🧰 Copy composer dari official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files dulu (untuk cache)
COPY composer.json composer.lock ./

# ✅ Install dependency dulu (tanpa artisan script)
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# ✅ Baru copy semua source
COPY . .

# ✅ Optimisasi Laravel
RUN composer dump-autoload --optimize \
 && php artisan config:clear \
 && php artisan route:clear \
 && php artisan view:clear \
 && php artisan optimize


# ===============================
# Stage Final
# ===============================
FROM php:8.2-fpm-bullseye

WORKDIR /var/www/html

# 🧩 Install runtime libraries (lebih ringan)
RUN apt-get update && apt-get install -y \
    libzip4 libpng16-16 libonig5 libxml2 libpq5 curl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=builder /usr/local/lib/php/extensions /usr/local/lib/php/extensions
COPY --from=builder /usr/local/etc/php/conf.d /usr/local/etc/php/conf.d
COPY --from=builder /var/www/html /var/www/html

CMD ["php-fpm"]
