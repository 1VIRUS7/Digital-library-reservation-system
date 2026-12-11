#!/usr/bin/env bash
# Puts the sample data back (like importing sql/database.sql again in phpMyAdmin).
# Run it from the Codespace terminal:   bash .devcontainer/reset-db.sh
cd "$(dirname "$0")/.." || exit 1
mariadb -h 127.0.0.1 -u root < sql/database.sql && echo "Database library_db reset to the sample data."
