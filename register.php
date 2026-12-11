<?php
/**
 * register.php - a new reader creates an account. The password is hashed with password_hash().
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AuthController::register() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/auth/register.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new AuthController())->register();
