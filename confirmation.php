<?php
/**
 * confirmation.php?loan=ID or ?reservation=ID - the booking confirmation:
 * a summary, the booking code and the return date. It can be printed.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * BorrowController::confirmation() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/borrow/confirmation.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new BorrowController())->confirmation();
