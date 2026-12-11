<?php
/**
 * Auth - login, logout and role checks.
 * Roles: reader (student), librarian, admin. "Staff" = librarian or admin.
 */
class Auth
{
    private const KEY = 'user_id';
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Checks the email + password. Returns null on success or an error message. */
    public static function attempt(string $email, string $password): ?string
    {
        $user = (new User())->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            return 'The email or the password is wrong.';
        }
        if ($user['status'] === 'blocked') {
            return 'Your account is blocked. Please contact the library.';
        }
        self::login($user);
        return null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);           // new session id after login (session fixation)
        $_SESSION[self::KEY] = (int) $user['id'];
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = true;
    }

    /** The logged-in user, read fresh from the database once per request. */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION[self::KEY] ?? null;
            if ($id) {
                $user = (new User())->find((int) $id);
                // A user who was deleted or blocked is logged out automatically.
                if ($user && $user['status'] === 'active') {
                    unset($user['password']);
                    self::$user = $user;
                } else {
                    unset($_SESSION[self::KEY]);
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    public static function isStaff(): bool
    {
        return self::hasRole('librarian', 'admin');
    }

    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    /** Sends a visitor to the login page and remembers where they wanted to go. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (is_ajax()) {
                abort(401, 'Please log in first.');
            }
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '';
            Flash::info('Please log in first.');
            redirect('login.php');
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!self::hasRole(...$roles)) {
            abort(403, 'You do not have permission to open this page.');
        }
    }

    public static function requireStaff(): void
    {
        self::requireRole('librarian', 'admin');
    }
}
