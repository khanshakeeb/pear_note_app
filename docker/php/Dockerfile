# PHP 8.2 with the Apache web server built in.
FROM php:8.2.37-apache

# System packages: git + unzip for Composer, libicu + libzip for PHP extensions.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions CakePHP needs: intl (dates, translations),
# pdo_mysql (talk to MariaDB), zip (Composer downloads).
RUN docker-php-ext-install intl pdo_mysql zip

# Xdebug, for step debugging in VS Code (settings are in php.ini).
RUN pecl install xdebug-3.5.3 && docker-php-ext-enable xdebug

# Composer, copied from its official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Serve the app from CakePHP's webroot/ folder, so config/ and src/
# can never be reached from the browser.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/webroot
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf

# Pretty URLs: CakePHP's .htaccess files need mod_rewrite.
RUN a2enmod rewrite

# Run Apache as your own user ID, so files it creates (tmp/, logs/)
# belong to you on Linux. -o allows IDs that already exist (e.g. Mac's 20).
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} www-data
# www-data's home (/var/www) must be writable for Composer's cache.
RUN chown www-data:www-data /var/www

# Development PHP settings (show errors, pick up code changes instantly).
COPY php.ini /usr/local/etc/php/conf.d/zz-dev.ini

WORKDIR /var/www/html
