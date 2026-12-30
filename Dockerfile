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

# Allow .htaccess overrides, set ServerName/DirectoryIndex, and hide Apache version signature
RUN printf 'ServerName localhost\nDirectoryIndex index.php index.html\n<Directory /var/www/html>\n\tOptions -Indexes +FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/omms.conf \
    && a2enconf omms

# Sensible PHP upload & error logging settings for production
RUN printf 'upload_max_filesize=20M\npost_max_size=24M\nmemory_limit=256M\nexpose_php=Off\ndisplay_errors=Off\nlog_errors=On\nerror_log=/dev/stderr\n' > /usr/local/etc/php/conf.d/omms.ini

WORKDIR /var/www/html

# Copy application root and subdirectories explicitly
COPY .htaccess 404.html categories.php config.php health.php home.php index.php initialize.php view_magazine.php /var/www/html/
COPY admin/ /var/www/html/admin/
COPY classes/ /var/www/html/classes/
COPY dist/ /var/www/html/dist/
COPY inc/ /var/www/html/inc/
COPY includes/ /var/www/html/includes/
COPY plugins/ /var/www/html/plugins/
COPY uploads/ /var/www/html/uploads/

# Verify all critical files are present, syntax-check PHP 8.2, and validate Apache config
RUN test -f /var/www/html/includes/env.php \
    && test -f /var/www/html/includes/D1Client.php \
    && test -f /var/www/html/includes/security.php \
    && test -f /var/www/html/classes/DBConnection.php \
    && test -f /var/www/html/dist/css/custom.css \
    && test -f /var/www/html/uploads/logo-1637977267.png \
    && test -f /var/www/html/admin/index.php \
    && php -l /var/www/html/health.php \
    && php -l /var/www/html/index.php \
    && php -l /var/www/html/initialize.php \
    && php -l /var/www/html/config.php \
    && php -l /var/www/html/includes/env.php \
    && php -l /var/www/html/includes/D1Client.php \
    && php -l /var/www/html/includes/security.php \
    && apache2ctl configtest

# Normalize permissions and ensure upload subdirectories are writable by Apache
RUN chmod -R a+rX /var/www/html \
    && mkdir -p /var/www/html/uploads/banners /var/www/html/uploads/pdf \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 8080

# Bind Apache dynamically to Render's $PORT at container start (no entrypoint script needed)
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
