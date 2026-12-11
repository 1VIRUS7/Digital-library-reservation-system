<?php
/**
 * my.php - "My account": my loans with colours (on time / close / late),
 * my reservations, my fines and my profile.
 * The delay and the fine are calculated by LoanPolicy.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AccountController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/account/my.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new AccountController())->index();
