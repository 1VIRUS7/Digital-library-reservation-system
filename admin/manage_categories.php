<?php
/**
 * admin/manage_categories.php - add, edit and delete categories.
 * A category that still has books cannot be deleted.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminCategoryController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/categories.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminCategoryController())->index();
