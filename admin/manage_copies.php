<?php
/**
 * admin/manage_copies.php?book_id= - the physical copies of one book:
 * add copies, change their status (available / maintenance / lost),
 * edit the condition note and delete copies that were never borrowed.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminCopyController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/copies.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminCopyController())->index();
