<?php
/**
 * auth.php - starts the session safely and loads the logged-in user.
 * The login / role checks themselves are in classes/Auth.php.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('DLRS_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() === '' ? '/' : base_url() . '/',
        'httponly' => true,      // JavaScript cannot read the session cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

$currentUser = Auth::user();
