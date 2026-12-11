<?php
/**
 * Report - the numbers for the reports page: totals for a period,
 * the most borrowed books, the late books and the fines.
 * The period is inclusive: from 00:00 of $from to the end of $to.
 */
class Report
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** The numbers in the badges of the panel side menu (things that need the staff). */
    public function panelCounts(): array
    {
        return $this->db->fetch(
            "SELECT (SELECT COUNT(*) FROM loans WHERE status = 'pending') AS pending,
                    (SELECT COUNT(*) FROM loans WHERE status = 'active' AND due_date < ?) AS overdue,
                    (SELECT COUNT(*) FROM reservations WHERE status = 'waiting') AS waiting,
                    (SELECT COUNT(*) FROM fines WHERE status = 'unpaid') AS unpaid,
                    (SELECT COUNT(*) FROM messages WHERE is_read = 0) AS unread",
            [LoanPolicy::today()->format('Y-m-d')]
        );
    }

    private function range(string $from, string $to): array
    {
        $end = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
        return [$from . ' 00:00:00', $end . ' 00:00:00'];
    }

    public function summary(string $from, string $to): array
    {
        [$start, $end] = $this->range($from, $to);
        $today = LoanPolicy::today()->format('Y-m-d');
        return $this->db->fetch(
            "SELECT
               (SELECT COUNT(*) FROM loans WHERE borrowed_at >= ? AND borrowed_at < ?)                     AS borrowed,
               (SELECT COUNT(*) FROM loans WHERE status = 'returned' AND returned_at >= ? AND returned_at < ?) AS returned,
               (SELECT COUNT(*) FROM fines WHERE created_at >= ? AND created_at < ?)                       AS late_returns,
               (SELECT COALESCE(SUM(amount), 0) FROM fines WHERE created_at >= ? AND created_at < ?)       AS fines_total,
               (SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'paid' AND paid_at >= ? AND paid_at < ?) AS fines_paid,
               (SELECT COUNT(*) FROM reservations WHERE created_at >= ? AND created_at < ?)                AS reservations,
               (SELECT COUNT(*) FROM loans WHERE status = 'active' AND due_date < ?)                       AS overdue_now,
               (SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid')                        AS unpaid_now",
            [$start, $end, $start, $end, $start, $end, $start, $end, $start, $end, $start, $end, $today]
        );
    }

    /** Top books by number of loans that started in the period. */
    public function mostBorrowed(string $from, string $to, int $categoryId = 0, int $limit = 10): array
    {
        [$start, $end] = $this->range($from, $to);
        $params = [$start, $end];
        $categorySql = '';
        if ($categoryId > 0) {
            $categorySql = 'AND b.category_id = ?';
            $params[] = $categoryId;
        }
        $params[] = $limit;
        return $this->db->fetchAll(
            "SELECT b.id, b.title, b.author, c.name AS category_name, COUNT(l.id) AS times,
                    COUNT(DISTINCT l.user_id) AS readers
             FROM loans l
             JOIN book_copies bc ON bc.id = l.copy_id
             JOIN books b ON b.id = bc.book_id
             JOIN categories c ON c.id = b.category_id
             WHERE l.borrowed_at >= ? AND l.borrowed_at < ? $categorySql
             GROUP BY b.id, b.title, b.author, c.name
             ORDER BY times DESC, b.title ASC
             LIMIT ?",
            $params
        );
    }

    /** Books that are late right now, with the delay and the fine so far. */
    public function overdueNow(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT l.id, l.code, l.due_date, l.borrowed_at, u.name AS user_name, u.email AS user_email, u.phone,
                    b.title, bc.barcode
             FROM loans l
             JOIN users u ON u.id = l.user_id
             JOIN book_copies bc ON bc.id = l.copy_id
             JOIN books b ON b.id = bc.book_id
             WHERE l.status = 'active' AND l.due_date < ?
             ORDER BY l.due_date ASC",
            [LoanPolicy::today()->format('Y-m-d')]
        );
        foreach ($rows as &$row) {
            $row['days_late'] = LoanPolicy::daysLate($row['due_date']);
            $row['fine']      = LoanPolicy::fineFor($row['days_late']);
        }
        return $rows;
    }

    /** Books returned late in the period (each one has a fine). */
    public function lateReturns(string $from, string $to): array
    {
        [$start, $end] = $this->range($from, $to);
        return $this->db->fetchAll(
            "SELECT l.code, l.due_date, l.returned_at, u.name AS user_name, b.title, f.days_late, f.amount, f.status
             FROM fines f
             JOIN loans l ON l.id = f.loan_id
             JOIN users u ON u.id = f.user_id
             JOIN book_copies bc ON bc.id = l.copy_id
             JOIN books b ON b.id = bc.book_id
             WHERE f.created_at >= ? AND f.created_at < ?
             ORDER BY f.days_late DESC, l.returned_at DESC",
            [$start, $end]
        );
    }

    /** Number of loans per category in the period. */
    public function byCategory(string $from, string $to): array
    {
        [$start, $end] = $this->range($from, $to);
        return $this->db->fetchAll(
            "SELECT c.name, COUNT(l.id) AS loans, COUNT(DISTINCT l.user_id) AS readers
             FROM categories c
             LEFT JOIN books b ON b.category_id = c.id
             LEFT JOIN book_copies bc ON bc.book_id = b.id
             LEFT JOIN loans l ON l.copy_id = bc.id AND l.borrowed_at >= ? AND l.borrowed_at < ?
             GROUP BY c.id, c.name
             ORDER BY loans DESC, c.name ASC",
            [$start, $end]
        );
    }

    /** Readers with the most loans in the period. */
    public function topReaders(string $from, string $to, int $limit = 5): array
    {
        [$start, $end] = $this->range($from, $to);
        return $this->db->fetchAll(
            "SELECT u.name, u.email, COUNT(l.id) AS loans,
                    SUM(l.status = 'returned' AND DATE(l.returned_at) > l.due_date) AS late
             FROM loans l JOIN users u ON u.id = l.user_id
             WHERE l.borrowed_at >= ? AND l.borrowed_at < ?
             GROUP BY u.id, u.name, u.email
             ORDER BY loans DESC, u.name ASC
             LIMIT ?",
            [$start, $end, $limit]
        );
    }
}
