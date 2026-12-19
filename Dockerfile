FROM php:8.3-apache
RUN docker-php-ext-install pdo pdo_mysql
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/gamelobby/public|' /etc/apache2/sites-available/000-default.conf
COPY public/ /var/www/gamelobby/public/
COPY app/ /var/www/gamelobby/app/
COPY config/ /var/www/gamelobby/config/
