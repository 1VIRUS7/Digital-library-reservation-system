<?php
/**
 * init.php - the first file every page requires.
 * It loads the settings, the classes, the database connection and the session.
 */
require_once __DIR__ . '/config.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

// Load a class file automatically the first time the class is used.
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Housekeeping: bookings that were not picked up in time are cancelled
// and their copy goes to the next reader in the waiting list.
(new Circulation())->expirePickups();
