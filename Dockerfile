# syntax=docker/dockerfile:1

############################
# Stage 1: PHP-FPM + Laravel
############################
FROM php:8.5-fpm-bookworm AS app

WORKDIR /var/www

# Chỉ cài thêm những extension thật sự chưa có sẵn trong image php chính thức.
# (mbstring, dom, xml, tokenizer, fileinfo, pdo_sqlite... đã có sẵn -> KHÔNG cài lại)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Cài thư viện trước (tận dụng cache của Docker: chỉ cài lại khi composer.json/lock đổi).
# Giữ cả gói dev vì seeder dùng Faker (fakerphp/faker nằm trong require-dev).
COPY composer.json composer.lock ./
RUN composer install \
        --no-interaction --prefer-dist --no-progress \
        --no-scripts --no-autoloader

# Chép mã nguồn (.dockerignore đã loại .env, vendor, bootstrap/cache/*.php cũ...)
COPY . .

RUN mkdir -p \
        storage/app/purifier \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /var/www/data \
    && composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache /var/www/data \
    && chmod -R ug+rwx storage bootstrap/cache

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]


############################
# Stage 2: Nginx
############################
FROM nginx:1.31-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/public /var/www/public

EXPOSE 80
