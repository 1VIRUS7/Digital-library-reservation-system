<?php
/**
 * Fine - the fines table. A fine is created by Circulation::returnLoan()
 * when a book comes back late. Paying is simulated: the librarian marks
 * the fine as paid at the desk (no payment gateway).
 */
class Fine extends Model
{
    protected static string $table = 'fines';

    public const STATUSES = ['unpaid', 'paid', 'waived'];

    private const SELECT = "SELECT f.*, l.code AS loan_code, l.due_date, l.returned_at, b.title,
                                   u.name AS user_name, u.email AS user_email
                            FROM fines f
                            JOIN loans l ON l.id = f.loan_id
                            JOIN book_copies bc ON bc.id = l.copy_id
                            JOIN books b ON b.id = bc.book_id
                            JOIN users u ON u.id = f.user_id";

    public function create(int $loanId, int $userId, int $daysLate, float $amount): int
    {
        return $this->db->insert(
            "INSERT INTO fines (loan_id, user_id, days_late, amount, status) VALUES (?, ?, ?, ?, 'unpaid')",
            [$loanId, $userId, $daysLate, number_format($amount, 2, '.', '')]
        );
    }

    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(self::SELECT . " WHERE f.user_id = ? ORDER BY FIELD(f.status, 'unpaid', 'paid', 'waived'), f.created_at DESC", [$userId]);
    }

    public function unpaidTotal(int $userId): float
    {
        return (float) $this->db->value("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE user_id = ? AND status = 'unpaid'", [$userId]);
    }

    /** Returns [rows, total]. */
    public function search(string $status, string $q, int $limit, int $offset): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'f.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR l.code LIKE ? OR b.title LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->value(
            "SELECT COUNT(*) FROM fines f JOIN loans l ON l.id = f.loan_id JOIN book_copies bc ON bc.id = l.copy_id
             JOIN books b ON b.id = bc.book_id JOIN users u ON u.id = f.user_id WHERE $whereSql",
            $params
        );
        $rows = $this->db->fetchAll(
            self::SELECT . " WHERE $whereSql ORDER BY FIELD(f.status, 'unpaid', 'paid', 'waived'), f.created_at DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        return [$rows, $total];
    }

    /** Marks an unpaid fine as paid or waived. */
    public function settle(int $id, string $status): bool
    {
        if (!in_array($status, ['paid', 'waived'], true)) {
            return false;
        }
        return $this->db->execute("UPDATE fines SET status = ?, paid_at = NOW() WHERE id = ? AND status = 'unpaid'", [$status, $id]) === 1;
    }

    public function totals(): array
    {
        return $this->db->fetch(
            "SELECT COALESCE(SUM(CASE WHEN status = 'unpaid' THEN amount END), 0) AS unpaid,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount END), 0)   AS paid,
                    COALESCE(SUM(CASE WHEN status = 'waived' THEN amount END), 0) AS waived,
                    COUNT(*) AS fines
             FROM fines"
        ) ?: ['unpaid' => 0, 'paid' => 0, 'waived' => 0, 'fines' => 0];
    }
}
