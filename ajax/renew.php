<?php
/**
 * ajax/renew.php - (POST) renews a loan from "My loans" without reloading the page
 * and returns the new return date and colour (JSON).
 *
 * MVC: this file is only the address (URL). The work is done by
 * AccountController::renew(), which answers with JSON.
 */
require_once __DIR__ . '/../includes/init.php';

(new AccountController())->renew();
