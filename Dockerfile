# ---------------------------------------------------------------------------
# Image web Dashboard COVID-19: PHP 8.3 + Apache + ekstensi mysqli
# Kode aplikasi disalin ke /var/www/html; database berjalan di service "db".
# ---------------------------------------------------------------------------
FROM php:8.3-apache

# Ekstensi mysqli, php.ini produksi, dan ServerName agar Apache tidak memberi peringatan
RUN docker-php-ext-install mysqli \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-dashboard.ini"

# File yang tidak perlu disajikan web (notebook, dokumen, SQL) dikecualikan lewat .dockerignore
COPY . /var/www/html/

EXPOSE 80
