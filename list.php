<?php
/**
 * list.php - the catalogue search: title / author / ISBN, category,
 * availability and sort, with a results table and paging.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * CatalogueController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/catalogue/list.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new CatalogueController())->index();
