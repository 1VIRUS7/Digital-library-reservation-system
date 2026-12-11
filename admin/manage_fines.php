<?php
/**
 * admin/manage_fines.php - the fines created by late returns.
 * Payment is simulated: the librarian marks a fine as paid at the desk, or waives it.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminFineController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/fines.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminFineController())->index();
