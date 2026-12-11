<?php
/**
 * admin/messages.php - messages sent from the contact page.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminMessageController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/messages.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminMessageController())->index();
