<?php
/**
 * admin/manage_fines.php - the fines created by late returns.
 * Payment is simulated: the librarian marks a fine as paid at the desk, or waives it.
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireStaff();

$fines      = new Fine();
$statusTabs = ['' => 'All', 'unpaid' => 'Unpaid', 'paid' => 'Paid', 'waived' => 'Waived'];
$status     = array_key_exists(query('status'), $statusTabs) ? query('status') : '';
$q          = mb_substr(query('q'), 0, 100);
$self       = 'admin/manage_fines.php?status=' . urlencode($status) . ($q !== '' ? '&q=' . urlencode($q) : '');

if (is_post()) {
    Csrf::check();
    $id     = post_int('fine_id');
    $action = $_POST['action'] ?? '';
    $fine   = $fines->find($id);
    if ($fine && in_array($action, ['paid', 'waived'], true) && $fines->settle($id, $action)) {
        (new ActivityLog())->add((int) $currentUser['id'], 'fine', sprintf('Fine #%d (%s) marked as %s', $id, money($fine['amount']), $action));
        Flash::success('The fine of ' . money($fine['amount']) . ' was marked as ' . $action . '.');
    } else {
        Flash::error('Only an unpaid fine can be changed.');
    }
    redirect($self);
}

$totals    = $fines->totals();
[, $total] = $fines->search($status, $q, 1, 0);
$paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
[$rows]    = $fines->search($status, $q, $paginator->perPage, $paginator->offset());

$pageTitle = 'Fines';
$adminArea = true;
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title mb-1">Fines</h1>
<p class="text-muted">Fine = days late &times; <?= money(FINE_PER_DAY) ?>. It is created when a late book is returned.</p>

<div class="row mb-3">
    <div class="col-sm-4 mb-3"><div class="stat-tile tile-warning"><span class="stat-tile-label">Unpaid</span><span class="stat-tile-value"><?= money($totals['unpaid']) ?></span></div></div>
    <div class="col-sm-4 mb-3"><div class="stat-tile"><span class="stat-tile-label">Collected</span><span class="stat-tile-value"><?= money($totals['paid']) ?></span></div></div>
    <div class="col-sm-4 mb-3"><div class="stat-tile"><span class="stat-tile-label">Waived</span><span class="stat-tile-value"><?= money($totals['waived']) ?></span></div></div>
</div>

<ul class="nav nav-pills status-pills mb-3">
    <?php foreach ($statusTabs as $key => $label): ?>
        <li class="nav-item"><a class="nav-link<?= $status === $key ? ' active' : '' ?>" href="<?= url('admin/manage_fines.php' . ($key !== '' ? '?status=' . $key : '')) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
</ul>
<form method="get" class="form-inline mb-3 admin-filter">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <label class="sr-only" for="q">Search</label>
    <input type="search" id="q" name="q" class="form-control mr-2 mb-2" placeholder="Reader, loan code or book" value="<?= e($q) ?>">
    <button class="btn btn-outline-primary mb-2" type="submit">Search</button>
</form>

<div class="card table-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light"><tr><th>Reader</th><th>Loan</th><th>Book</th><th>Due / returned</th><th>Days late</th><th>Amount</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $fine): ?>
                <tr>
                    <td class="small"><?= e($fine['user_name']) ?><div class="text-muted"><?= e($fine['user_email']) ?></div></td>
                    <td class="small text-monospace"><?= e($fine['loan_code']) ?></td>
                    <td class="small"><?= e(mb_strimwidth($fine['title'], 0, 40, '...')) ?></td>
                    <td class="small"><?= format_date($fine['due_date']) ?><div class="text-muted"><?= format_date($fine['returned_at']) ?></div></td>
                    <td><?= (int) $fine['days_late'] ?></td>
                    <td class="font-weight-bold"><?= money($fine['amount']) ?></td>
                    <td><?= status_badge($fine['status']) ?><?= $fine['paid_at'] ? '<div class="small text-muted">' . format_date($fine['paid_at']) . '</div>' : '' ?></td>
                    <td class="text-right text-nowrap">
                        <?php if ($fine['status'] === 'unpaid'): ?>
                            <form method="post" action="<?= e(url($self)) ?>" class="d-inline" data-confirm="Mark <?= e(money($fine['amount'])) ?> from <?= e($fine['user_name']) ?> as paid?">
                                <?= Csrf::field() ?><input type="hidden" name="fine_id" value="<?= (int) $fine['id'] ?>"><input type="hidden" name="action" value="paid">
                                <button class="btn btn-sm btn-success" type="submit">Paid</button>
                            </form>
                            <form method="post" action="<?= e(url($self)) ?>" class="d-inline" data-confirm="Waive this fine? The reader will not pay it.">
                                <?= Csrf::field() ?><input type="hidden" name="fine_id" value="<?= (int) $fine['id'] ?>"><input type="hidden" name="action" value="waived">
                                <button class="btn btn-sm btn-outline-secondary" type="submit">Waive</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No fines found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center">
    <span class="small text-muted"><?= e($paginator->summary()) ?></span>
    <?= $paginator->render() ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
