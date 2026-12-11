<?php
/**
 * about.php - about the library and its rules (the numbers come from config.php).
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * PageController::about() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/pages/about.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new PageController())->about();
