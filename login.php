<?php
/**
 * login.php - log in with email + password (password_verify).
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AuthController::login() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/auth/login.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new AuthController())->login();
