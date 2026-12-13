<?php
/**
 * db.php - the database settings and the one connection to the database.
 * Every page includes it (through init.php) with require, and every class
 * gets the same connection through the Database singleton.
 *
 * The defaults below are the XAMPP ones (localhost, user root, empty
 * password, port 3306, database library_db). Change them here if your MySQL
 * is different. Two other places can set them, so the same code runs
 * everywhere without editing this file:
 *   1. environment variables DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
 *      (GitHub Codespaces and the online version on Render set them);
 *   2. includes/db.local.php, if it exists (for a web host such as
 *      InfinityFree, where you cannot set environment variables): copy
 *      includes/db.local.example.php to db.local.php and fill it in.
 *      db.local.php is in .gitignore, so the password is never pushed.
 */
require_once __DIR__ . '/config.php';

if (is_file(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

/** The value of an environment variable, or $default when it is not set. */
function db_setting(string $name, string $default): string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

defined('DB_HOST') || define('DB_HOST', db_setting('DB_HOST', 'localhost'));
defined('DB_PORT') || define('DB_PORT', db_setting('DB_PORT', '3306'));
defined('DB_NAME') || define('DB_NAME', db_setting('DB_NAME', 'library_db'));
defined('DB_USER') || define('DB_USER', db_setting('DB_USER', 'root'));
defined('DB_PASS') || define('DB_PASS', db_setting('DB_PASS', ''));

require_once __DIR__ . '/core/Database.php';

$db = Database::getInstance();
