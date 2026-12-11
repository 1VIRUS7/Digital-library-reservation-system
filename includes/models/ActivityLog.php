<?php
/**
 * ActivityLog - the history of the library: who did what, and when.
 */
class ActivityLog extends Model
{
    protected static string $table = 'activity_log';

    public function add(?int $userId, string $action, string $details): void
    {
        $this->db->insert('INSERT INTO activity_log (user_id, action, details) VALUES (?, ?, ?)', [$userId, $action, mb_substr($details, 0, 255)]);
    }

    public function latest(int $limit = 10): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, u.name AS user_name, u.role AS user_role
             FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT ?',
            [$limit]
        );
    }
}
