<?php
/**
 * AdminDashboardController - the librarian / admin dashboard (admin/index.php).
 */
class AdminDashboardController extends AdminController
{
    /**
     * admin/index.php - the librarian / admin dashboard: quick numbers,
     * books to hand over, late books and the latest movement in the library.
     */
    public function index(): void
    {
        $bookTotals  = (new Book())->totals();
        $loanModel   = new Loan();
        $loanCounts  = $loanModel->statusCounts();
        $fineTotals  = (new Fine())->totals();
        $waiting     = (new Reservation())->totalWaiting();
        $readers     = (new User())->countByRole('reader');
        $unread      = (new Message())->unreadCount();
        $pending     = $loanModel->pendingPickups(6);
        $overdue     = $loanModel->overdue(6);
        $activity    = (new ActivityLog())->latest(10);

        $tiles = [
            ['Titles in the catalogue', (int) $bookTotals['books'], (int) $bookTotals['copies'] . ' copies', 'admin/manage_books.php', ''],
            ['Copies on the shelf', (int) $bookTotals['available'], 'free to borrow now', 'admin/manage_books.php', ''],
            ['Books on loan', (int) ($loanCounts['active'] ?? 0), 'with readers now', 'admin/manage_loans.php?status=active', ''],
            ['Waiting for pickup', (int) ($loanCounts['pending'] ?? 0), 'bookings to hand over', 'admin/manage_loans.php?status=pending', (int) ($loanCounts['pending'] ?? 0) ? 'tile-warning' : ''],
            ['Late books', (int) ($loanCounts['overdue'] ?? 0), 'past the return date', 'admin/manage_loans.php?status=overdue', (int) ($loanCounts['overdue'] ?? 0) ? 'tile-danger' : ''],
            ['Readers waiting', $waiting, 'on waiting lists', 'admin/manage_reservations.php?status=waiting', ''],
            ['Unpaid fines', money($fineTotals['unpaid']), money($fineTotals['paid']) . ' collected', 'admin/manage_fines.php?status=unpaid', (float) $fineTotals['unpaid'] > 0 ? 'tile-warning' : ''],
            ['Registered readers', $readers, $unread ? plural($unread, 'unread message') : 'no unread messages', Auth::isAdmin() ? 'admin/manage_users.php' : 'admin/messages.php', ''],
        ];

        $pageTitle = 'Dashboard';

        $this->render('admin/dashboard', compact('activity', 'overdue', 'pending', 'tiles', 'pageTitle'));
    }

    /**
     * ajax/panel_counts.php - (Ajax) the numbers of the side-menu badges
     * (bookings to hand over, late books, waiting lists, unpaid fines, unread
     * messages). The panel asks for them every 30 seconds, so the badges stay
     * up to date while the librarian works.
     */
    public function counts(): void
    {
        $this->json(['ok' => true, 'counts' => array_map('intval', (new Report())->panelCounts())]);
    }
}
