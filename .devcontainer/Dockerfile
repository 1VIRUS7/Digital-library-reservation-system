# The web server of the Codespace: PHP 8.3 + Apache (like XAMPP), with the
# MySQL/MariaDB driver. The database itself runs in the "db" container
# (see docker-compose.yml).
FROM mcr.microsoft.com/devcontainers/php:4-8.3-apache-bookworm

# MariaDB command-line client (used by reset-db.sh) + the PHP MySQL drivers
RUN apt-get update && export DEBIAN_FRONTEND=noninteractive \
    && apt-get install -y --no-install-recommends mariadb-client \
    && apt-get clean -y && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql mysqli

# PHP settings: show code changes at once, and only start Xdebug when asked
# (otherwise every request tries to reach a debugger and the logs fill up).
COPY php.ini /usr/local/etc/php/conf.d/zz-library.ini

# Apache: serve the project on port 8080 with .htaccess files enabled,
# run as the "vscode" user so uploaded book covers can be saved,
# and write the logs to real files in /var/log/apache2.
COPY apache-site.conf /etc/apache2/sites-available/000-default.conf
RUN echo "Listen 8080" > /etc/apache2/ports.conf \
    && sed -i 's/APACHE_RUN_USER:=www-data/APACHE_RUN_USER:=vscode/; s/APACHE_RUN_GROUP:=www-data/APACHE_RUN_GROUP:=vscode/' /etc/apache2/envvars \
    && rm -f /var/log/apache2/*.log \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername
