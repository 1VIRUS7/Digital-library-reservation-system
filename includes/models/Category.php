<?php
/**
 * Category - the categories table.
 */
class Category extends Model
{
    protected static string $table = 'categories';

    /** All categories with how many books each one has. */
    public function allWithCounts(): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, COUNT(b.id) AS book_count
             FROM categories c LEFT JOIN books b ON b.category_id = c.id
             GROUP BY c.id, c.name, c.description, c.created_at
             ORDER BY c.name'
        );
    }

    public function options(): array
    {
        return $this->db->fetchAll('SELECT id, name FROM categories ORDER BY name');
    }

    public function nameExists(string $name, int $exceptId = 0): bool
    {
        return (bool) $this->db->value('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', [trim($name), $exceptId]);
    }

    public function create(string $name, string $description): int
    {
        return $this->db->insert('INSERT INTO categories (name, description) VALUES (?, ?)', [trim($name), $this->nullIfEmpty(trim($description))]);
    }

    public function update(int $id, string $name, string $description): void
    {
        $this->db->execute('UPDATE categories SET name = ?, description = ? WHERE id = ?', [trim($name), $this->nullIfEmpty(trim($description)), $id]);
    }

    public function hasBooks(int $id): bool
    {
        return (bool) $this->db->value('SELECT COUNT(*) FROM books WHERE category_id = ?', [$id]);
    }
}
