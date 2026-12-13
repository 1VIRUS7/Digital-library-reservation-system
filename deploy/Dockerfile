# The online version of the library website (Render.com, or any host that runs
# a Docker image). ONE container: Ubuntu 24.04 with PHP 8.3 + Apache (like
# XAMPP) and MariaDB 10.11 inside it.
# At every start deploy/start.sh imports sql/database.sql into a fresh database,
# so the demo always begins with the sample data (dates relative to today).
# Set DB_HOST (+ DB_PORT, DB_NAME, DB_USER, DB_PASS) to use an outside MySQL
# instead; then the built-in MariaDB is not started.
# Build and run it from the repository root:
#   docker build -f deploy/Dockerfile -t library .
#   docker run --rm -p 8080:10000 library      ->  http://localhost:8080
ARG BASE_IMAGE=ubuntu:24.04
FROM ${BASE_IMAGE}

ENV DEBIAN_FRONTEND=noninteractive
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        apache2 libapache2-mod-php8.3 php8.3-mysql php8.3-mbstring php8.3-opcache \
        mariadb-server mariadb-client tzdata ca-certificates \
    && rm -rf /var/lib/apt/lists/* /var/lib/mysql/* /var/www/html/index.html \
    && a2enmod php8.3 headers remoteip

COPY deploy/php.ini /etc/php/8.3/apache2/conf.d/99-library.ini
COPY deploy/mariadb.cnf /etc/mysql/mariadb.conf.d/99-library.cnf
COPY deploy/apache-site.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/apache-tuning.conf /etc/apache2/conf-enabled/zz-library.conf
COPY deploy/start.sh /usr/local/bin/library-start

# The website itself (.dockerignore leaves out .git, docs, tests, ...)
COPY --chown=www-data:www-data . /var/www/html
RUN rm -rf /var/www/html/deploy /var/www/html/render.yaml /var/www/html/.dockerignore \
    && chmod +x /usr/local/bin/library-start \
    && mkdir -p /var/www/html/assets/uploads/covers \
    && chown -R www-data:www-data /var/www/html/assets/uploads

ENV PORT=10000
EXPOSE 10000
CMD ["library-start"]
