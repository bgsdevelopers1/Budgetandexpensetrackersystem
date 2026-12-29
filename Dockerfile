FROM php:8.2-apache

# Enable Apache modules required by .htaccess
RUN a2enmod rewrite headers

# Install curl extension (usually built-in, ensure libcurl is present) and clean up
RUN apt-get update && apt-get install -y --no-install-recommends \
    libcurl4-openssl-dev \
    && docker-php-ext-install -j$(nproc) curl \
    && rm -rf /var/lib/apt/lists/*

# Allow .htaccess overrides, set ServerName, and fix Location redirects behind Render's TLS proxy
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && printf '<IfModule mod_headers.c>\n    Header always edit Location "^http://([^:/]+)(:[0-9]+)?/(.*)$" "https://$1/$3"\n</IfModule>\n' > /etc/apache2/conf-available/render-proxy.conf \
    && a2enconf render-proxy

WORKDIR /var/www/html

# Copy application files
COPY expense_budget/ /var/www/html/

# Ensure uploads directory exists and is writable by Apache
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

# Entrypoint script to bind Apache to Render's dynamic $PORT
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
