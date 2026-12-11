#!/usr/bin/env bash
# Runs each time the Codespace starts (see devcontainer.json).
# 1. waits for MariaDB, 2. imports sql/database.sql if the database is missing,
# 3. makes sure Apache is running, 4. prints the website address.
cd "$(dirname "$0")/.." || exit 1

DB="mariadb -h 127.0.0.1 -u root"

echo "Waiting for the database..."
for i in $(seq 1 90); do
    if $DB -e "SELECT 1" >/dev/null 2>&1; then
        break
    fi
    sleep 2
done
if ! $DB -e "SELECT 1" >/dev/null; then
    echo "ERROR: cannot reach the database. Try: Ctrl+Shift+P > Codespaces: Rebuild Container"
    exit 1
fi

tables=$($DB -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'library_db'")
if [ "$tables" = "0" ]; then
    echo "Importing sql/database.sql..."
    $DB < sql/database.sql && echo "Database library_db created."
else
    echo "Database library_db is ready ($tables tables)."
fi

# Book covers uploaded from the admin panel are saved here.
sudo chmod a+rwx assets/uploads/covers 2>/dev/null

# Apache is started with the container; start it here too in case it stopped.
if ! curl -s -o /dev/null http://127.0.0.1:8080/; then
    sudo rm -f /var/run/apache2/apache2.pid
    sudo apache2ctl start
    sleep 1
fi

code=$(curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8080/)
if [ "$code" = "200" ]; then
    echo
    echo "The library website is running on port 8080."
    if [ -n "$CODESPACE_NAME" ] && [ -n "$GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN" ]; then
        echo "Open: https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}/"
    fi
    echo "(Or: PORTS tab > port 8080 > globe icon.)"
    echo "Log in as admin@library.test / Admin@123 or student@library.test / Student@123"
else
    echo "WARNING: the website answered with HTTP $code. See /var/log/apache2/error.log"
fi
