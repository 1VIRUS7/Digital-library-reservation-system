<?php
/**
 * borrow.php?id= - the booking form.
 *  - a copy is free   -> choose the loan period and book it for pickup
 *  - no copy is free  -> join the waiting list (reservation)
 * The rules and the double-booking check are in the Circulation class.
 */
require_once __DIR__ . '/includes/init.php';
Auth::requireLogin();

$id   = query_int('id');
$book = $id > 0 ? (new Book())->findDetailed($id) : null;
if (!$book) {
    abort(404, 'This book does not exist.');
}

$circulation = new Circulation();
$userId      = (int) $currentUser['id'];
$available   = (int) $book['available_copies'];
$mode        = $available > 0 ? 'borrow' : 'reserve';
$errors      = [];

if (is_post()) {
    Csrf::check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'borrow') {
            $v = new Validator($_POST);
            $v->required('loan_days', 'Loan period')->in('loan_days', LOAN_PERIODS, 'loan period');
            if ($v->fails()) {
                $errors = $v->errors();
            } else {
                $loanId = $circulation->borrow($userId, $id, (int) $v->value('loan_days'));
                Flash::success('Your booking is confirmed. Pick the book up within ' . PICKUP_DAYS . ' days.');
                redirect('confirmation.php?loan=' . $loanId);
            }
        } elseif ($action === 'reserve') {
            $resId = $circulation->reserve($userId, $id);
            Flash::success('You joined the waiting list.');
            redirect('confirmation.php?reservation=' . $resId);
        } else {
            $errors['form'] = 'Unknown action.';
        }
    } catch (LibraryException $e) {
        $errors['form'] = $e->getMessage();
        // The availability may have changed while the user was on the page.
        $book      = (new Book())->findDetailed($id);
        $available = (int) $book['available_copies'];
        $mode      = $available > 0 ? 'borrow' : 'reserve';
    }
}

$blocker     = $mode === 'borrow' ? $circulation->borrowBlocker($userId, $id) : $circulation->reserveBlocker($userId, $id);
$waiting     = (new Reservation())->waitingCount($id);
$chosenDays  = (int) old('loan_days', (string) DEFAULT_LOAN_DAYS);

$pageTitle = $mode === 'borrow' ? 'Borrow a book' : 'Reserve a book';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb bg-transparent px-0">
        <li class="breadcrumb-item"><a href="<?= url('list.php') ?>">Catalogue</a></li>
        <li class="breadcrumb-item"><a href="<?= url('details.php?id=' . $id) ?>"><?= e($book['title']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= $mode === 'borrow' ? 'Borrow' : 'Reserve' ?></li>
    </ol>
</nav>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card form-card">
            <div class="card-body p-4">
                <div class="media mb-4">
                    <?= book_cover($book, 'sm') ?>
                    <div class="media-body ml-3">
                        <h1 class="h4 mb-1"><?= $mode === 'borrow' ? 'Borrow' : 'Reserve' ?>: <?= e($book['title']) ?></h1>
                        <div class="text-muted mb-2"><?= e($book['author']) ?></div>
                        <?php if ($mode === 'borrow'): ?>
                            <span class="badge badge-success"><?= $available ?> of <?= (int) $book['total_copies'] ?> copies available</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">No free copy</span>
                            <span class="badge badge-info"><?= plural($waiting, 'reader') ?> waiting</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (isset($errors['form'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
                <?php endif; ?>

                <?php if ($blocker): ?>
                    <div class="alert alert-warning" role="alert">
                        <strong>You cannot <?= $mode === 'borrow' ? 'borrow' : 'reserve' ?> this book now.</strong><br><?= e($blocker) ?>
                    </div>
                    <a href="<?= url('details.php?id=' . $id) ?>" class="btn btn-outline-secondary">Back to the book</a>
                    <a href="<?= url('my.php') ?>" class="btn btn-primary ml-2">Open my loans</a>

                <?php elseif ($mode === 'borrow'): ?>
                    <form method="post" action="<?= url('borrow.php?id=' . $id) ?>" class="needs-validation" novalidate>
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="borrow">
                        <fieldset class="form-group">
                            <legend class="h6">How long do you need the book?</legend>
                            <div class="period-options" role="radiogroup">
                                <?php foreach (LOAN_PERIODS as $days): ?>
                                    <label class="period-option">
                                        <input type="radio" name="loan_days" value="<?= $days ?>" required
                                               data-due="<?= e(LoanPolicy::dueDateFor($days)) ?>"<?= $days === $chosenDays ? ' checked' : '' ?>>
                                        <span class="period-box">
                                            <span class="period-days"><?= $days ?></span> days
                                            <span class="d-block small text-muted">return by <?= format_date(LoanPolicy::dueDateFor($days), 'D d M') ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?= isset($errors['loan_days']) ? '<div class="text-danger small mt-1">' . e($errors['loan_days']) . '</div>' : '' ?>
                        </fieldset>

                        <div class="summary-box mb-4">
                            <div class="row text-center">
                                <div class="col-sm-4 mb-2 mb-sm-0"><div class="small text-muted">Pick up before</div><strong><?= format_date(LoanPolicy::pickupDeadline(), 'D d M Y') ?></strong></div>
                                <div class="col-sm-4 mb-2 mb-sm-0"><div class="small text-muted">Return date</div><strong id="due-preview"><?= format_date(LoanPolicy::dueDateFor($chosenDays), 'D d M Y') ?></strong></div>
                                <div class="col-sm-4"><div class="small text-muted">Late fine</div><strong><?= money(FINE_PER_DAY) ?> / day</strong></div>
                            </div>
                        </div>

                        <ul class="small text-muted mb-4">
                            <li>A copy is held for you at the desk for <?= PICKUP_DAYS ?> days. After that the booking is cancelled automatically.</li>
                            <li>The return date is counted again from the day you pick the book up.</li>
                            <li>You can renew once for <?= RENEW_DAYS ?> more days if nobody is waiting for the book.</li>
                        </ul>

                        <button type="submit" class="btn btn-primary btn-lg">Confirm booking</button>
                        <a href="<?= url('details.php?id=' . $id) ?>" class="btn btn-link">Cancel</a>
                    </form>

                <?php else: ?>
                    <form method="post" action="<?= url('borrow.php?id=' . $id) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="reserve">
                        <p>All copies of this book are on loan or booked. Join the waiting list and you will be
                            <strong>number <?= $waiting + 1 ?></strong> in the queue.</p>
                        <ul class="small text-muted mb-4">
                            <li>When a copy comes back, the system books it for the first reader in the list.</li>
                            <li>You will see it in "My loans" as <em>Waiting for pickup</em>, with <?= PICKUP_DAYS ?> days to collect it.</li>
                            <li>You can leave the waiting list at any time.</li>
                        </ul>
                        <button type="submit" class="btn btn-accent btn-lg">Join the waiting list</button>
                        <a href="<?= url('details.php?id=' . $id) ?>" class="btn btn-link">Cancel</a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
