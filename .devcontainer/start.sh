#!/usr/bin/env bash
# Runs each time the Codespace starts (see devcontainer.json). You can also run
# it by hand: bash .devcontainer/start.sh
# 1. gets the newest code from GitHub main (only on main, with nothing uncommitted),
# 2. waits for MariaDB,
# 3. loads sql/database.sql when the database is missing, or when the file has
#    changed since it was loaded (the old data is saved first),
# 4. makes sure Apache is running, 5. prints the website address.
# So the Codespace always shows the same code and the same books as GitHub
# (and as XAMPP after a pull in GitHub Desktop and an import of the same file).
#
# Everything is inside main() so bash reads the whole script before
# "git pull" can replace this file.

main() {
    cd "$(dirname "$0")/.." || exit 1
    DB="mariadb -h 127.0.0.1 -u root"

    # 1. Newest code from GitHub. Set LIBRARY_AUTO_PULL=0 to turn this off.
    if [ "$1" != "--pulled" ] && [ "${LIBRARY_AUTO_PULL:-1}" = "1" ]; then
        branch=$(git symbolic-ref --short -q HEAD 2>/dev/null)
        if [ "$branch" != "main" ]; then
            echo "Not updating from GitHub: this Codespace is on '${branch:-a detached commit}', not main."
        elif [ -n "$(git status --porcelain --untracked-files=no 2>/dev/null)" ]; then
            echo "Not updating from GitHub: you have changes that are not committed yet."
        else
            before=$(git rev-parse HEAD)
            if timeout 60 git pull --ff-only --quiet origin main 2>/dev/null; then
                if [ "$(git rev-parse HEAD)" != "$before" ]; then
                    echo "Updated the code from GitHub main: $(git log -1 --format='%h %s')"
                    # Run the new version of this script.
                    exec bash .devcontainer/start.sh --pulled
                fi
                echo "The code is the same as GitHub main ($(git log -1 --format=%h))."
            else
                echo "Could not update from GitHub (no network, or commits here that are not on GitHub)."
                echo "Using the code that is here ($(git log -1 --format=%h))."
            fi
        fi
    fi

    # 2. Database server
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

    # 3. Sample data
    tables=$($DB -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'library_db'")
    loaded=$($DB -N -e "SELECT CONCAT(sql_file, ' ', sha256) FROM codespace_meta.data_version WHERE id = 1" 2>/dev/null)
    loaded_file=${loaded%% *}
    loaded_sum=${loaded##* }
    want_file=sql/database.sql
    [ "$loaded_file" = "sql/small/database-small.sql" ] && want_file=$loaded_file
    want_sum=$(sha256sum "$want_file" | cut -c1-64)
    small=""
    [ "$want_file" != "sql/database.sql" ] && small=small

    if [ "$tables" = "0" ]; then
        echo "Importing $want_file..."
        bash .devcontainer/reset-db.sh $small || exit 1
    elif [ -z "$loaded" ] || [ "$loaded_sum" != "$want_sum" ]; then
        if [ -z "$loaded" ]; then
            echo "The database was loaded before this Codespace noted which version of the data it has."
        else
            echo "$want_file has changed since it was loaded (new books or columns from GitHub)."
        fi
        backup_db
        echo "Loading $want_file again so the site has the same data as GitHub..."
        bash .devcontainer/reset-db.sh $small || exit 1
    else
        books=$($DB -N -e "SELECT COUNT(*) FROM library_db.books")
        echo "Database library_db is up to date with $want_file ($books books)."
    fi

    # Book covers uploaded from the admin panel are saved here.
    sudo chmod a+rwx assets/uploads/covers 2>/dev/null

    # 4. Apache is started with the container; start it here too in case it stopped.
    if ! curl -s -o /dev/null http://127.0.0.1:8080/; then
        sudo rm -f /var/run/apache2/apache2.pid
        sudo apache2ctl start
        sleep 1
    fi

    # 5. Address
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
}

# Saves the current data (loans, users, books added by hand...) before it is
# replaced, in /workspaces/library-db-backups, outside the repository.
backup_db() {
    dir="$(cd .. && pwd)/library-db-backups"
    mkdir -p "$dir" || return
    file="$dir/library_db-$(date +%Y-%m-%d-%H%M%S).sql"
    if mariadb-dump -h 127.0.0.1 -u root --databases library_db > "$file" 2>/dev/null; then
        echo "Saved the old data in $file"
    else
        echo "Could not save a copy of the old data (continuing)."
        rm -f "$file"
    fi
}

main "$@"
exit $?
