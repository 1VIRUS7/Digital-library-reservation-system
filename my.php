<?php
/**
 * my.php - "My account": my loans with colours (on time / close / late),
 * my reservations, my fines and my profile.
 * The delay and the fine are calculated by LoanPolicy.
 */
require_once __DIR__ . '/includes/init.php';
Auth::requireLogin();

$userId      = (int) $currentUser['id'];
$tabs        = ['loans' => 'My loans', 'reservations' => 'Reservations', 'fines' => 'Fines', 'profile' => 'Profile'];
$tab         = array_key_exists(query('tab'), $tabs) ? query('tab') : 'loans';
$circulation = new Circulation();
$userModel   = new User();
$errors      = [];

if (is_post()) {
    Csrf::check();
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'renew':
                $newDue = $circulation->renew(post_int('loan_id'), $userId);
                Flash::success('Renewed. The new return date is ' . format_date($newDue, 'l d M Y') . '.');
                redirect('my.php?tab=loans');
                break;
            case 'cancel_loan':
                $circulation->cancelLoan(post_int('loan_id'), $userId, null, 'cancelled by the reader');
                Flash::success('Your booking was cancelled and the copy went back to the shelf.');
                redirect('my.php?tab=loans');
                break;
            case 'cancel_reservation':
                $circulation->cancelReservation(post_int('reservation_id'), $userId);
                Flash::success('You left the waiting list.');
                redirect('my.php?tab=reservations');
                break;
            case 'profile':
                $tab = 'profile';
                $v = new Validator($_POST);
                $v->required('name', 'Full name')->minLength('name', 3, 'Full name')->maxLength('name', 100, 'Full name')
                  ->phone('phone')->maxLength('student_no', 20, 'Student number');
                if ($v->value('student_no') !== '') {
                    $v->check((bool) preg_match('/^[0-9]{5,20}$/', $v->value('student_no')), 'student_no', 'Student number must contain digits only.');
                }
                if (!$v->fails()) {
                    $userModel->updateProfile($userId, ['name' => $v->value('name'), 'phone' => $v->value('phone'), 'student_no' => $v->value('student_no')]);
                    Flash::success('Your profile was saved.');
                    redirect('my.php?tab=profile');
                }
                $errors = $v->errors();
                break;
            case 'password':
                $tab = 'profile';
                $v = new Validator($_POST);
                $v->required('current_password', 'Current password')
                  ->required('new_password', 'New password')->password('new_password', 'New password')
                  ->required('new_password_confirm', 'Confirmation')->matches('new_password_confirm', 'new_password', 'Confirmation');
                if (!$v->fails() && !$userModel->checkPassword($userId, (string) $_POST['current_password'])) {
                    $v->addError('current_password', 'The current password is wrong.');
                }
                if (!$v->fails()) {
                    $userModel->changePassword($userId, (string) $_POST['new_password']);
                    Flash::success('Your password was changed.');
                    redirect('my.php?tab=profile');
                }
                $errors = $v->errors();
                break;
            default:
                Flash::error('Unknown action.');
                redirect('my.php');
        }
    } catch (LibraryException $e) {
        Flash::error($e->getMessage());
        redirect('my.php?tab=' . ($action === 'cancel_reservation' ? 'reservations' : 'loans'));
    }
}

$loanModel    = new Loan();
$current      = $loanModel->forUser($userId, true);
$history      = $loanModel->forUser($userId, false);
$reservations = (new Reservation())->forUser($userId);
$fines        = (new Fine())->forUser($userId);
$unpaid       = (new Fine())->unpaidTotal($userId);
$user         = $userModel->find($userId);

// Work out the colour, the delay and the fine so far for every active loan.
$lateCount = 0;
$lateFine  = 0.0;
foreach ($current as &$loan) {
    $loan['due'] = $loan['status'] === 'active' ? LoanPolicy::describe($loan['due_date']) : null;
    if ($loan['due'] && $loan['due']['state'] === LoanPolicy::LATE) {
        $lateCount++;
        $lateFine += $loan['due']['fine'];
    }
}
unset($loan);
$waitingCount = count(array_filter($reservations, function ($r) { return $r['status'] === 'waiting'; }));

$pageTitle = $tabs[$tab];
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        <h1 class="page-title mb-1">My account</h1>
        <p class="text-muted mb-0"><?= e($user['name']) ?> &middot; <?= e($user['email']) ?><?= $user['student_no'] ? ' &middot; Student no. ' . e($user['student_no']) : '' ?></p>
    </div>
    <a href="<?= url('list.php') ?>" class="btn btn-primary mt-2">Find a book</a>
</div>

<div class="row mb-4">
    <div class="col-6 col-md-3 mb-3"><div class="mini-stat"><div class="mini-stat-number"><?= count($current) ?> <small>/ <?= MAX_ACTIVE_LOANS ?></small></div><div class="mini-stat-label">Books booked or borrowed</div></div></div>
    <div class="col-6 col-md-3 mb-3"><div class="mini-stat <?= $lateCount ? 'mini-stat-danger' : '' ?>"><div class="mini-stat-number"><?= $lateCount ?></div><div class="mini-stat-label">Late books</div></div></div>
    <div class="col-6 col-md-3 mb-3"><div class="mini-stat"><div class="mini-stat-number"><?= $waitingCount ?></div><div class="mini-stat-label">On waiting lists</div></div></div>
    <div class="col-6 col-md-3 mb-3"><div class="mini-stat <?= $unpaid > 0 ? 'mini-stat-warning' : '' ?>"><div class="mini-stat-number"><?= number_format($unpaid, 2) ?></div><div class="mini-stat-label">Unpaid fines (<?= CURRENCY ?>)</div></div></div>
</div>

<?php if ($lateCount): ?>
    <div class="alert alert-danger" role="alert">
        <strong>You have <?= plural($lateCount, 'late book') ?>.</strong>
        The fine so far is <?= money($lateFine) ?> and it grows by <?= money(FINE_PER_DAY) ?> every day. Please return <?= $lateCount === 1 ? 'it' : 'them' ?> to the library as soon as possible.
    </div>
<?php endif; ?>

<ul class="nav nav-tabs mb-4" role="tablist">
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link<?= $tab === $key ? ' active' : '' ?>" href="<?= url('my.php?tab=' . $key) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
                <?= e($label) ?>
                <?php if ($key === 'loans' && $lateCount): ?><span class="badge badge-danger ml-1"><?= $lateCount ?></span><?php endif; ?>
                <?php if ($key === 'fines' && $unpaid > 0): ?><span class="badge badge-warning ml-1">!</span><?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($tab === 'loans'): ?>
    <div class="d-flex flex-wrap align-items-center mb-3 legend small">
        <span class="mr-3 font-weight-bold">Colours:</span>
        <span class="legend-item legend-on_time">On time (more than <?= DUE_SOON_DAYS ?> days left)</span>
        <span class="legend-item legend-close">Close (<?= DUE_SOON_DAYS ?> days or less)</span>
        <span class="legend-item legend-late">Late (fine <?= money(FINE_PER_DAY) ?>/day)</span>
    </div>

    <?php if (!$current): ?>
        <div class="card empty-state mb-4"><div class="card-body text-center py-5">
            <h2 class="h5">You have no books at the moment</h2>
            <p class="text-muted">Search the catalogue and book a copy online.</p>
            <a href="<?= url('list.php') ?>" class="btn btn-primary">Search the catalogue</a>
        </div></div>
    <?php else: ?>
        <div class="loan-list mb-5">
            <?php foreach ($current as $loan): $state = $loan['due']['state'] ?? 'pending'; ?>
                <div class="card loan-card loan-<?= e($state) ?> mb-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-auto"><?= book_cover(['id' => $loan['book_id'], 'title' => $loan['title'], 'cover' => $loan['cover']], 'xs') ?></div>
                            <div class="col">
                                <div class="d-flex flex-wrap align-items-center mb-1">
                                    <a href="<?= url('details.php?id=' . (int) $loan['book_id']) ?>" class="font-weight-bold text-reset mr-2"><?= e($loan['title']) ?></a>
                                    <?= status_badge($loan['status']) ?>
                                </div>
                                <div class="small text-muted">
                                    <?= e($loan['code']) ?> &middot; copy <?= e($loan['barcode']) ?>
                                    <?php if ($loan['status'] === 'active'): ?>
                                        &middot; borrowed <?= format_date($loan['borrowed_at']) ?><?= $loan['renew_count'] ? ' &middot; renewed' : '' ?>
                                    <?php else: ?>
                                        &middot; booked <?= format_date($loan['created_at']) ?> &middot; pick up before <strong><?= format_date($loan['pickup_deadline']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-3 mt-2 mt-md-0">
                                <div class="small text-muted">Return date</div>
                                <div class="font-weight-bold"><?= format_date($loan['due_date'], 'D d M Y') ?></div>
                                <?php if ($loan['due']): ?>
                                    <span class="badge badge-<?= e($loan['due']['color']) ?> due-badge"><?= e($loan['due']['label']) ?>: <?= e($loan['due']['text']) ?></span>
                                    <?php if ($loan['due']['fine'] > 0): ?><div class="small text-danger mt-1">Fine so far: <?= money($loan['due']['fine']) ?></div><?php endif; ?>
                                <?php else: ?>
                                    <span class="small text-muted">counted from pickup</span>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-auto mt-2 mt-md-0 text-md-right">
                                <?php if ($loan['status'] === 'active' && (int) $loan['waiting_count'] > 0): ?>
                                    <span class="small text-muted d-inline-block" style="max-width:160px">No renewal: <?= plural((int) $loan['waiting_count'], 'reader') ?> waiting for this book</span>
                                <?php elseif ($loan['status'] === 'active' && (int) $loan['renew_count'] < MAX_RENEWALS && $loan['due']['state'] !== LoanPolicy::LATE): ?>
                                    <form method="post" action="<?= url('my.php?tab=loans') ?>" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="renew">
                                        <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Renew +<?= RENEW_DAYS ?> days</button>
                                    </form>
                                <?php elseif ($loan['status'] === 'pending'): ?>
                                    <a href="<?= url('confirmation.php?loan=' . (int) $loan['id']) ?>" class="btn btn-sm btn-outline-primary mb-1">Show code</a>
                                    <form method="post" action="<?= url('my.php?tab=loans') ?>" class="d-inline" data-confirm="Cancel this booking? The copy will go back to the shelf.">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="cancel_loan">
                                        <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger mb-1">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="h5 mb-3">History</h2>
    <div class="card table-card">
        <div class="table-responsive">
            <table class="table table-sm mb-0 text-nowrap">
                <thead class="thead-light"><tr><th>Code</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th>Fine</th></tr></thead>
                <tbody>
                <?php foreach ($history as $loan): ?>
                    <tr>
                        <td class="text-monospace small"><?= e($loan['code']) ?></td>
                        <td><?= e($loan['title']) ?></td>
                        <td class="small"><?= format_date($loan['borrowed_at']) ?></td>
                        <td class="small"><?= format_date($loan['due_date']) ?></td>
                        <td class="small"><?= format_date($loan['returned_at']) ?></td>
                        <td><?= status_badge($loan['status']) ?></td>
                        <td class="small"><?= $loan['fine_id'] ? money($loan['fine_amount']) . ' (' . e($loan['fine_status']) . ')' : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$history): ?><tr><td colspan="7" class="text-center text-muted py-3">No returned or cancelled loans yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'reservations'): ?>
    <div class="card table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="thead-light"><tr><th>Code</th><th>Book</th><th>Joined</th><th>Status</th><th>Place in queue</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $res): ?>
                    <tr>
                        <td class="text-monospace small"><?= e($res['code']) ?></td>
                        <td><a href="<?= url('details.php?id=' . (int) $res['book_id']) ?>"><?= e($res['title']) ?></a></td>
                        <td class="small"><?= format_date($res['created_at']) ?></td>
                        <td><?= status_badge($res['status']) ?><?= $res['loan_code'] ? '<div class="small text-muted">booking ' . e($res['loan_code']) . '</div>' : '' ?></td>
                        <td><?= $res['status'] === 'waiting' ? '#' . (int) $res['queue_position'] : '-' ?></td>
                        <td class="text-right">
                            <?php if ($res['status'] === 'waiting'): ?>
                                <form method="post" action="<?= url('my.php?tab=reservations') ?>" data-confirm="Leave the waiting list for this book?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="cancel_reservation">
                                    <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Leave the list</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reservations): ?><tr><td colspan="6" class="text-center text-muted py-4">You have no reservations. When all copies of a book are out, you can join its waiting list from the book page.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'fines'): ?>
    <div class="alert alert-light border small">
        A fine is created when a book comes back late: <strong>days late &times; <?= money(FINE_PER_DAY) ?></strong>.
        Fines are paid at the library desk. With more than <?= money(MAX_UNPAID_FINES) ?> unpaid you cannot borrow.
    </div>
    <div class="card table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="thead-light"><tr><th>Loan</th><th>Book</th><th>Due</th><th>Returned</th><th>Days late</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($fines as $fine): ?>
                    <tr>
                        <td class="text-monospace small"><?= e($fine['loan_code']) ?></td>
                        <td><?= e($fine['title']) ?></td>
                        <td class="small"><?= format_date($fine['due_date']) ?></td>
                        <td class="small"><?= format_date($fine['returned_at']) ?></td>
                        <td><?= (int) $fine['days_late'] ?></td>
                        <td class="font-weight-bold"><?= money($fine['amount']) ?></td>
                        <td><?= status_badge($fine['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$fines): ?><tr><td colspan="7" class="text-center text-muted py-4">No fines. Well done!</td></tr><?php endif; ?>
                </tbody>
                <?php if ($fines): ?>
                    <tfoot><tr><th colspan="5" class="text-right">Unpaid total</th><th colspan="2"><?= money($unpaid) ?></th></tr></tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

<?php else: ?>
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card form-card h-100"><div class="card-body p-4">
                <h2 class="h5 mb-3">My details</h2>
                <form method="post" action="<?= url('my.php?tab=profile') ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="form-group">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" class="form-control<?= invalid($errors, 'name') ?>" value="<?= e(old('name', $user['name'])) ?>" required minlength="3" maxlength="100">
                        <?= field_error($errors, 'name') ?: '<div class="invalid-feedback">Please enter your full name.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="email-ro">Email</label>
                        <input type="email" id="email-ro" class="form-control" value="<?= e($user['email']) ?>" readonly>
                        <small class="form-text text-muted">Ask the library to change your email.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="student_no">Student number</label>
                            <input type="text" id="student_no" name="student_no" class="form-control<?= invalid($errors, 'student_no') ?>" value="<?= e(old('student_no', $user['student_no'] ?? '')) ?>" maxlength="20" pattern="[0-9]{5,20}">
                            <?= field_error($errors, 'student_no') ?: '<div class="invalid-feedback">Digits only (5 to 20).</div>' ?>
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" class="form-control<?= invalid($errors, 'phone') ?>" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" maxlength="15" pattern="\+?[0-9 ]{7,15}">
                            <?= field_error($errors, 'phone') ?: '<div class="invalid-feedback">7 to 15 digits.</div>' ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save my details</button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card form-card h-100"><div class="card-body p-4">
                <h2 class="h5 mb-3">Change password</h2>
                <form method="post" action="<?= url('my.php?tab=profile') ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="form-group">
                        <label for="current_password">Current password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control<?= invalid($errors, 'current_password') ?>" required autocomplete="current-password">
                        <?= field_error($errors, 'current_password') ?: '<div class="invalid-feedback">Please enter your current password.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control<?= invalid($errors, 'new_password') ?>" required minlength="8" autocomplete="new-password">
                        <?= field_error($errors, 'new_password') ?: '<div class="invalid-feedback">At least 8 characters with a letter and a number.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="new_password_confirm">Confirm the new password</label>
                        <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control<?= invalid($errors, 'new_password_confirm') ?>" required data-match="#new_password" autocomplete="new-password">
                        <?= field_error($errors, 'new_password_confirm') ?: '<div class="invalid-feedback">The two passwords must match.</div>' ?>
                    </div>
                    <button type="submit" class="btn btn-outline-primary">Change password</button>
                </form>
            </div></div>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
