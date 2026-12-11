<?php
/**
 * partials/admin_nav.php - the side menu of the librarian / admin panel.
 * $navCounts (the numbers in the badges) comes from Report::panelCounts(),
 * given by AdminController.
 */
$adminLinks = [
    ['admin/index.php', 'Dashboard', null, null],
    ['admin/manage_books.php', 'Books', null, null],
    ['admin/manage_categories.php', 'Categories', null, null],
    ['admin/manage_loans.php', 'Loans', (int) $navCounts['pending'] + (int) $navCounts['overdue'], 'warning'],
    ['admin/manage_reservations.php', 'Reservations', (int) $navCounts['waiting'], 'info'],
    ['admin/manage_fines.php', 'Fines', (int) $navCounts['unpaid'], 'danger'],
    ['admin/messages.php', 'Messages', (int) $navCounts['unread'], 'primary'],
    ['admin/reports.php', 'Reports', null, null],
];
if (Auth::isAdmin()) {
    array_splice($adminLinks, 7, 0, [['admin/manage_users.php', 'Users', null, null]]);
}
?>
<div class="admin-menu">
    <div class="small text-uppercase text-muted font-weight-bold mb-2 px-3">
        <?= Auth::isAdmin() ? 'Admin panel' : 'Librarian panel' ?>
    </div>
    <nav class="nav flex-column nav-pills">
        <?php foreach ($adminLinks as [$file, $label, $count, $color]): ?>
            <a class="nav-link d-flex justify-content-between align-items-center<?= nav_active($file) ?><?= $file === 'admin/manage_books.php' ? nav_active('admin/manage_copies.php') : '' ?>"
               href="<?= url($file) ?>">
                <span><?= e($label) ?></span>
                <?php if ($count): ?><span class="badge badge-pill badge-<?= e($color) ?>"><?= (int) $count ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
</div>
