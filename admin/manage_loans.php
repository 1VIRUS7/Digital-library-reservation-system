<?php
/**
 * admin/manage_loans.php - all the loans of the library:
 *   hand over a booked book (pending -> active), take a book back
 *   (active -> returned, the fine is calculated), cancel a booking,
 *   and lend a book directly at the desk.
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireStaff();

$circulation = new Circulation();
$loanModel   = new Loan();
$staffId     = (int) $currentUser['id'];
$statusTabs  = ['' => 'All', 'pending' => 'Waiting for pickup', 'active' => 'Borrowed', 'overdue' => 'Late', 'returned' => 'Returned', 'cancelled' => 'Cancelled'];
$status      = array_key_exists(query('status'), $statusTabs) ? query('status') : '';
$q           = mb_substr(query('q'), 0, 100);
$queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
$back        = 'admin/manage_loans.php' . ($queryString !== '' ? '?' . $queryString : '');   // keep the filters after an action
$errors      = [];

if (is_post()) {
    Csrf::check();
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'issue':
                $due = $circulation->issue(post_int('loan_id'), $staffId);
                Flash::success('Book handed over. Return date: ' . format_date($due, 'l d M Y') . '.');
                break;
            case 'return':
                $result = $circulation->returnLoan(post_int('loan_id'), $staffId);
                $msg = $result['days_late'] > 0
                    ? sprintf('Book returned %d day(s) late. A fine of %s was recorded for %s.', $result['days_late'], money($result['fine']), $result['loan']['user_name'])
                    : 'Book returned on time. No fine.';
                if ($result['next']) {
                    $msg .= ' The copy is now booked for ' . $result['next']['user_name'] . ' (next on the waiting list).';
                }
                Flash::success($msg);
                break;
            case 'cancel':
                $circulation->cancelLoan(post_int('loan_id'), null, $staffId, 'cancelled by the library');
                Flash::success('The booking was cancelled.');
                break;
            case 'desk':
                $v = new Validator($_POST);
                $v->required('user_id', 'Reader')->required('book_id', 'Book')
                  ->required('loan_days', 'Loan period')->in('loan_days', LOAN_PERIODS, 'loan period');
                if ($v->fails()) {
                    $errors = $v->errors();
                    Flash::error('Please choose the reader, the book and the loan period.');
                    break;
                }
                $loanId = $circulation->deskLoan(post_int('user_id'), post_int('book_id'), (int) $v->value('loan_days'), $staffId);
                $loan = $loanModel->findDetailed($loanId);
                Flash::success(sprintf('%s: "%s" lent to %s. Return by %s.', $loan['code'], $loan['title'], $loan['user_name'], format_date($loan['due_date'], 'l d M Y')));
                redirect('admin/manage_loans.php?status=active');
                break;
            default:
                Flash::error('Unknown action.');
        }
    } catch (LibraryException $e) {
        Flash::error($e->getMessage());
    }
    redirect($back);
}

[, $total]  = $loanModel->search($status, $q, 1, 0);
$paginator  = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
[$rows]     = $loanModel->search($status, $q, $paginator->perPage, $paginator->offset());
$readers    = (new User())->activeReaders();
$freeBooks  = (new Book())->withAvailableCopies();

$pageTitle = 'Loans';
$adminArea = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="page-title mb-0">Loans</h1>
    <button class="btn btn-primary" type="button" data-toggle="collapse" data-target="#desk-loan" aria-expanded="false" aria-controls="desk-loan">New loan at the desk</button>
</div>

<div class="collapse mb-4" id="desk-loan">
    <div class="card form-card">
        <div class="card-body">
            <h2 class="h6">Lend a book at the desk</h2>
            <p class="small text-muted">The reader is standing at the desk: the copy is booked and handed over in one step. The normal rules apply (limit of <?= MAX_ACTIVE_LOANS ?> books, no late books, fines).</p>
            <form method="post" action="<?= url('admin/manage_loans.php') ?>" class="needs-validation" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="desk">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-4">
                        <label for="user_id">Reader</label>
                        <select id="user_id" name="user_id" class="custom-select" required>
                            <option value="">Choose a reader...</option>
                            <?php foreach ($readers as $r): ?>
                                <option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?> (<?= e($r['student_no'] ?: $r['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Choose a reader.</div>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="book_id">Book (only books with a free copy)</label>
                        <select id="book_id" name="book_id" class="custom-select" required>
                            <option value="">Choose a book...</option>
                            <?php foreach ($freeBooks as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= e(mb_strimwidth($b['title'], 0, 60, '...')) ?> (<?= (int) $b['available_copies'] ?> free)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Choose a book.</div>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="loan_days">Period</label>
                        <select id="loan_days" name="loan_days" class="custom-select" required>
                            <?php foreach (LOAN_PERIODS as $days): ?>
                                <option value="<?= $days ?>"<?= selected($days, DEFAULT_LOAN_DAYS) ?>><?= $days ?> days</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <button type="submit" class="btn btn-primary btn-block">Lend</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<ul class="nav nav-pills status-pills mb-3">
    <?php foreach ($statusTabs as $key => $label): ?>
        <li class="nav-item"><a class="nav-link<?= $status === $key ? ' active' : '' ?>" href="<?= url('admin/manage_loans.php' . ($key !== '' ? '?status=' . $key : '')) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
</ul>

<form method="get" class="form-inline mb-3 admin-filter">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <label class="sr-only" for="q">Search</label>
    <input type="search" id="q" name="q" class="form-control mr-2 mb-2" placeholder="Code, reader, book or barcode" value="<?= e($q) ?>" style="min-width:280px">
    <button class="btn btn-outline-primary mb-2" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-link mb-2" href="<?= url('admin/manage_loans.php' . ($status !== '' ? '?status=' . $status : '')) ?>">Clear</a><?php endif; ?>
</form>

<div class="card table-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover mb-0 loans-table">
            <thead class="thead-light">
                <tr><th>Code</th><th>Reader</th><th>Book / copy</th><th>Status</th><th>Borrowed</th><th>Return date</th><th>Delay / fine</th><th class="text-right">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $loan):
                $due = $loan['status'] === 'active' ? LoanPolicy::describe($loan['due_date']) : null; ?>
                <tr class="<?= $due ? 'row-' . e($due['state']) : '' ?>">
                    <td class="text-monospace small"><a href="<?= url('confirmation.php?loan=' . (int) $loan['id']) ?>"><?= e($loan['code']) ?></a></td>
                    <td class="small"><?= e($loan['user_name']) ?><div class="text-muted"><?= e($loan['student_no'] ?? $loan['user_email']) ?></div></td>
                    <td class="small"><?= e(mb_strimwidth($loan['title'], 0, 40, '...')) ?><div class="text-muted text-monospace"><?= e($loan['barcode']) ?></div></td>
                    <td><?= status_badge($loan['status']) ?></td>
                    <td class="small"><?= $loan['status'] === 'pending' ? 'pick up by<br>' . format_date($loan['pickup_deadline']) : format_date($loan['borrowed_at']) ?></td>
                    <td class="small"><?= format_date($loan['due_date']) ?><?= $loan['returned_at'] ? '<div class="text-muted">back ' . format_date($loan['returned_at']) . '</div>' : '' ?></td>
                    <td class="small">
                        <?php if ($due): ?>
                            <span class="badge badge-<?= e($due['color']) ?>"><?= e($due['text']) ?></span>
                            <?php if ($due['fine'] > 0): ?><div class="text-danger"><?= money($due['fine']) ?> so far</div><?php endif; ?>
                        <?php elseif ($loan['fine_id']): ?>
                            <?= (int) $loan['fine_days'] ?> days &middot; <?= money($loan['fine_amount']) ?><div><?= status_badge($loan['fine_status']) ?></div>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td class="text-right text-nowrap">
                        <?php if ($loan['status'] === 'pending'): ?>
                            <form method="post" action="<?= e(url($back)) ?>" class="d-inline">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="issue"><input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                <button class="btn btn-sm btn-primary" type="submit">Hand over</button>
                            </form>
                            <form method="post" action="<?= e(url($back)) ?>" class="d-inline" data-confirm="Cancel booking <?= e($loan['code']) ?>?">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                            </form>
                        <?php elseif ($loan['status'] === 'active'): ?>
                            <form method="post" action="<?= e(url($back)) ?>" class="d-inline"
                                  data-confirm="Take back <?= e($loan['code']) ?> from <?= e($loan['user_name']) ?>?<?= $due['fine'] > 0 ? ' It is ' . e($due['text']) . ': a fine of ' . e(money($due['fine'])) . ' will be recorded.' : '' ?>">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="return"><input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                <button class="btn btn-sm btn-success" type="submit">Return</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No loans found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center">
    <span class="small text-muted"><?= e($paginator->summary()) ?></span>
    <?= $paginator->render() ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
