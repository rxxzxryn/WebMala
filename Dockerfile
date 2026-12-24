FROM php:8.2-apache
COPY apache/mala-security.conf /etc/apache2/conf-available/mala-security.conf
RUN docker-php-ext-install mysqli \
    && a2enconf mala-security \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
COPY . /var/www/html
EXPOSE 80