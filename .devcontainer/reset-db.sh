#!/usr/bin/env bash
# Puts the sample data back (like importing the SQL file again in phpMyAdmin).
# Run it from the Codespace terminal:
#   bash .devcontainer/reset-db.sh          -> big catalogue   (sql/database.sql, 1,009 books)
#   bash .devcontainer/reset-db.sh small    -> short version   (sql/small/database-small.sql, 9 books)
cd "$(dirname "$0")/.." || exit 1
file=sql/database.sql
[ "$1" = "small" ] && file=sql/small/database-small.sql
mariadb -h 127.0.0.1 -u root < "$file" && echo "Database library_db reset with $file."
