<?php
/**
 * db.php - the database settings and the one connection to the database.
 * Every page includes it (through init.php) with require, and every class
 * gets the same connection through the Database singleton.
 *
 * Change the settings below if your MySQL is different from the XAMPP
 * defaults (user root, empty password, port 3306).
 * On GitHub Codespaces (.devcontainer folder) the database runs at
 * 127.0.0.1 and the DB_HOST environment variable says so; on XAMPP it is
 * not set, so 'localhost' is used.
 */
require_once __DIR__ . '/config.php';

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'library_db');
define('DB_USER', 'root');
define('DB_PASS', '');

require_once __DIR__ . '/classes/Database.php';

$db = Database::getInstance();
