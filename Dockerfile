FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js tsconfig.json ./
COPY resources ./resources
RUN npm run build

FROM php:8.4-apache-trixie
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl libzip-dev libzstd1 unzip \
    && docker-php-ext-install -j"$(nproc)" opcache zip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite

# The published PHP 8.4 NTS build is for Linux x86_64.
RUN set -eux; \
    test "$(dpkg --print-architecture)" = amd64; \
    release=turso-php-extension-v1.7.1; \
    asset="libsql_php-${release}-php-8.4-nts-x86_64-unknown-linux-gnu.tar.gz"; \
    curl --fail --silent --show-error --location --retry 3 \
        "https://github.com/tursodatabase/turso-client-php/releases/download/${release}/${asset}" \
        --output /tmp/libsql.tar.gz; \
    echo 'cb7ca6b2d14cc7839f3efb12f0bb048535ea5948e366a12b36590d3b134c8330  /tmp/libsql.tar.gz' | sha256sum --check -; \
    tar -xzf /tmp/libsql.tar.gz --strip-components=1 -C /tmp --wildcards '*/liblibsql_php.so'; \
    install -m 644 /tmp/liblibsql_php.so "$(php-config --extension-dir)/libsql_php.so"; \
    docker-php-ext-enable libsql_php; \
    php --ri libsql_php; \
    rm /tmp/libsql.tar.gz /tmp/liblibsql_php.so

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-progress --no-scripts --no-autoloader

COPY . .
COPY --from=frontend /app/public/build ./public/build
COPY deploy/render/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/render/start.sh /usr/local/bin/start-terna
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && sed -i 's/\r$//' /usr/local/bin/start-terna \
    && chmod +x /usr/local/bin/start-terna

EXPOSE 10000
CMD ["/usr/local/bin/start-terna"]
