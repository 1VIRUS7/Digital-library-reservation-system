<?php
/**
 * contact.php - the contact form. Messages are saved in the database
 * and the librarian reads them in the panel (no real email is sent).
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * PageController::contact() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/pages/contact.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new PageController())->contact();
