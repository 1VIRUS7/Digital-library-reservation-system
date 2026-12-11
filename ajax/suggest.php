<?php
/**
 * ajax/suggest.php?q= - returns matching titles as JSON for the
 * live search box (assets/js/main.js fills a <datalist> with them).
 *
 * MVC: this file is only the address (URL). The work is done by
 * CatalogueController::suggest(), which answers with JSON.
 */
require_once __DIR__ . '/../includes/init.php';

(new CatalogueController())->suggest();
