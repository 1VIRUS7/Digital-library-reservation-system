<?php
/**
 * admin/manage_reservations.php - the waiting lists of all books.
 * A waiting reservation turns into a booking automatically when a copy
 * comes back; the librarian can also cancel a reservation.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminReservationController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/reservations.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminReservationController())->index();
