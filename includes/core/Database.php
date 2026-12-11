<?php
/**
 * Database - the ONE connection to MySQL (Singleton pattern).
 *
 * Every class asks Database::getInstance() for the same PDO connection,
 * so a page never opens two connections. All queries use prepared
 * statements, which protects the system from SQL injection.
 */
class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Keep MySQL's NOW()/CURDATE() in the same time zone as PHP.
            $offset = (new DateTime('now'))->format('P');
            $this->pdo->exec("SET time_zone = '" . $offset . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            $detail = APP_DEBUG ? '<br><small>' . htmlspecialchars($e->getMessage()) . '</small>' : '';
            exit('<div style="font-family:sans-serif;max-width:640px;margin:60px auto;padding:20px;border:1px solid #e0b4b4;background:#fff6f6;color:#9f3a38">'
                . '<h3>Cannot connect to the database</h3>'
                . '<p>Start MySQL from the XAMPP control panel, import <b>sql/database.sql</b> in phpMyAdmin, '
                . 'and check the settings in <b>includes/db.php</b>.</p>' . $detail . '</div>');
        }
    }

    /** No copies of the one connection (Singleton). */
    private function __clone()
    {
    }

    /** No second object made from a serialized copy either (Singleton). */
    public function __wakeup()
    {
        throw new LogicException('The database connection is a Singleton and cannot be unserialized.');
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** Prepare + bind + execute. Integers are bound as integers (needed for LIMIT). */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : (strpos($key, ':') === 0 ? $key : ':' . $key);
            if (is_int($value)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $type = PDO::PARAM_BOOL;
            } elseif ($value === null) {
                $type = PDO::PARAM_NULL;
            } else {
                $type = PDO::PARAM_STR;
            }
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /** Returns the first column of the first row (for COUNT, SUM ...). */
    public function value(string $sql, array $params = [])
    {
        $value = $this->query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** INSERT and return the new id. */
    public function insert(string $sql, array $params = []): int
    {
        $this->query($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    /** UPDATE / DELETE and return the number of changed rows. */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Run a group of queries as one transaction: all of them succeed or none.
     * If we are already inside a transaction, the callback simply joins it.
     */
    public function transaction(callable $callback)
    {
        if ($this->pdo->inTransaction()) {
            return $callback($this);
        }
        $this->pdo->beginTransaction();
        try {
            $result = $callback($this);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
