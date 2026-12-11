<?php
/**
 * User - the users table (readers, librarians, admins).
 */
class User extends Model
{
    protected static string $table = 'users';

    public const ROLES    = ['reader', 'librarian', 'admin'];
    public const STATUSES = ['active', 'blocked'];

    public function findByEmail(string $email): ?array
    {
        return $this->db->fetch('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public function emailExists(string $email, int $exceptId = 0): bool
    {
        return (bool) $this->db->value(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [mb_strtolower(trim($email)), $exceptId]
        );
    }

    /** Creates an account. The password is always stored as a hash. */
    public function create(array $data): int
    {
        return $this->db->insert(
            'INSERT INTO users (name, email, password, phone, student_no, role, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                trim($data['name']),
                mb_strtolower(trim($data['email'])),
                password_hash($data['password'], PASSWORD_DEFAULT),
                $this->nullIfEmpty(trim($data['phone'] ?? '')),
                $this->nullIfEmpty(trim($data['student_no'] ?? '')),
                $data['role'] ?? 'reader',
                $data['status'] ?? 'active',
            ]
        );
    }

    public function updateProfile(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE users SET name = ?, phone = ?, student_no = ? WHERE id = ?',
            [trim($data['name']), $this->nullIfEmpty(trim($data['phone'] ?? '')), $this->nullIfEmpty(trim($data['student_no'] ?? '')), $id]
        );
    }

    /** Used by the admin: every field including role and status. */
    public function updateByAdmin(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE users SET name = ?, email = ?, phone = ?, student_no = ?, role = ?, status = ? WHERE id = ?',
            [
                trim($data['name']),
                mb_strtolower(trim($data['email'])),
                $this->nullIfEmpty(trim($data['phone'] ?? '')),
                $this->nullIfEmpty(trim($data['student_no'] ?? '')),
                $data['role'],
                $data['status'],
                $id,
            ]
        );
        if (!empty($data['password'])) {
            $this->changePassword($id, $data['password']);
        }
    }

    public function changePassword(int $id, string $newPassword): void
    {
        $this->db->execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public function checkPassword(int $id, string $password): bool
    {
        $hash = $this->db->value('SELECT password FROM users WHERE id = ?', [$id]);
        return $hash !== null && password_verify($password, $hash);
    }

    /** Admin list with search, role filter and paging. Returns [rows, total]. */
    public function search(string $q, string $role, int $limit, int $offset): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.student_no LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($role, self::ROLES, true)) {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->value("SELECT COUNT(*) FROM users u WHERE $whereSql", $params);
        $rows = $this->db->fetchAll(
            "SELECT u.*,
                    (SELECT COUNT(*) FROM loans l WHERE l.user_id = u.id AND l.status IN ('pending','active')) AS current_loans,
                    (SELECT COALESCE(SUM(f.amount), 0) FROM fines f WHERE f.user_id = u.id AND f.status = 'unpaid') AS unpaid_fines
             FROM users u WHERE $whereSql
             ORDER BY u.created_at DESC, u.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );
        return [$rows, $total];
    }

    /** Readers for the "new loan at the desk" list. */
    public function activeReaders(): array
    {
        return $this->db->fetchAll("SELECT id, name, email, student_no FROM users WHERE role = 'reader' AND status = 'active' ORDER BY name");
    }

    public function hasLoans(int $id): bool
    {
        return (bool) $this->db->value('SELECT COUNT(*) FROM loans WHERE user_id = ?', [$id]);
    }

    public function countByRole(string $role): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM users WHERE role = ?', [$role]);
    }
}
