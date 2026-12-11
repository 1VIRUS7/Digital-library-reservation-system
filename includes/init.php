<?php
/**
 * init.php - the first file every page requires.
 * It loads the settings, the classes, the database connection and the session.
 */
require_once __DIR__ . '/config.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

// MVC folders. A class file is loaded automatically the first time the class is used.
//   core/        Database (Singleton), Auth, Validator, View, Controller ... (the base code)
//   models/      M: one class per table + the library rules (User, Book, Loan, Circulation ...)
//   controllers/ C: one class per group of pages (admin/ = the librarian / admin panel)
//   views/       V: the HTML templates (not classes, shown by View::render)
spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'controllers', 'controllers/admin'] as $folder) {
        $file = __DIR__ . '/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Housekeeping: bookings that were not picked up in time are cancelled
// and their copy goes to the next reader in the waiting list.
(new Circulation())->expirePickups();
