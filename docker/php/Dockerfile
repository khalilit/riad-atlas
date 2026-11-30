FROM php:8.4-fpm-alpine

# Runtime tools and libraries kept in the final image
RUN apk add --no-cache \
        git rsync patch unzip shadow mariadb-client \
        freetype libjpeg-turbo libpng libwebp icu-libs libzip

# PHP extensions, compiled with a temporary build toolchain.
# Already built into the base image: mbstring, xml/dom, curl, pdo_sqlite, sodium, tokenizer...
RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS freetype-dev libjpeg-turbo-dev libpng-dev libwebp-dev icu-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd intl zip opcache pdo_mysql mysqli exif bcmath \
    && apk del --no-network .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Local mail: sendmail replacement that delivers to the Mailpit container.
# Keep the tag in sync with the mailpit service of docker-compose.yml; see php.ini (sendmail_path).
COPY --from=axllent/mailpit:v1.21 /mailpit /usr/local/bin/mailpit

# Align www-data with the host user so bind-mounted files stay editable on Linux
ARG HOST_UID=1000
ARG HOST_GID=1000
RUN groupmod -o -g "${HOST_GID}" www-data \
    && usermod -o -u "${HOST_UID}" -g "${HOST_GID}" www-data \
    && mkdir -p /var/www/.composer /var/www/html \
    && chown -R www-data:www-data /var/www

WORKDIR /var/www/html
