<?php
/**
 * AdminReservationController - the waiting lists (admin/manage_reservations.php).
 */
class AdminReservationController extends AdminController
{
    /**
     * admin/manage_reservations.php - the waiting lists of all books.
     * A waiting reservation turns into a booking automatically when a copy
     * comes back; the librarian can also cancel a reservation.
     */
    public function index(): void
    {
        $reservations = new Reservation();
        $statusTabs   = ['' => 'All', 'waiting' => 'Waiting', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'];
        $status       = array_key_exists(query('status'), $statusTabs) ? query('status') : 'waiting';
        if (!isset($_GET['status'])) {
            $status = 'waiting';
        }
        $q = mb_substr(query('q'), 0, 100);

        if (is_post()) {
            Csrf::check();
            try {
                if (($_POST['action'] ?? '') === 'cancel') {
                    (new Circulation())->cancelReservation(post_int('reservation_id'), null, (int) $this->user['id']);
                    Flash::success('The reservation was cancelled.');
                }
            } catch (LibraryException $e) {
                Flash::error($e->getMessage());
            }
            redirect('admin/manage_reservations.php?status=' . urlencode($status) . ($q !== '' ? '&q=' . urlencode($q) : ''));
        }

        [, $total] = $reservations->search($status, $q, 1, 0);
        $paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
        [$rows]    = $reservations->search($status, $q, $paginator->perPage, $paginator->offset());

        $pageTitle = 'Reservations';

        $this->render('admin/reservations', compact(
            'paginator', 'q', 'rows', 'status', 'statusTabs', 'pageTitle'
        ));
    }
}
