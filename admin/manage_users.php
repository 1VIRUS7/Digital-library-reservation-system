<?php
/**
 * admin/manage_users.php - (admin only) add, edit, block and delete users,
 * and give the librarian / admin roles.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminUserController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/users.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminUserController())->index();
