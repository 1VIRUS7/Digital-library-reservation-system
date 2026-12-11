<?php
/**
 * admin/manage_books.php - add, edit and delete books (with a cover upload).
 *   ?action=add         the add form
 *   ?action=edit&id=    the edit form
 *   (no action)         the list with search and paging
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminBookController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/books.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminBookController())->index();
