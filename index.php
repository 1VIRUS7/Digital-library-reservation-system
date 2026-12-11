<?php
/**
 * index.php - the home page: search box, numbers, categories,
 * new books and the most borrowed books. Everything comes from the database.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * HomeController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/home/index.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new HomeController())->index();
