FROM php:8.2-apache

# Enable Apache modules and verify bundled curl extension
RUN a2enmod rewrite headers \
    && php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'Missing curl extension\n'); exit(1); }"

# Install GD for server-side cover/logo/avatar image resizing
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd \
    && rm -rf /var/lib/apt/lists/*

# Allow .htaccess overrides and hide Apache version signature
RUN printf '<Directory /var/www/html>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/omms.conf \
    && a2enconf omms

# Sensible PHP upload & error settings for production
RUN printf 'upload_max_filesize=20M\npost_max_size=24M\nmemory_limit=256M\nexpose_php=Off\ndisplay_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/omms.ini

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure upload subdirectories exist and are writable by Apache
RUN mkdir -p /var/www/html/uploads/banners /var/www/html/uploads/pdf \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 8080

# Bind Apache dynamically to Render's $PORT at container start (no entrypoint script needed)
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
