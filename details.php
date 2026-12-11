<?php
/**
 * details.php?id= - one book: its details, the status of every copy,
 * and the Borrow / Reserve button.
 */
require_once __DIR__ . '/includes/init.php';

$id   = query_int('id');
$book = $id > 0 ? (new Book())->findDetailed($id) : null;
if (!$book) {
    abort(404, 'This book does not exist or was removed from the catalogue.');
}

$copies       = (new BookCopy())->forBook($id);
$reservations = new Reservation();
$waiting      = $reservations->waitingCount($id);
$related      = (new Book())->related($id, (int) $book['category_id'], 4);
$available    = (int) $book['available_copies'];

// The earliest date a copy should come back (for books with no free copy).
$nextBack = null;
foreach ($copies as $copy) {
    if ($copy['loan_status'] === 'active' && ($nextBack === null || $copy['due_date'] < $nextBack)) {
        $nextBack = $copy['due_date'];
    }
}

// What can the current user do with this book?
$blocker = null;
$myWaiting = null;
$isReader = $currentUser && $currentUser['role'] === 'reader';
if ($isReader) {
    $circulation = new Circulation();
    $userId      = (int) $currentUser['id'];
    $myWaiting   = $reservations->userWaitingFor($userId, $id);
    $blocker     = $available > 0 ? $circulation->borrowBlocker($userId, $id) : $circulation->reserveBlocker($userId, $id);
}

$pageTitle = $book['title'];
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb bg-transparent px-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= url('list.php') ?>">Catalogue</a></li>
        <li class="breadcrumb-item"><a href="<?= url('list.php?category=' . (int) $book['category_id']) ?>"><?= e($book['category_name']) ?></a></li>
        <li class="breadcrumb-item active text-truncate" aria-current="page"><?= e($book['title']) ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-md-4 col-lg-3 mb-4">
        <?= book_cover($book, 'lg') ?>
    </div>

    <div class="col-md-8 col-lg-5 mb-4">
        <span class="badge badge-light border mb-2"><?= e($book['category_name']) ?></span>
        <h1 class="book-title"><?= e($book['title']) ?></h1>
        <p class="lead text-muted mb-3">by <?= e($book['author']) ?></p>
        <?php if ($book['description']): ?>
            <p class="book-description"><?= nl2br(e($book['description'])) ?></p>
        <?php endif; ?>

        <table class="table table-sm book-facts mb-0">
            <tbody>
                <tr><th scope="row">ISBN</th><td class="text-monospace"><?= e($book['isbn']) ?></td></tr>
                <tr><th scope="row">Publisher</th><td><?= e($book['publisher'] ?? '-') ?><?= $book['publish_year'] ? ', ' . (int) $book['publish_year'] : '' ?></td></tr>
                <tr><th scope="row">Pages</th><td><?= $book['pages'] ? (int) $book['pages'] : '-' ?></td></tr>
                <tr><th scope="row">Language</th><td><?= e($book['language']) ?></td></tr>
                <tr><th scope="row">Shelf</th><td><?= e($book['shelf_location'] ?? '-') ?></td></tr>
                <tr><th scope="row">Times borrowed</th><td><?= (int) $book['times_borrowed'] ?></td></tr>
            </tbody>
        </table>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="card availability-card <?= $available > 0 ? 'is-available' : 'is-out' ?>">
            <div class="card-body">
                <div class="availability-number"><?= $available ?> <small>of <?= (int) $book['total_copies'] ?></small></div>
                <div class="mb-3"><?= $available > 0 ? 'copies on the shelf now' : 'copies free: all are on loan or booked' ?></div>

                <?php if ($available === 0): ?>
                    <p class="small mb-2">
                        <?php if ($nextBack): ?>The first copy is due back on <strong><?= format_date($nextBack) ?></strong>.<br><?php endif; ?>
                        <?= $waiting ? plural($waiting, 'reader') . ' already waiting.' : 'Nobody is waiting yet.' ?>
                    </p>
                <?php endif; ?>

                <?php if (!$currentUser): ?>
                    <a href="<?= url('login.php') ?>" class="btn btn-primary btn-block">Log in to <?= $available > 0 ? 'borrow' : 'reserve' ?></a>
                    <p class="small text-muted mt-2 mb-0">No account? <a href="<?= url('register.php') ?>">Register in one minute</a>.</p>
                <?php elseif (!$isReader): ?>
                    <a href="<?= url('admin/manage_copies.php?book_id=' . $id) ?>" class="btn btn-primary btn-block">Manage the copies</a>
                    <a href="<?= url('admin/manage_books.php?action=edit&id=' . $id) ?>" class="btn btn-outline-secondary btn-block">Edit the book</a>
                <?php elseif ($myWaiting): ?>
                    <div class="alert alert-info small mb-0">You are on the waiting list (<?= e($myWaiting['code']) ?>). We will book a copy for you as soon as one comes back.</div>
                <?php elseif ($blocker): ?>
                    <button class="btn btn-secondary btn-block" disabled><?= $available > 0 ? 'Borrow this book' : 'Join the waiting list' ?></button>
                    <div class="alert alert-warning small mt-2 mb-0"><?= e($blocker) ?></div>
                <?php elseif ($available > 0): ?>
                    <a href="<?= url('borrow.php?id=' . $id) ?>" class="btn btn-primary btn-lg btn-block">Borrow this book</a>
                    <p class="small text-muted mt-2 mb-0">Pick it up within <?= PICKUP_DAYS ?> days. Loan period <?= e(implode('/', LOAN_PERIODS)) ?> days.</p>
                <?php else: ?>
                    <a href="<?= url('borrow.php?id=' . $id) ?>" class="btn btn-accent btn-lg btn-block">Join the waiting list</a>
                    <p class="small text-muted mt-2 mb-0">When a copy comes back, it is booked for the first reader in the list.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<section class="mb-5">
    <h2 class="section-title h4 mb-3">Copies of this book</h2>
    <div class="card table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="thead-light">
                    <tr>
                        <th scope="col">Copy</th>
                        <th scope="col">Status</th>
                        <th scope="col">Expected back</th>
                        <th scope="col" class="d-none d-sm-table-cell">Condition</th>
                        <?php if ($currentUser && !$isReader): ?><th scope="col">Borrower</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($copies as $copy): ?>
                    <tr>
                        <td class="text-monospace"><?= e($copy['barcode']) ?></td>
                        <td><?= status_badge($copy['status']) ?></td>
                        <td>
                            <?php if ($copy['loan_status'] === 'active'): ?>
                                <?= format_date($copy['due_date']) ?>
                                <?php if (LoanPolicy::daysLeft($copy['due_date']) < 0): ?><span class="badge badge-danger ml-1">Late</span><?php endif; ?>
                            <?php elseif ($copy['loan_status'] === 'pending'): ?>
                                Held until <?= format_date($copy['pickup_deadline']) ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-sm-table-cell small text-muted"><?= e($copy['condition_note'] ?? '-') ?></td>
                        <?php if ($currentUser && !$isReader): ?><td class="small"><?= e($copy['borrower_name'] ?? '-') ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$copies): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">The library has no copies of this book yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="mb-4">
    <h2 class="section-title h4 mb-3">More in <?= e($book['category_name']) ?></h2>
    <div class="row">
        <?php foreach ($related as $book): ?>
            <div class="col-6 col-md-3 mb-4"><?php require __DIR__ . '/includes/book_card.php'; ?></div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
