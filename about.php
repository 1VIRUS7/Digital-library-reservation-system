<?php
/**
 * about.php - about the library and its rules (the numbers come from config.php).
 */
require_once __DIR__ . '/includes/init.php';

$totals = (new Book())->totals();
$pageTitle = 'About';
require __DIR__ . '/includes/header.php';
?>
<div class="row">
    <div class="col-lg-8 mb-4">
        <h1 class="page-title">About the library</h1>
        <p class="lead">The Digital Library Reservation System lets students search the university library from anywhere,
            see which copies are on the shelf, and book a copy before they walk to the desk.</p>
        <p>Today the catalogue has <strong><?= (int) $totals['books'] ?> titles</strong> in <strong><?= (int) $totals['categories'] ?> categories</strong>,
            with <strong><?= (int) $totals['copies'] ?> copies</strong>. <?= (int) $totals['available'] ?> of them are on the shelf right now.</p>

        <h2 class="h4 mt-4">Who uses the system</h2>
        <div class="row">
            <div class="col-md-4 mb-3"><div class="role-card"><h3 class="h6">Visitor</h3><p class="small mb-0">Searches the catalogue and sees the status of every copy. Can register.</p></div></div>
            <div class="col-md-4 mb-3"><div class="role-card"><h3 class="h6">Student / reader</h3><p class="small mb-0">Books or reserves books, renews, follows return dates and fines in "My loans".</p></div></div>
            <div class="col-md-4 mb-3"><div class="role-card"><h3 class="h6">Librarian / admin</h3><p class="small mb-0">Manages books, copies and loans, hands books over, takes them back and sees the reports.</p></div></div>
        </div>

        <h2 class="h4 mt-4">The life of a loan</h2>
        <ol class="timeline-list">
            <li><strong>Booked</strong> - you choose a loan period and a copy is held for you (<?= PICKUP_DAYS ?> days to collect it).</li>
            <li><strong>Borrowed</strong> - the librarian hands the book over; the return date is counted from that day.</li>
            <li><strong>Returned</strong> - if it comes back late, the system works out the days late and the fine.</li>
            <li><strong>Waiting list</strong> - if no copy is free, you join the queue; a returned copy is booked for the first reader automatically.</li>
        </ol>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card rules-card">
            <div class="card-body">
                <h2 class="h5">Library rules</h2>
                <table class="table table-sm mb-0">
                    <tr><th scope="row">Loan periods</th><td><?= e(implode(', ', LOAN_PERIODS)) ?> days</td></tr>
                    <tr><th scope="row">Books at a time</th><td><?= MAX_ACTIVE_LOANS ?></td></tr>
                    <tr><th scope="row">Time to pick up</th><td><?= PICKUP_DAYS ?> days</td></tr>
                    <tr><th scope="row">Renewals</th><td><?= MAX_RENEWALS ?> &times; <?= RENEW_DAYS ?> days</td></tr>
                    <tr><th scope="row">Late fine</th><td><?= money(FINE_PER_DAY) ?> / day</td></tr>
                    <tr><th scope="row">Borrowing blocked above</th><td><?= money(MAX_UNPAID_FINES) ?> unpaid</td></tr>
                    <tr><th scope="row">Waiting lists</th><td>up to <?= MAX_WAITING_RESERVATIONS ?> books</td></tr>
                </table>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body">
                <h2 class="h6">Opening hours</h2>
                <p class="small mb-0">Sunday to Thursday, 9:00 - 17:00<br>Online catalogue and booking: always open</p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
