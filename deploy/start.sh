#!/usr/bin/env bash
# Starts the online version: MariaDB (unless DB_HOST points to an outside
# MySQL), imports sql/database.sql when the library tables are missing, and
# then runs Apache on $PORT in the foreground.
set -euo pipefail

PORT="${PORT:-10000}"
WEB=/var/www/html
SQL="$WEB/sql/database.sql"
log() { echo "[library] $*"; }
# The sample dates use NOW() / CURDATE(): count them in the library's time zone
# (config.php APP_TIMEZONE), like PHP does, not in the server's UTC.
cairo_offset() { TZ=Africa/Cairo date +%:z; }

# ---- Apache listens on the port the host gives us
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# The SQL file creates and selects library_db itself; for another database
# name those two lines are dropped and the tables go into $DB_NAME.
sql_for() {
    if [ "$1" = "library_db" ]; then cat "$SQL"; else
        sed -e '/^CREATE DATABASE IF NOT EXISTS library_db/,/COLLATE utf8mb4_unicode_ci;$/d' -e '/^USE library_db;$/d' "$SQL"
    fi
}

if [ -z "${DB_HOST:-}" ] || [ "${DB_HOST}" = "127.0.0.1" ] || [ "${DB_HOST}" = "localhost" ]; then
    # ---- Built-in MariaDB, with a user only for this website
    export DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=library_db DB_USER=library
    export DB_PASS="${DB_PASS:-$(head -c 18 /dev/urandom | od -An -tx1 | tr -d ' \n')}"
    mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
    if [ ! -d /var/lib/mysql/mysql ]; then
        log "Creating the database server files"
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql --skip-test-db --auth-root-authentication-method=socket > /dev/null
    fi
    log "Starting MariaDB"
    mariadbd --user=mysql --datadir=/var/lib/mysql > /var/log/mariadb.log 2>&1 &
    for i in $(seq 1 60); do
        mariadb-admin --protocol=socket -uroot ping > /dev/null 2>&1 && break
        sleep 1
    done
    mariadb-admin --protocol=socket -uroot ping > /dev/null || { cat /var/log/mariadb.log; exit 1; }
    if ! mariadb -uroot -e "SELECT 1 FROM library_db.books LIMIT 1" > /dev/null 2>&1; then
        log "Importing sql/database.sql (sample data, dates relative to today in Cairo)"
        { echo "SET time_zone = '$(cairo_offset)';"; cat "$SQL"; } | mariadb -uroot
    fi
    mariadb -uroot <<SQL
CREATE USER IF NOT EXISTS 'library'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'library'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT SELECT, INSERT, UPDATE, DELETE ON library_db.* TO 'library'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
else
    # ---- Outside MySQL (e.g. a free MySQL service): import once if the tables are missing
    export DB_PORT="${DB_PORT:-3306}" DB_NAME="${DB_NAME:-library_db}" DB_USER="${DB_USER:-root}" DB_PASS="${DB_PASS:-}"
    log "Using the MySQL server at ${DB_HOST}:${DB_PORT}, database ${DB_NAME}"
    if ! MYSQL_PWD="$DB_PASS" mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" -e "SELECT 1 FROM books LIMIT 1" > /dev/null 2>&1; then
        log "Importing sql/database.sql into ${DB_NAME}"
        { echo "SET time_zone = '$(cairo_offset)';"; sql_for "$DB_NAME"; } | MYSQL_PWD="$DB_PASS" mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME"
    fi
fi

# ---- Give the settings to PHP (includes/db.php reads them with getenv)
{
    for v in DB_HOST DB_PORT DB_NAME DB_USER DB_PASS; do
        printf 'SetEnv %s "%s"\n' "$v" "${!v}"
    done
} > /etc/apache2/conf-enabled/zz-library-db.conf
chmod 600 /etc/apache2/conf-enabled/zz-library-db.conf

log "The library website is starting on port ${PORT}"
set +u                     # envvars reads variables that may not be set
# shellcheck disable=SC1091
. /etc/apache2/envvars
set -u
mkdir -p "$APACHE_RUN_DIR" "$APACHE_LOCK_DIR" "$APACHE_LOG_DIR"
rm -f "$APACHE_PID_FILE"
exec apache2 -D FOREGROUND
