# Stage 1: Build & Dependencies
FROM php:8.4-cli-alpine AS builder

# Install composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy composer files
COPY composer.json composer.lock ./

# Install production dependencies
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist

# Copy the rest of the source code
COPY . .

# Generate optimized autoloader
RUN composer dump-autoload --optimize --no-dev

# Stage 2: Production Final Image
FROM php:8.4-fpm-alpine

WORKDIR /var/www/html

# Install PostgreSQL extensions
# apk adds the postgres library, docker-php-ext-install compiles the PHP extension
RUN apk add --no-cache postgresql-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && rm -rf /var/cache/apk/*

# Copy source code and vendor files from the builder stage
COPY --from=builder /app /var/www/html

# Set proper permissions for the web server user (www-data)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Optional: Ensure logging is enabled in php-fpm if needed
# RUN sed -i 's/;catch_workers_output = yes/catch_workers_output = yes/' /usr/local/etc/php-fpm.d/www.conf

EXPOSE 9000

CMD ["php-fpm"]
