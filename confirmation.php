<?php
/**
 * confirmation.php?loan=ID or ?reservation=ID - the booking confirmation:
 * a summary, the booking code and the return date. It can be printed.
 */
require_once __DIR__ . '/includes/init.php';
Auth::requireLogin();

$loanId = query_int('loan');
$resId  = query_int('reservation');
$loan = $reservation = null;

if ($loanId > 0) {
    $loan = (new Loan())->findDetailed($loanId);
    if (!$loan || ((int) $loan['user_id'] !== (int) $currentUser['id'] && !Auth::isStaff())) {
        abort(404, 'This booking does not exist.');
    }
} elseif ($resId > 0) {
    $reservation = (new Reservation())->findDetailed($resId);
    if (!$reservation || ((int) $reservation['user_id'] !== (int) $currentUser['id'] && !Auth::isStaff())) {
        abort(404, 'This reservation does not exist.');
    }
} else {
    abort(404, 'Nothing to show.');
}

$pageTitle = $loan ? 'Booking ' . $loan['code'] : 'Reservation ' . $reservation['code'];
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card ticket-card">
            <div class="ticket-header">
                <div>
                    <div class="small text-uppercase">
                        <?php if ($loan): ?>
                            <?= $loan['status'] === 'pending' ? 'Booking confirmed' : 'Loan' ?>
                        <?php else: ?>
                            Waiting list
                        <?php endif; ?>
                    </div>
                    <div class="ticket-code"><?= e($loan ? $loan['code'] : $reservation['code']) ?></div>
                </div>
                <img src="<?= asset('img/logo.svg') ?>" alt="" width="48" height="48">
            </div>
            <div class="card-body p-4">
                <?php $book = $loan ?: $reservation; ?>
                <div class="media mb-4">
                    <?= book_cover(['id' => $book['book_id'], 'title' => $book['title'], 'cover' => $book['cover']], 'sm') ?>
                    <div class="media-body ml-3">
                        <h1 class="h5 mb-1"><?= e($book['title']) ?></h1>
                        <div class="text-muted"><?= e($book['author']) ?></div>
                        <div class="mt-2"><?= status_badge($loan ? $loan['status'] : $reservation['status']) ?></div>
                    </div>
                </div>

                <?php if ($loan): ?>
                    <dl class="row ticket-details mb-0">
                        <dt class="col-sm-5">Reader</dt><dd class="col-sm-7"><?= e($loan['user_name']) ?></dd>
                        <dt class="col-sm-5">Copy</dt><dd class="col-sm-7 text-monospace"><?= e($loan['barcode']) ?> &middot; shelf <?= e($loan['shelf_location'] ?? '-') ?></dd>
                        <dt class="col-sm-5">Booked on</dt><dd class="col-sm-7"><?= format_datetime($loan['created_at']) ?></dd>
                        <?php if ($loan['status'] === 'pending'): ?>
                            <dt class="col-sm-5">Pick up before</dt><dd class="col-sm-7"><strong><?= format_date($loan['pickup_deadline'], 'l d M Y') ?></strong></dd>
                        <?php elseif ($loan['borrowed_at']): ?>
                            <dt class="col-sm-5">Borrowed on</dt><dd class="col-sm-7"><?= format_date($loan['borrowed_at']) ?></dd>
                        <?php endif; ?>
                        <dt class="col-sm-5">Loan period</dt><dd class="col-sm-7"><?= (int) $loan['loan_days'] ?> days</dd>
                        <dt class="col-sm-5">Return date</dt><dd class="col-sm-7"><strong class="text-primary"><?= format_date($loan['due_date'], 'l d M Y') ?></strong></dd>
                        <dt class="col-sm-5">Late fine</dt><dd class="col-sm-7"><?= money(FINE_PER_DAY) ?> for each late day</dd>
                    </dl>
                    <?php if ($loan['status'] === 'pending'): ?>
                        <div class="alert alert-info small mt-4 mb-0">
                            Show the code <strong><?= e($loan['code']) ?></strong> at the library desk. The return date is counted again from the day you collect the book.
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <dl class="row ticket-details mb-0">
                        <dt class="col-sm-5">Reader</dt><dd class="col-sm-7"><?= e($reservation['user_name']) ?></dd>
                        <dt class="col-sm-5">Joined on</dt><dd class="col-sm-7"><?= format_datetime($reservation['created_at']) ?></dd>
                        <?php if ($reservation['status'] === 'waiting'): ?>
                            <dt class="col-sm-5">Your place in the queue</dt><dd class="col-sm-7"><strong>#<?= (int) $reservation['queue_position'] ?></strong></dd>
                        <?php elseif ($reservation['loan_code']): ?>
                            <dt class="col-sm-5">Booking</dt><dd class="col-sm-7"><?= e($reservation['loan_code']) ?></dd>
                        <?php endif; ?>
                    </dl>
                    <div class="alert alert-info small mt-4 mb-0">
                        When a copy comes back, the system books it for you automatically and it appears in "My loans" as <em>Waiting for pickup</em>.
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between no-print">
                <a href="<?= url(Auth::isStaff() ? 'admin/manage_loans.php' : 'my.php') ?>" class="btn btn-primary mb-2 mb-sm-0"><?= Auth::isStaff() ? 'Back to loans' : 'Go to my loans' ?></a>
                <button type="button" class="btn btn-outline-secondary js-print">Print</button>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
