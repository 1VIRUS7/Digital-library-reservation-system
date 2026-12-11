<?php
/**
 * Reservation - the waiting list (reservations table).
 * A reader joins it when a book has no free copy. When a copy comes
 * back, the first reader in the list gets a booking automatically.
 */
class Reservation extends Model
{
    protected static string $table = 'reservations';

    public const STATUSES = ['waiting', 'fulfilled', 'cancelled'];

    private const SELECT = "SELECT r.*, b.title, b.author, b.cover, u.name AS user_name, u.email AS user_email,
                                   l.code AS loan_code,
                                   (SELECT COUNT(*) FROM reservations q
                                     WHERE q.book_id = r.book_id AND q.status = 'waiting'
                                       AND (q.created_at < r.created_at OR (q.created_at = r.created_at AND q.id <= r.id))) AS queue_position,
                                   (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = r.book_id AND bc.status = 'available') AS available_copies
                            FROM reservations r
                            JOIN books b ON b.id = r.book_id
                            JOIN users u ON u.id = r.user_id
                            LEFT JOIN loans l ON l.id = r.loan_id";

    public function findDetailed(int $id): ?array
    {
        return $this->db->fetch(self::SELECT . ' WHERE r.id = ?', [$id]);
    }

    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(self::SELECT . " WHERE r.user_id = ? ORDER BY FIELD(r.status, 'waiting', 'fulfilled', 'cancelled'), r.created_at DESC", [$userId]);
    }

    /** Librarian list. Returns [rows, total]. */
    public function search(string $status, string $q, int $limit, int $offset): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(r.code LIKE ? OR u.name LIKE ? OR b.title LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->value(
            "SELECT COUNT(*) FROM reservations r JOIN books b ON b.id = r.book_id JOIN users u ON u.id = r.user_id WHERE $whereSql",
            $params
        );
        $rows = $this->db->fetchAll(
            self::SELECT . " WHERE $whereSql ORDER BY FIELD(r.status, 'waiting', 'fulfilled', 'cancelled'), r.book_id, r.created_at ASC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        return [$rows, $total];
    }

    public function create(int $userId, int $bookId): int
    {
        $id = $this->db->insert("INSERT INTO reservations (user_id, book_id, status) VALUES (?, ?, 'waiting')", [$userId, $bookId]);
        $this->db->execute('UPDATE reservations SET code = ? WHERE id = ?', [sprintf('RS-%06d', $id), $id]);
        return $id;
    }

    /** The first reader in the queue for a book, locked for the update. */
    public function firstWaiting(int $bookId): ?array
    {
        return $this->db->fetch(
            "SELECT r.*, u.name AS user_name FROM reservations r JOIN users u ON u.id = r.user_id
             WHERE r.book_id = ? AND r.status = 'waiting' AND u.status = 'active'
             ORDER BY r.created_at ASC, r.id ASC LIMIT 1 FOR UPDATE",
            [$bookId]
        );
    }

    public function markFulfilled(int $id, int $loanId): void
    {
        $this->db->execute("UPDATE reservations SET status = 'fulfilled', loan_id = ? WHERE id = ?", [$loanId, $id]);
    }

    public function markCancelled(int $id): bool
    {
        return $this->db->execute("UPDATE reservations SET status = 'cancelled' WHERE id = ? AND status = 'waiting'", [$id]) === 1;
    }

    public function waitingCount(int $bookId): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'waiting'", [$bookId]);
    }

    public function userWaitingFor(int $userId, int $bookId): ?array
    {
        return $this->db->fetch("SELECT * FROM reservations WHERE user_id = ? AND book_id = ? AND status = 'waiting'", [$userId, $bookId]);
    }

    public function userWaitingCount(int $userId): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'waiting'", [$userId]);
    }

    public function totalWaiting(): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM reservations WHERE status = 'waiting'");
    }
}
