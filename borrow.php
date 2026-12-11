<?php
/**
 * borrow.php?id= - the booking form.
 *  - a copy is free   -> choose the loan period and book it for pickup
 *  - no copy is free  -> join the waiting list (reservation)
 * The rules and the double-booking check are in the Circulation class.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * BorrowController::create() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/borrow/form.php (view).
 */
require_once __DIR__ . '/includes/init.php';

(new BorrowController())->create();
