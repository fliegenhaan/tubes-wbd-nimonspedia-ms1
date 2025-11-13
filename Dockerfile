FROM php:8.3-apache


# Install PostgreSQL extension
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Enable Apache mod_rewrite (for modern routing frameworks)
RUN a2enmod rewrite

# Set timezone
RUN echo "date.timezone=Asia/Jakarta" > /usr/local/etc/php/conf.d/timezone.ini

# Copy application code
WORKDIR /var/www/html
COPY ./php/src /var/www/html

# Create upload directories with proper permissions
RUN mkdir -p /var/www/html/public/uploads/products \
    && mkdir -p /var/www/html/public/uploads/stores \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/public/uploads

EXPOSE 80
CMD ["apache2-foreground"]