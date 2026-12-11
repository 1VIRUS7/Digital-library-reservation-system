<?php
/**
 * admin/manage_loans.php - all the loans of the library:
 *   hand over a booked book (pending -> active), take a book back
 *   (active -> returned, the fine is calculated), cancel a booking,
 *   and lend a book directly at the desk.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminLoanController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/loans.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminLoanController())->index();
