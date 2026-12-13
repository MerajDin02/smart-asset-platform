FROM php:8.3-apache AS php-base
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev unzip \
    && docker-php-ext-install pdo_pgsql mbstring \
    && rm -rf /var/lib/apt/lists/*
FROM php-base AS composer-tool
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /build
FROM composer-tool AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
FROM php-base AS runtime
RUN useradd -m -u 1000 appuser \
    && sed -i 's/Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/VirtualHost \*:80>/VirtualHost *:8080>/; s|DocumentRoot /var/www/html$|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && mkdir -p /var/www/html/public /var/www/html/storage/uploads /var/run/apache2 /var/lock/apache2 \
    && chown -R appuser:appuser /var/www/html /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && printf 'upload_max_filesize=10M\npost_max_size=12M\nmax_execution_time=540\nmemory_limit=256M\ndisplay_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/app.ini
ENV APACHE_RUN_USER=appuser APACHE_RUN_GROUP=appuser
WORKDIR /var/www/html
COPY --chown=appuser:appuser --from=vendor /build/vendor ./vendor
COPY --chown=appuser:appuser shared ./shared
COPY --chown=appuser:appuser ai-worker/public ./public
COPY --chown=appuser:appuser ai-worker/AssetProcessor.php ai-worker/local_poller.php ./
USER appuser
EXPOSE 8080
CMD ["apache2-foreground"]
