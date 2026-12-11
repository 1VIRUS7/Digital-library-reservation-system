<?php
/**
 * admin/reports.php - the reports: totals for a period, the most borrowed
 * books, the late books now, the late returns and loans per category.
 * Filters: from / to dates and category. The page can be printed or
 * exported as CSV.
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireStaff();

$today = LoanPolicy::today();
$v = new Validator($_GET);
$v->date('from', 'From')->date('to', 'To');
$from = $v->value('from') !== '' && !isset($v->errors()['from']) ? $v->value('from') : $today->modify('-90 days')->format('Y-m-d');
$to   = $v->value('to') !== '' && !isset($v->errors()['to']) ? $v->value('to') : $today->format('Y-m-d');
if ($from > $to) {
    [$from, $to] = [$to, $from];
    Flash::info('The dates were swapped so that "from" comes before "to".');
}
$categoryId = query_int('category');

$report      = new Report();
$summary     = $report->summary($from, $to);
$top         = $report->mostBorrowed($from, $to, $categoryId, 10);
$overdue     = $report->overdueNow();
$lateReturns = $report->lateReturns($from, $to);
$byCategory  = $report->byCategory($from, $to);
$topReaders  = $report->topReaders($from, $to, 5);
$categories  = (new Category())->options();

// CSV export of the most borrowed books and the late books.
if (query('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="library-report-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Library report', $from, $to]);
    fputcsv($out, []);
    fputcsv($out, ['Most borrowed books']);
    fputcsv($out, ['Rank', 'Title', 'Author', 'Category', 'Times borrowed', 'Readers']);
    foreach ($top as $i => $row) {
        fputcsv($out, [$i + 1, $row['title'], $row['author'], $row['category_name'], $row['times'], $row['readers']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Late books today']);
    fputcsv($out, ['Code', 'Reader', 'Email', 'Book', 'Due date', 'Days late', 'Fine so far (' . CURRENCY . ')']);
    foreach ($overdue as $row) {
        fputcsv($out, [$row['code'], $row['user_name'], $row['user_email'], $row['title'], $row['due_date'], $row['days_late'], number_format($row['fine'], 2, '.', '')]);
    }
    fclose($out);
    exit;
}

$exportQuery = http_build_query(['from' => $from, 'to' => $to, 'category' => $categoryId ?: null, 'export' => 'csv']);

$pageTitle = 'Reports';
$adminArea = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="page-title mb-1">Reports</h1>
        <p class="text-muted mb-0">From <?= format_date($from) ?> to <?= format_date($to) ?></p>
    </div>
    <div class="no-print mt-2">
        <a href="<?= e(url('admin/reports.php?' . $exportQuery)) ?>" class="btn btn-outline-primary">Export CSV</a>
        <button type="button" class="btn btn-outline-secondary js-print ml-1">Print</button>
    </div>
</div>

<form method="get" class="card filter-card mb-4 no-print">
    <div class="card-body">
        <div class="form-row align-items-end">
            <div class="form-group col-md-3 mb-md-0">
                <label for="from" class="small font-weight-bold">From</label>
                <input type="date" id="from" name="from" class="form-control" value="<?= e($from) ?>" max="<?= e($today->format('Y-m-d')) ?>">
            </div>
            <div class="form-group col-md-3 mb-md-0">
                <label for="to" class="small font-weight-bold">To</label>
                <input type="date" id="to" name="to" class="form-control" value="<?= e($to) ?>">
            </div>
            <div class="form-group col-md-3 mb-md-0">
                <label for="category" class="small font-weight-bold">Category (most borrowed)</label>
                <select id="category" name="category" class="custom-select">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $categoryId) ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-3 mb-0">
                <button class="btn btn-primary btn-block" type="submit">Show report</button>
            </div>
        </div>
        <div class="mt-2 small">
            Quick: <a href="<?= url('admin/reports.php?from=' . $today->modify('-7 days')->format('Y-m-d')) ?>">last 7 days</a> &middot;
            <a href="<?= url('admin/reports.php?from=' . $today->modify('-30 days')->format('Y-m-d')) ?>">last 30 days</a> &middot;
            <a href="<?= url('admin/reports.php?from=' . $today->format('Y') . '-01-01') ?>">this year</a>
        </div>
    </div>
</form>

<div class="row">
    <?php
    $cards = [
        ['Books borrowed', (int) $summary['borrowed']],
        ['Books returned', (int) $summary['returned']],
        ['Late returns', (int) $summary['late_returns']],
        ['Fines recorded', money($summary['fines_total'])],
        ['Fines collected', money($summary['fines_paid'])],
        ['New reservations', (int) $summary['reservations']],
    ];
    foreach ($cards as [$label, $value]): ?>
        <div class="col-6 col-lg-2 mb-4">
            <div class="stat-tile stat-tile-sm"><span class="stat-tile-label"><?= e($label) ?></span><span class="stat-tile-value"><?= e((string) $value) ?></span></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-xl-7 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white"><h2 class="h6 mb-0">Most borrowed books</h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>#</th><th>Title</th><th>Category</th><th class="text-right">Times borrowed</th><th class="text-right">Readers</th></tr></thead>
                    <tbody>
                    <?php foreach ($top as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($row['title']) ?><div class="small text-muted"><?= e($row['author']) ?></div></td>
                            <td class="small"><?= e($row['category_name']) ?></td>
                            <td class="text-right font-weight-bold"><?= (int) $row['times'] ?></td>
                            <td class="text-right"><?= (int) $row['readers'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$top): ?><tr><td colspan="5" class="text-center text-muted py-3">No loans in this period.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white"><h2 class="h6 mb-0">Loans per category</h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>Category</th><th class="text-right">Loans</th><th class="text-right">Readers</th></tr></thead>
                    <tbody>
                    <?php foreach ($byCategory as $row): ?>
                        <tr><td><?= e($row['name']) ?></td><td class="text-right font-weight-bold"><?= (int) $row['loans'] ?></td><td class="text-right"><?= (int) $row['readers'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">Late books today (<?= count($overdue) ?>)</h2>
        <span class="small text-muted">Fine so far = days late &times; <?= money(FINE_PER_DAY) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="thead-light"><tr><th>Code</th><th>Reader</th><th>Contact</th><th>Book</th><th>Due date</th><th class="text-right">Days late</th><th class="text-right">Fine so far</th></tr></thead>
            <tbody>
            <?php $sumFine = 0; foreach ($overdue as $row): $sumFine += $row['fine']; ?>
                <tr class="row-late">
                    <td class="text-monospace small"><?= e($row['code']) ?></td>
                    <td><?= e($row['user_name']) ?></td>
                    <td class="small"><?= e($row['user_email']) ?><?= $row['phone'] ? '<br>' . e($row['phone']) : '' ?></td>
                    <td class="small"><?= e($row['title']) ?> <span class="text-muted text-monospace">(<?= e($row['barcode']) ?>)</span></td>
                    <td class="small"><?= format_date($row['due_date']) ?></td>
                    <td class="text-right"><span class="badge badge-danger"><?= (int) $row['days_late'] ?></span></td>
                    <td class="text-right font-weight-bold"><?= money($row['fine']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$overdue): ?><tr><td colspan="7" class="text-center text-muted py-3">No late books today.</td></tr><?php endif; ?>
            </tbody>
            <?php if ($overdue): ?><tfoot><tr><th colspan="6" class="text-right">Total if returned today</th><th class="text-right"><?= money($sumFine) ?></th></tr></tfoot><?php endif; ?>
        </table>
    </div>
</div>

<div class="row">
    <div class="col-xl-7 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white"><h2 class="h6 mb-0">Late returns in the period</h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>Code</th><th>Reader</th><th>Book</th><th>Due</th><th>Returned</th><th class="text-right">Days</th><th class="text-right">Fine</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($lateReturns as $row): ?>
                        <tr>
                            <td class="text-monospace small"><?= e($row['code']) ?></td>
                            <td class="small"><?= e($row['user_name']) ?></td>
                            <td class="small"><?= e(mb_strimwidth($row['title'], 0, 30, '...')) ?></td>
                            <td class="small"><?= format_date($row['due_date']) ?></td>
                            <td class="small"><?= format_date($row['returned_at']) ?></td>
                            <td class="text-right"><?= (int) $row['days_late'] ?></td>
                            <td class="text-right"><?= money($row['amount']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$lateReturns): ?><tr><td colspan="8" class="text-center text-muted py-3">No late returns in this period.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white"><h2 class="h6 mb-0">Most active readers</h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>Reader</th><th class="text-right">Loans</th><th class="text-right">Returned late</th></tr></thead>
                    <tbody>
                    <?php foreach ($topReaders as $row): ?>
                        <tr><td><?= e($row['name']) ?><div class="small text-muted"><?= e($row['email']) ?></div></td><td class="text-right font-weight-bold"><?= (int) $row['loans'] ?></td><td class="text-right"><?= (int) $row['late'] ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$topReaders): ?><tr><td colspan="3" class="text-center text-muted py-3">No loans in this period.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<p class="small text-muted">Unpaid fines in total today: <strong><?= money($summary['unpaid_now']) ?></strong> &middot; late books today: <strong><?= (int) $summary['overdue_now'] ?></strong></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
