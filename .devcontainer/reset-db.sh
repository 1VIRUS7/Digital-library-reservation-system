#!/usr/bin/env bash
# Puts the sample data back (like importing the SQL file again in phpMyAdmin).
# Run it from the Codespace terminal:
#   bash .devcontainer/reset-db.sh          -> big catalogue   (sql/database.sql, 1,023 books)
#   bash .devcontainer/reset-db.sh small    -> short version   (sql/small/database-small.sql, 9 books)
# It also notes which file, and which version of it, was loaded (in the small
# codespace_meta database, not in library_db). start.sh uses that note to load
# the file again by itself after a git pull brings a newer version of it.
cd "$(dirname "$0")/.." || exit 1

DB="mariadb -h 127.0.0.1 -u root"
file=sql/database.sql
[ "$1" = "small" ] && file=sql/small/database-small.sql
sum=$(sha256sum "$file" | cut -c1-64)

if ! $DB < "$file"; then
    echo "ERROR: could not import $file." >&2
    exit 1
fi

$DB -e "CREATE DATABASE IF NOT EXISTS codespace_meta;
        CREATE TABLE IF NOT EXISTS codespace_meta.data_version (
            id        TINYINT      NOT NULL PRIMARY KEY,
            sql_file  VARCHAR(100) NOT NULL,
            sha256    CHAR(64)     NOT NULL,
            loaded_at DATETIME     NOT NULL
        );
        REPLACE INTO codespace_meta.data_version VALUES (1, '$file', '$sum', NOW());"

books=$($DB -N -e "SELECT COUNT(*) FROM library_db.books")
copies=$($DB -N -e "SELECT COUNT(*) FROM library_db.book_copies")
echo "Database library_db reset with $file ($books books, $copies copies)."
