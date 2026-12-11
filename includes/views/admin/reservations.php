<?php
/**
 * View of admin/manage_reservations.php (controller: AdminReservationController::index()).
 * It only shows the data it gets from the controller:
 * $paginator, $q, $rows, $status, $statusTabs.
 */
?>
<h1 class="page-title mb-1">Reservations (waiting lists)</h1>
<p class="text-muted">When a copy comes back, the first reader of its list gets a booking automatically (oldest first).</p>

<ul class="nav nav-pills status-pills mb-3">
    <?php foreach ($statusTabs as $key => $label): ?>
        <li class="nav-item"><a class="nav-link<?= $status === $key ? ' active' : '' ?>" href="<?= url('admin/manage_reservations.php?status=' . $key) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
</ul>
<form method="get" class="form-inline mb-3 admin-filter">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <label class="sr-only" for="q">Search</label>
    <input type="search" id="q" name="q" class="form-control mr-2 mb-2" placeholder="Code, reader or book" value="<?= e($q) ?>">
    <button class="btn btn-outline-primary mb-2" type="submit">Search</button>
</form>

<div class="card table-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light"><tr><th>Code</th><th>Book</th><th>Reader</th><th>Joined</th><th>Status</th><th>Queue</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $res): ?>
                <tr>
                    <td class="text-monospace small"><?= e($res['code']) ?></td>
                    <td class="small"><a href="<?= url('admin/manage_copies.php?book_id=' . (int) $res['book_id']) ?>"><?= e($res['title']) ?></a>
                        <?php if ($res['status'] === 'waiting' && (int) $res['available_copies'] > 0): ?><div class="text-warning">a copy is free: set it available to serve the list</div><?php endif; ?></td>
                    <td class="small"><?= e($res['user_name']) ?><div class="text-muted"><?= e($res['user_email']) ?></div></td>
                    <td class="small"><?= format_datetime($res['created_at']) ?></td>
                    <td><?= status_badge($res['status']) ?><?= $res['loan_code'] ? '<div class="small text-muted">' . e($res['loan_code']) . '</div>' : '' ?></td>
                    <td><?= $res['status'] === 'waiting' ? '#' . (int) $res['queue_position'] : '-' ?></td>
                    <td class="text-right">
                        <?php if ($res['status'] === 'waiting'): ?>
                            <form method="post" action="<?= e(url('admin/manage_reservations.php?status=' . urlencode($status))) ?>" data-confirm="Cancel reservation <?= e($res['code']) ?>?">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No reservations found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center">
    <span class="small text-muted"><?= e($paginator->summary()) ?></span>
    <?= $paginator->render() ?>
</div>
