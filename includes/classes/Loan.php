<?php
/**
 * Loan - the loans table (reading and saving loans).
 * The rules of borrowing and returning are in the Circulation class.
 */
class Loan extends Model
{
    protected static string $table = 'loans';

    public const STATUSES = ['pending', 'active', 'returned', 'cancelled'];

    private const SELECT = "SELECT l.*, bc.barcode, bc.book_id, b.title, b.author, b.cover, b.shelf_location,
                                   u.name AS user_name, u.email AS user_email, u.student_no,
                                   f.id AS fine_id, f.amount AS fine_amount, f.status AS fine_status, f.days_late AS fine_days,
                                   (SELECT COUNT(*) FROM reservations r WHERE r.book_id = bc.book_id AND r.status = 'waiting') AS waiting_count
                            FROM loans l
                            JOIN book_copies bc ON bc.id = l.copy_id
                            JOIN books b ON b.id = bc.book_id
                            JOIN users u ON u.id = l.user_id
                            LEFT JOIN fines f ON f.loan_id = l.id";

    public function findDetailed(int $id): ?array
    {
        return $this->db->fetch(self::SELECT . ' WHERE l.id = ?', [$id]);
    }

    /** Locks the loan row while it is being changed (inside a transaction). */
    public function lock(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM loans WHERE id = ? FOR UPDATE', [$id]);
    }

    /** $current = true: pending + active.  false: the history (returned + cancelled). */
    public function forUser(int $userId, bool $current): array
    {
        $statuses = $current ? "('pending','active')" : "('returned','cancelled')";
        $order    = $current ? 'l.due_date ASC' : 'COALESCE(l.returned_at, l.updated_at, l.created_at) DESC';
        return $this->db->fetchAll(self::SELECT . " WHERE l.user_id = ? AND l.status IN $statuses ORDER BY $order, l.id DESC", [$userId]);
    }

    /** Librarian list. status can also be "overdue" (active and past the due date). Returns [rows, total]. */
    public function search(string $status, string $q, int $limit, int $offset): array
    {
        $where  = ['1 = 1'];
        $params = [];
        $today  = LoanPolicy::today()->format('Y-m-d');
        if ($status === 'overdue') {
            $where[] = "l.status = 'active' AND l.due_date < ?";
            $params[] = $today;
        } elseif (in_array($status, self::STATUSES, true)) {
            $where[] = 'l.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(l.code LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR b.title LIKE ? OR bc.barcode LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->value(
            "SELECT COUNT(*) FROM loans l
             JOIN book_copies bc ON bc.id = l.copy_id JOIN books b ON b.id = bc.book_id JOIN users u ON u.id = l.user_id
             WHERE $whereSql",
            $params
        );
        $rows = $this->db->fetchAll(
            self::SELECT . " WHERE $whereSql
             ORDER BY FIELD(l.status, 'pending', 'active', 'returned', 'cancelled'), l.due_date ASC, l.id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        return [$rows, $total];
    }

    /** Creates a booking waiting for pickup and gives it a code like LN-000014. */
    public function createPending(int $userId, int $copyId, int $days): int
    {
        $id = $this->db->insert(
            "INSERT INTO loans (user_id, copy_id, loan_days, status, pickup_deadline, due_date)
             VALUES (?, ?, ?, 'pending', ?, ?)",
            [$userId, $copyId, $days, LoanPolicy::pickupDeadline(), LoanPolicy::dueDateFor($days)]
        );
        $this->db->execute('UPDATE loans SET code = ? WHERE id = ?', [sprintf('LN-%06d', $id), $id]);
        return $id;
    }

    public function currentCount(int $userId): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM loans WHERE user_id = ? AND status IN ('pending','active')", [$userId]);
    }

    public function overdueCount(int $userId): int
    {
        return (int) $this->db->value(
            "SELECT COUNT(*) FROM loans WHERE user_id = ? AND status = 'active' AND due_date < ?",
            [$userId, LoanPolicy::today()->format('Y-m-d')]
        );
    }

    /** Does the reader already have this book (booked or borrowed)? */
    public function userHasBook(int $userId, int $bookId): bool
    {
        return (bool) $this->db->value(
            "SELECT COUNT(*) FROM loans l JOIN book_copies bc ON bc.id = l.copy_id
             WHERE l.user_id = ? AND bc.book_id = ? AND l.status IN ('pending','active')",
            [$userId, $bookId]
        );
    }

    /** Bookings whose pickup deadline has passed. */
    public function expiredPickups(): array
    {
        return $this->db->fetchAll(
            "SELECT id FROM loans WHERE status = 'pending' AND pickup_deadline < ?",
            [LoanPolicy::today()->format('Y-m-d')]
        );
    }

    public function overdue(int $limit = 5): array
    {
        return $this->db->fetchAll(
            self::SELECT . " WHERE l.status = 'active' AND l.due_date < ? ORDER BY l.due_date ASC LIMIT ?",
            [LoanPolicy::today()->format('Y-m-d'), $limit]
        );
    }

    public function pendingPickups(int $limit = 5): array
    {
        return $this->db->fetchAll(self::SELECT . " WHERE l.status = 'pending' ORDER BY l.pickup_deadline ASC, l.id ASC LIMIT ?", [$limit]);
    }

    public function statusCounts(): array
    {
        return $this->db->fetch(
            "SELECT SUM(status = 'pending') AS pending,
                    SUM(status = 'active') AS active,
                    SUM(status = 'active' AND due_date < ?) AS overdue,
                    SUM(status = 'returned') AS returned
             FROM loans",
            [LoanPolicy::today()->format('Y-m-d')]
        ) ?: [];
    }
}
