FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite headers
ENV APACHE_DOCUMENT_ROOT=/var/www/app/web
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && mkdir -p /var/www/app/web/uploads/maintenance && chown -R www-data:www-data /var/www/app
# Authorization header pour l'API Bearer
RUN echo 'SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1' > /etc/apache2/conf-enabled/auth.conf
