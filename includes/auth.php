<?php
/**
 * auth.php - starts the session safely and loads the logged-in user.
 * The login / role checks themselves are in core/Auth.php.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('DLRS_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() === '' ? '/' : base_url() . '/',
        'httponly' => true,      // JavaScript cannot read the session cookie
        'samesite' => 'Lax',
        'secure'   => is_https(), // on the internet (https) the cookie is only sent over https
    ]);
    session_start();
}

$currentUser = Auth::user();
