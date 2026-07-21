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

    // Automatically initialize database schema if tables are missing
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('User', 'Parent', 'Counsellor', 'Admin') DEFAULT 'User',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS incident_reports (
        report_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        incident_type VARCHAR(50),
        incident_date DATETIME,
        details TEXT,
        proof_text TEXT,
        photo_path VARCHAR(255),
        status VARCHAR(20) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        message_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        message_text TEXT NOT NULL,
        source_type VARCHAR(50) DEFAULT 'Manual',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_chats (
        chat_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        prompt TEXT,
        response TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS analysis_results (
        result_id INT AUTO_INCREMENT PRIMARY KEY,
        message_id INT,
        bullying_status VARCHAR(50),
        abuse_type VARCHAR(255),
        severity_level ENUM('Low', 'Moderate', 'High', 'Critical'),
        sentiment VARCHAR(50),
        emotion VARCHAR(50),
        mental_health_risk ENUM('Safe', 'Mild Risk', 'Moderate Risk', 'High Risk'),
        confidence_score DECIMAL(5,2),
        recommendation TEXT,
        matched_keywords TEXT,
        analysis_mode VARCHAR(20) DEFAULT 'local',
        analyzed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (message_id) REFERENCES messages(message_id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS alerts (
        alert_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        result_id INT,
        alert_type VARCHAR(50),
        alert_status ENUM('Unread', 'Read', 'Resolved') DEFAULT 'Unread',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (result_id) REFERENCES analysis_results(result_id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
        report_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        result_id INT,
        file_path VARCHAR(255),
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (result_id) REFERENCES analysis_results(result_id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS php_sessions (
        session_id VARCHAR(128) NOT NULL PRIMARY KEY,
        session_data TEXT NOT NULL,
        last_activity INT(10) UNSIGNED NOT NULL
    )");

    // Ensure default admin exists
    $adminEmail = 'admin@cybershield.com';
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$adminEmail]);
    if (!$stmt->fetch()) {
        $hashPass = password_hash('Admin123', PASSWORD_BCRYPT);
        $stmtIns = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmtIns->execute(['Admin', $adminEmail, $hashPass, 'Admin']);
    }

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
if (session_status() === PHP_SESSION_NONE) {
    $sessionHandler = new DbSessionHandler($pdo);
    session_set_save_handler($sessionHandler, true);

    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || getenv('VERCEL')) {
        ini_set('session.cookie_secure', '1');
    }
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', 86400); // 24 hours
}
?>