<?php
/**
 * logout.php - ends the session (POST only, protected by the CSRF token).
 */
require_once __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('index.php');
}
Csrf::check();
Auth::logout();

session_start();
Flash::info('You have been logged out. See you soon!');
redirect('index.php');
