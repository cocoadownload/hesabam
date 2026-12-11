FROM php:8.5-apache-bookworm

# System dependencies for PostgreSQL (libpq-dev) and intl (libicu-dev)
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libicu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql intl \
    && a2enmod rewrite headers expires \
    && rm -rf /var/lib/apt/lists/*

# Configure Apache DocumentRoot to /var/www/html/public (matching cPanel / public/ layout)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Recommended PHP settings for production/dev parity
RUN { \
    echo "upload_max_filesize=16M"; \
    echo "post_max_size=16M"; \
    echo "memory_limit=256M"; \
    echo "date.timezone=Asia/Tehran"; \
    } > /usr/local/etc/php/conf.d/hesabam.ini

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/storage/ratelimit \
    && chown -R www-data:www-data /var/www/html/storage \
    && cp /var/www/html/docker/entrypoint.sh /usr/local/bin/hesabam-entrypoint.sh \
    && chmod +x /usr/local/bin/hesabam-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/hesabam-entrypoint.sh"]
CMD ["apache2-foreground"]
