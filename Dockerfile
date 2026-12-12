FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev && docker-php-ext-install pdo_mysql mbstring && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY src src
COPY public public
COPY bin bin
RUN mkdir -p public/uploads && chown www-data:www-data public/uploads && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf
COPY deploy/uploads.conf /etc/apache2/conf-enabled/queue-uploads.conf
