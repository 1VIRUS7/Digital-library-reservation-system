<?php
/**
 * Message - the contact form messages (messages table).
 */
class Message extends Model
{
    protected static string $table = 'messages';

    public function create(array $data, ?int $userId): int
    {
        return $this->db->insert(
            'INSERT INTO messages (user_id, name, email, subject, body) VALUES (?, ?, ?, ?, ?)',
            [$userId, trim($data['name']), mb_strtolower(trim($data['email'])), trim($data['subject']), trim($data['body'])]
        );
    }

    /** Returns [rows, total]. $filter: '' (all) or 'unread'. */
    public function search(string $filter, int $limit, int $offset): array
    {
        $where = $filter === 'unread' ? 'WHERE is_read = 0' : '';
        $total = (int) $this->db->value("SELECT COUNT(*) FROM messages $where");
        $rows  = $this->db->fetchAll("SELECT * FROM messages $where ORDER BY is_read ASC, created_at DESC LIMIT ? OFFSET ?", [$limit, $offset]);
        return [$rows, $total];
    }

    public function setRead(int $id, bool $read): void
    {
        $this->db->execute('UPDATE messages SET is_read = ? WHERE id = ?', [$read ? 1 : 0, $id]);
    }

    public function unreadCount(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    }
}
