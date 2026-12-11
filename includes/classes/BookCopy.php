<?php
/**
 * BookCopy - the physical copies of a book (book_copies table).
 *
 *   available   - on the shelf, can be borrowed
 *   reserved    - held for a reader who booked it (waiting for pickup)
 *   on_loan     - with a reader
 *   maintenance - being repaired
 *   lost        - lost, not counted any more
 */
class BookCopy extends Model
{
    protected static string $table = 'book_copies';

    public const STATUSES = ['available', 'reserved', 'on_loan', 'maintenance', 'lost'];
    /** The statuses a librarian can set by hand (the others are set by loans). */
    public const MANUAL_STATUSES = ['available', 'maintenance', 'lost'];

    /** All copies of a book with the current loan (if any). */
    public function forBook(int $bookId): array
    {
        return $this->db->fetchAll(
            "SELECT bc.*, l.id AS loan_id, l.code AS loan_code, l.status AS loan_status, l.due_date,
                    l.pickup_deadline, u.name AS borrower_name,
                    (SELECT COUNT(*) FROM loans x WHERE x.copy_id = bc.id) AS loan_history
             FROM book_copies bc
             LEFT JOIN loans l ON l.copy_id = bc.id AND l.status IN ('pending','active')
             LEFT JOIN users u ON u.id = l.user_id
             WHERE bc.book_id = ?
             ORDER BY bc.barcode",
            [$bookId]
        );
    }

    /** Adds $count new copies and returns their ids. Barcodes look like B0007-03. */
    public function addCopies(int $bookId, int $count, string $note = ''): array
    {
        $ids = [];
        $n = (int) $this->db->value('SELECT COUNT(*) FROM book_copies WHERE book_id = ?', [$bookId]);
        for ($i = 0; $i < $count; $i++) {
            do {
                $n++;
                $barcode = sprintf('B%04d-%02d', $bookId, $n);
            } while ($this->db->value('SELECT COUNT(*) FROM book_copies WHERE barcode = ?', [$barcode]));
            $ids[] = $this->db->insert(
                "INSERT INTO book_copies (book_id, barcode, status, condition_note) VALUES (?, ?, 'available', ?)",
                [$bookId, $barcode, $note !== '' ? $note : 'New']
            );
        }
        return $ids;
    }

    /** Locks one free copy of the book inside a transaction (stops double booking). */
    public function lockAvailable(int $bookId): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM book_copies WHERE book_id = ? AND status = 'available' ORDER BY id LIMIT 1 FOR UPDATE",
            [$bookId]
        );
    }

    /** Changes the status only if the copy still has the status we expect. */
    public function changeStatus(int $copyId, string $from, string $to): bool
    {
        return $this->db->execute('UPDATE book_copies SET status = ? WHERE id = ? AND status = ?', [$to, $copyId, $from]) === 1;
    }

    public function setStatus(int $copyId, string $status): void
    {
        $this->db->execute('UPDATE book_copies SET status = ? WHERE id = ?', [$status, $copyId]);
    }

    public function updateNote(int $copyId, string $note): void
    {
        $this->db->execute('UPDATE book_copies SET condition_note = ? WHERE id = ?', [$this->nullIfEmpty(trim($note)), $copyId]);
    }

    public function hasLoans(int $copyId): bool
    {
        return (bool) $this->db->value('SELECT COUNT(*) FROM loans WHERE copy_id = ?', [$copyId]);
    }

    public function availableCount(int $bookId): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'available'", [$bookId]);
    }
}
