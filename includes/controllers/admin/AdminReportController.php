<?php
/**
 * AdminReportController - the reports and the CSV export (admin/reports.php).
 */
class AdminReportController extends AdminController
{
    /**
     * admin/reports.php - the reports: totals for a period, the most borrowed
     * books, the late books now, the late returns and loans per category.
     * Filters: from / to dates and category. The page can be printed or
     * exported as CSV.
     */
    public function index(): void
    {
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

        $this->render('admin/reports', compact(
            'byCategory', 'categories', 'categoryId', 'exportQuery', 'from', 'lateReturns',
            'overdue', 'summary', 'to', 'today', 'top', 'topReaders', 'pageTitle'
        ));
    }
}
