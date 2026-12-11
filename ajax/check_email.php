<?php
/**
 * ajax/check_email.php - checks while the reader types on register.php whether the
 * email is valid and still free (JSON).
 *
 * MVC: this file is only the address (URL). The work is done by
 * AuthController::checkEmail(), which answers with JSON.
 */
require_once __DIR__ . '/../includes/init.php';

(new AuthController())->checkEmail();
