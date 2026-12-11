<?php
/**
 * details.php?id= - one book: its details, the status of every copy,
 * and the Borrow / Reserve button.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * CatalogueController::show() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/catalogue/details.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new CatalogueController())->show();
