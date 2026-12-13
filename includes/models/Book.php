<?php
/**
 * Book - the catalogue (books table) and the catalogue search.
 */
class Book extends Model
{
    protected static string $table = 'books';

    public const SORTS = [
        'title'   => 'Title (A-Z)',
        'author'  => 'Author (A-Z)',
        'newest'  => 'Newest first',
        'popular' => 'Most borrowed',
    ];

    /**
     * The shared FROM part: each book with its category, its number of
     * copies, its free copies and how many times it was borrowed.
     */
    private function baseFrom(): string
    {
        return "FROM books b
                JOIN categories c ON c.id = b.category_id
                LEFT JOIN (
                    SELECT book_id,
                           SUM(status <> 'lost')      AS total_copies,
                           SUM(status = 'available')  AS available_copies
                    FROM book_copies GROUP BY book_id
                ) cp ON cp.book_id = b.id
                LEFT JOIN (
                    SELECT bc.book_id, COUNT(*) AS times_borrowed
                    FROM loans l JOIN book_copies bc ON bc.id = l.copy_id
                    WHERE l.status IN ('active','returned')
                    GROUP BY bc.book_id
                ) lc ON lc.book_id = b.id";
    }

    private function selectColumns(): string
    {
        return "b.*, c.name AS category_name,
                COALESCE(cp.total_copies, 0)     AS total_copies,
                COALESCE(cp.available_copies, 0) AS available_copies,
                COALESCE(lc.times_borrowed, 0)   AS times_borrowed";
    }

    /**
     * Catalogue search: keyword (title, author or ISBN), category,
     * availability (available / on_loan) and sort. Returns [rows, total].
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        $where  = ['1 = 1'];
        $params = [];

        $q = trim($filters['q'] ?? '');
        if ($q !== '') {
            $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.series LIKE ? OR b.isbn LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, '%' . Validator::cleanIsbn($q) . '%');
        }
        if (!empty($filters['category'])) {
            $where[] = 'b.category_id = ?';
            $params[] = (int) $filters['category'];
        }
        $availability = $filters['availability'] ?? '';
        if ($availability === 'available') {
            $where[] = 'COALESCE(cp.available_copies, 0) > 0';
        } elseif ($availability === 'on_loan') {
            $where[] = 'COALESCE(cp.available_copies, 0) = 0';
        }

        $orders = [
            'title'   => 'b.title ASC',
            'author'  => 'b.author ASC, b.title ASC',
            'newest'  => 'b.created_at DESC, b.id DESC',
            'popular' => 'times_borrowed DESC, b.title ASC',
        ];
        $order = $orders[$filters['sort'] ?? 'title'] ?? $orders['title'];

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->value('SELECT COUNT(*) ' . $this->baseFrom() . " WHERE $whereSql", $params);
        $rows  = $this->db->fetchAll(
            'SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . " WHERE $whereSql ORDER BY $order LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        return [$rows, $total];
    }

    /** One book with its category and copy numbers. */
    public function findDetailed(int $id): ?array
    {
        return $this->db->fetch('SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . ' WHERE b.id = ?', [$id]);
    }

    /**
     * The front row of the home page: the books with a featured_rank
     * (1 = first), e.g. A Song of Ice and Fire, Harry Potter, The Hobbit,
     * Dune and Silo. The librarian sets the rank in "Edit a book".
     */
    public function featured(int $limit = 40): array
    {
        return $this->db->fetchAll(
            'SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . ' WHERE b.featured_rank IS NOT NULL ORDER BY b.featured_rank, b.title LIMIT ?',
            [$limit]
        );
    }

    /** The books of one series in reading order (for the book page). */
    public function inSeries(string $series): array
    {
        return $this->db->fetchAll(
            'SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . ' WHERE b.series = ? ORDER BY b.series_no IS NULL, b.series_no, b.title',
            [$series]
        );
    }

    /** The names of the series in the catalogue (suggestions in the book form). */
    public function seriesNames(): array
    {
        return array_column($this->db->fetchAll('SELECT DISTINCT series FROM books WHERE series IS NOT NULL ORDER BY series'), 'series');
    }

    public function latest(int $limit = 4): array
    {
        return $this->db->fetchAll('SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . ' ORDER BY b.created_at DESC, b.id DESC LIMIT ?', [$limit]);
    }

    public function popular(int $limit = 4): array
    {
        return $this->db->fetchAll('SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . ' ORDER BY times_borrowed DESC, b.title ASC LIMIT ?', [$limit]);
    }

    /** Other books from the same category (for the book page). */
    public function related(int $bookId, int $categoryId, int $limit = 4): array
    {
        return $this->db->fetchAll(
            'SELECT ' . $this->selectColumns() . ' ' . $this->baseFrom() . ' WHERE b.category_id = ? AND b.id <> ? ORDER BY b.title LIMIT ?',
            [$categoryId, $bookId, $limit]
        );
    }

    /** Titles for the live search box (AJAX). */
    public function suggestions(string $q, int $limit = 8): array
    {
        $like = '%' . $q . '%';
        return $this->db->fetchAll(
            'SELECT id, title, author FROM books WHERE title LIKE ? OR author LIKE ? OR series LIKE ? ORDER BY title LIMIT ?',
            [$like, $like, $like, $limit]
        );
    }

    /** Books that have a free copy right now (for the desk loan form). */
    public function withAvailableCopies(): array
    {
        return $this->db->fetchAll(
            "SELECT b.id, b.title, COUNT(bc.id) AS available_copies
             FROM books b JOIN book_copies bc ON bc.book_id = b.id AND bc.status = 'available'
             GROUP BY b.id, b.title ORDER BY b.title"
        );
    }

    public function isbnExists(string $isbn, int $exceptId = 0): bool
    {
        return (bool) $this->db->value('SELECT COUNT(*) FROM books WHERE isbn = ? AND id <> ?', [$isbn, $exceptId]);
    }

    private function params(array $d): array
    {
        return [
            (int) $d['category_id'],
            trim($d['title']),
            trim($d['author']),
            Validator::cleanIsbn($d['isbn']),
            $this->nullIfEmpty(trim($d['publisher'] ?? '')),
            $this->nullIfEmpty($d['publish_year'] ?? '') === null ? null : (int) $d['publish_year'],
            $this->nullIfEmpty($d['pages'] ?? '') === null ? null : (int) $d['pages'],
            trim($d['language'] ?? '') !== '' ? trim($d['language']) : 'English',
            $this->nullIfEmpty(strtoupper(trim($d['shelf_location'] ?? ''))),
            $this->nullIfEmpty(trim($d['description'] ?? '')),
            $this->nullIfEmpty(trim($d['series'] ?? '')),
            $this->nullIfEmpty($d['series_no'] ?? '') === null ? null : (int) $d['series_no'],
            $this->nullIfEmpty($d['featured_rank'] ?? '') === null ? null : (int) $d['featured_rank'],
        ];
    }

    public function create(array $data, ?string $cover): int
    {
        $params = $this->params($data);
        $params[] = $cover;
        return $this->db->insert(
            'INSERT INTO books (category_id, title, author, isbn, publisher, publish_year, pages, language, shelf_location, description,
                                series, series_no, featured_rank, cover)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $params
        );
    }

    public function update(int $id, array $data, ?string $cover): void
    {
        $params = $this->params($data);
        $params[] = $cover;
        $params[] = $id;
        $this->db->execute(
            'UPDATE books SET category_id = ?, title = ?, author = ?, isbn = ?, publisher = ?, publish_year = ?, pages = ?,
                    language = ?, shelf_location = ?, description = ?, series = ?, series_no = ?, featured_rank = ?, cover = ?
             WHERE id = ?',
            $params
        );
    }

    /** A book can only be deleted if none of its copies was ever borrowed. */
    public function hasLoans(int $id): bool
    {
        return (bool) $this->db->value(
            'SELECT COUNT(*) FROM loans l JOIN book_copies bc ON bc.id = l.copy_id WHERE bc.book_id = ?',
            [$id]
        );
    }

    public function totals(): array
    {
        return $this->db->fetch(
            "SELECT (SELECT COUNT(*) FROM books) AS books,
                    (SELECT COUNT(*) FROM book_copies WHERE status <> 'lost') AS copies,
                    (SELECT COUNT(*) FROM book_copies WHERE status = 'available') AS available,
                    (SELECT COUNT(*) FROM categories) AS categories"
        );
    }
}
