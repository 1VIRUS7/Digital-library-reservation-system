<?php
/**
 * Model - the parent class of every table class (User, Book, Loan ...).
 *
 * It keeps the shared code in one place (find, count, delete), so the
 * child classes only write the queries that are special to their table.
 */
abstract class Model
{
    /** The table name, set by each child class. */
    protected static string $table = '';

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM ' . static::$table . ' WHERE id = ?', [$id]);
    }

    public function count(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM ' . static::$table);
    }

    public function deleteById(int $id): bool
    {
        return $this->db->execute('DELETE FROM ' . static::$table . ' WHERE id = ?', [$id]) > 0;
    }

    /** Turns an empty string into NULL before saving optional columns. */
    protected function nullIfEmpty($value)
    {
        return ($value === '' || $value === null) ? null : $value;
    }
}
