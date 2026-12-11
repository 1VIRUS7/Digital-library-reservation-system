<?php
/**
 * logout.php - ends the session (POST only, protected by the CSRF token).
 *
 * MVC: this file is only the address (URL). The work is done by
 * AuthController::logout().
 */
require_once __DIR__ . '/includes/init.php';

(new AuthController())->logout();
