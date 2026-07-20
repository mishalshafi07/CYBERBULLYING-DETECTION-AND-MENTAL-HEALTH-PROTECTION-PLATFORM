<?php
require_once __DIR__ . '/config.php';

// ── DB Connection ─────────────────────────────────────────────────────────────
$host = $config['db']['host'];
$port = $config['db']['port'];
$dbname = $config['db']['name'];
$username = $config['db']['user'];
$password = $config['db']['pass'];

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]));
}
// ── DB-Based Session Handler (required for Vercel serverless) ─────────────────
class DbSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        // Create sessions table if it doesn't exist
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS php_sessions (
            session_id VARCHAR(128) NOT NULL PRIMARY KEY,
            session_data TEXT NOT NULL,
            last_activity INT(10) UNSIGNED NOT NULL
        )");
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }
    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare("SELECT session_data FROM php_sessions WHERE session_id = ? AND last_activity > ?");
        $stmt->execute([$id, time() - (int) ini_get('session.gc_maxlifetime')]);
        $row = $stmt->fetch();
        return $row ? $row['session_data'] : '';
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare("REPLACE INTO php_sessions (session_id, session_data, last_activity) VALUES (?, ?, ?)");
        return $stmt->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE session_id = ?");
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE last_activity < ?");
        $stmt->execute([time() - $max_lifetime]);
        return $stmt->rowCount();
    }
}

// Register the custom session handler
$sessionHandler = new DbSessionHandler($pdo);
session_set_save_handler($sessionHandler, true);

// Configure secure session cookie for Vercel (HTTPS)
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.gc_maxlifetime', 86400); // 24 hours
?>