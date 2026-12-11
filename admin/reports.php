<?php
/**
 * admin/reports.php - the reports: totals for a period, the most borrowed
 * books, the late books now, the late returns and loans per category.
 * Filters: from / to dates and category. The page can be printed or
 * exported as CSV.
 *
 * MVC: this file is only the address (URL) of the page. The work is done by
 * AdminReportController::index() (controller) with the models in includes/models/,
 * and the HTML is in includes/views/admin/reports.php (view).
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminReportController())->index();
