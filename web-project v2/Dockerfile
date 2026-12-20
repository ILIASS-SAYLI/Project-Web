FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libpng-dev default-mysql-client \
 && docker-php-ext-install pdo_mysql mbstring gd \
 && printf 'display_errors=Off\nlog_errors=On\nsession.cookie_secure=1\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/public.ini
COPY code/ /var/www/html/
COPY deploiement/config.php /var/www/html/backend/config.php
COPY database/base.sql /opt/base.sql
COPY deploiement/demarrer.sh /opt/demarrer.sh
EXPOSE 80
CMD ["sh", "/opt/demarrer.sh"]
