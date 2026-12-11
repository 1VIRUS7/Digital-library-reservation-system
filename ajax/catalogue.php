<?php
/**
 * ajax/catalogue.php - the live catalogue search: returns the results table as HTML
 * (in JSON) for list.php, so the results change without reloading the page.
 *
 * MVC: this file is only the address (URL). The work is done by
 * CatalogueController::results(), which answers with JSON.
 */
require_once __DIR__ . '/../includes/init.php';

(new CatalogueController())->results();
