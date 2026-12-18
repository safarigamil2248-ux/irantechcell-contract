FROM php:8.2-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends chromium libpng-dev libjpeg62-turbo-dev libonig-dev libcurl4-openssl-dev && docker-php-ext-configure gd --with-jpeg && docker-php-ext-install gd pdo_mysql && (php -m | grep -qx mbstring || docker-php-ext-install mbstring) && (php -m | grep -qx curl || docker-php-ext-install curl) && apt-get clean
ENV CHROME_PATH=/usr/bin/chromium CHROME_CONTAINER=1 HOME=/tmp
WORKDIR /var/www/html
COPY index.php .htaccess ./
COPY assets/ assets/
COPY private/ private/
RUN printf '<Directory /var/www/html>\nAllowOverride All\nCGIPassAuth On\n</Directory>\n<Directory /var/www/html/private>\nRequire all denied\n</Directory>\n' > /etc/apache2/conf-enabled/itc.conf && printf '<VirtualHost *:80>\nDocumentRoot /var/www/html\nCustomLog /proc/self/fd/1 "%%h %%m %%U %%>s"\n</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf && printf 'display_errors=Off\nlog_errors=On\nmax_execution_time=60\n' > /usr/local/etc/php/conf.d/itc.ini
EXPOSE 80
CMD ["sh","-ec","php private/setup.php; unset ADMIN_PASSWORD; exec apache2-foreground"]
