FROM php:8.5-cli

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git make unzip \
    && rm -rf /var/lib/apt/lists/* \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && echo 'xdebug.mode=off' > "$PHP_INI_DIR/conf.d/zz-xdebug-settings.ini"

WORKDIR /app
CMD ["bash"]
