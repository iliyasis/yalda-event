FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod headers \
    && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!/var/www/!/var/www/html/public!g' /etc/apache2/apache2.conf \
    && printf '\nAlias /admin /var/www/html/admin\n<Directory /var/www/html/admin>\n    Require all granted\n    Options -Indexes\n</Directory>\n' >> /etc/apache2/conf-available/yalda-admin.conf \
    && a2enconf yalda-admin
WORKDIR /var/www/html
