<?php
/**
 * config.php - the settings of the application and the library rules.
 * The database settings (host, user, password) are in db.php.
 */

// ---- Application -------------------------------------------------------
define('APP_NAME', 'Digital Library');
define('APP_FULL_NAME', 'Digital Library Reservation System');
define('APP_TIMEZONE', 'Africa/Cairo');
define('APP_DEBUG', false);          // true = show PHP errors while developing

// Leave empty to detect the folder automatically (e.g. /library-system).
// Set it by hand only if links break, for example: define('BASE_URL', '/library-system');
define('BASE_URL', '');

// ---- Library rules (used by the LoanPolicy and Circulation classes) ---
define('LOAN_PERIODS', [7, 14, 21]); // days a reader can choose
define('DEFAULT_LOAN_DAYS', 14);
define('MAX_ACTIVE_LOANS', 3);       // pending + active loans per reader
define('MAX_WAITING_RESERVATIONS', 3);
define('MAX_RENEWALS', 1);
define('RENEW_DAYS', 7);
define('PICKUP_DAYS', 2);            // days to collect a booked book
define('DUE_SOON_DAYS', 3);          // "close" colour when this many days or fewer are left
define('FINE_PER_DAY', 2.00);        // fine for each late day
define('MAX_UNPAID_FINES', 20.00);   // above this, the reader cannot borrow
define('CURRENCY', 'EGP');

// ---- Lists and uploads -------------------------------------------------
define('PER_PAGE', 12);
define('ADMIN_PER_PAGE', 10);
define('COVER_DIR', dirname(__DIR__) . '/assets/uploads/covers/');
define('COVER_MAX_SIZE', 2 * 1024 * 1024); // 2 MB
define('COVER_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
]);
