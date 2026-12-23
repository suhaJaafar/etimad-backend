# Single image: Nginx + PHP-FPM + queue worker + cron, all managed by supervisord.
FROM php:8.4-fpm

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nginx supervisor cron curl git unzip libicu-dev libpq-dev libzip-dev \
        # the document check turns PDF pages and HEIC photos into images (App\Services\DocumentAnalysis\DocumentImages)
        ghostscript libheif1 \
    && docker-php-ext-install bcmath intl opcache pcntl pdo_pgsql zip \
    && install-php-extensions imagick \
    # some ImageMagick builds block PDF; reading the uploaded PDFs is all it does with them
    && { for policy in /etc/ImageMagick-*/policy.xml; do [ ! -f "$policy" ] || sed -i 's/rights="none" pattern="PDF"/rights="read" pattern="PDF"/' "$policy"; done; } \
    && rm -rf /var/lib/apt/lists/* /tmp/pear \
    # nginx logs go to `docker compose logs`
    && rm -f /etc/nginx/sites-enabled/default \
    && ln -sf /dev/stdout /var/log/nginx/access.log \
    && ln -sf /dev/stderr /var/log/nginx/error.log

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/www.conf          /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/php/opcache.ini       "$PHP_INI_DIR/conf.d/zz-opcache.ini"
COPY docker/php/uploads.ini       "$PHP_INI_DIR/conf.d/zz-uploads.ini"
COPY docker/nginx/default.conf    /etc/nginx/conf.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/cron/laravel          /etc/cron.d/laravel
RUN chmod 0644 /etc/cron.d/laravel

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["supervisord"]
