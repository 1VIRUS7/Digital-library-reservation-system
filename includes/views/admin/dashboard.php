<?php
/**
 * View of admin/index.php (controller: AdminDashboardController::index()).
 * It only shows the data it gets from the controller:
 * $activity, $overdue, $pending, $tiles.
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
    <div>
        <h1 class="page-title mb-1">Dashboard</h1>
        <p class="text-muted mb-0"><?= e(format_date(date('Y-m-d'), 'l d F Y')) ?> &middot; hello, <?= e($currentUser['name']) ?></p>
    </div>
    <div class="mt-2">
        <a href="<?= url('admin/manage_loans.php#desk-loan') ?>" class="btn btn-primary">New loan at the desk</a>
        <a href="<?= url('admin/manage_books.php?action=add') ?>" class="btn btn-outline-primary ml-1">Add a book</a>
    </div>
</div>

<div class="row">
    <?php foreach ($tiles as [$label, $value, $hint, $link, $class]): ?>
        <div class="col-sm-6 col-xl-3 mb-4">
            <a href="<?= url($link) ?>" class="stat-tile <?= e($class) ?>">
                <span class="stat-tile-label"><?= e($label) ?></span>
                <span class="stat-tile-value"><?= e((string) $value) ?></span>
                <span class="stat-tile-hint"><?= e($hint) ?></span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-xl-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 mb-0">Waiting for pickup</h2>
                <a href="<?= url('admin/manage_loans.php?status=pending') ?>" class="small">All bookings</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>Code</th><th>Reader</th><th>Book</th><th>Pick up by</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($pending as $loan): ?>
                        <tr>
                            <td class="text-monospace small"><?= e($loan['code']) ?></td>
                            <td class="small"><?= e($loan['user_name']) ?></td>
                            <td class="small"><?= e(mb_strimwidth($loan['title'], 0, 34, '...')) ?></td>
                            <td class="small"><?= format_date($loan['pickup_deadline']) ?></td>
                            <td class="text-right">
                                <form method="post" action="<?= url('admin/manage_loans.php') ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="issue">
                                    <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                    <button class="btn btn-sm btn-primary" type="submit">Hand over</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$pending): ?><tr><td colspan="5" class="text-center text-muted py-3">No bookings waiting.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 mb-0">Late books</h2>
                <a href="<?= url('admin/manage_loans.php?status=overdue') ?>" class="small">All late books</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>Code</th><th>Reader</th><th>Book</th><th>Days late</th><th>Fine so far</th></tr></thead>
                    <tbody>
                    <?php foreach ($overdue as $loan): $late = LoanPolicy::daysLate($loan['due_date']); ?>
                        <tr>
                            <td class="text-monospace small"><?= e($loan['code']) ?></td>
                            <td class="small"><?= e($loan['user_name']) ?></td>
                            <td class="small"><?= e(mb_strimwidth($loan['title'], 0, 34, '...')) ?></td>
                            <td><span class="badge badge-danger"><?= $late ?> days</span></td>
                            <td class="small"><?= money(LoanPolicy::fineFor($late)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$overdue): ?><tr><td colspan="5" class="text-center text-muted py-3">No late books. Everything is on time.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Latest movement in the library</h2></div>
    <ul class="list-group list-group-flush activity-list">
        <?php foreach ($activity as $item): ?>
            <li class="list-group-item d-flex flex-wrap justify-content-between">
                <span>
                    <span class="badge badge-light border text-uppercase mr-2"><?= e($item['action']) ?></span>
                    <?= e($item['details']) ?>
                    <span class="text-muted small">&middot; <?= e($item['user_name'] ?? 'System') ?></span>
                </span>
                <span class="small text-muted"><?= format_datetime($item['created_at']) ?></span>
            </li>
        <?php endforeach; ?>
        <?php if (!$activity): ?><li class="list-group-item text-muted">Nothing happened yet.</li><?php endif; ?>
    </ul>
</div>
