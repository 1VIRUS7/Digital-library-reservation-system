<?php
/**
 * admin/index.php - the librarian / admin dashboard: quick numbers,
 * books to hand over, late books and the latest movement in the library.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminDashboardController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/dashboard.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminDashboardController())->index();
