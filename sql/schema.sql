-- CyberShield DB Schema
-- Import this in your cloud MySQL phpMyAdmin panel

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('User', 'Parent', 'Counsellor', 'Admin') DEFAULT 'User',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS incident_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    incident_type VARCHAR(50),
    incident_date DATETIME,
    details TEXT,
    proof_text TEXT,
    photo_path VARCHAR(255),
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE IF NOT EXISTS messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message_text TEXT NOT NULL,
    source_type VARCHAR(50) DEFAULT 'Manual',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ai_chats (
    chat_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    prompt TEXT,
    response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS analysis_results (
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
);

CREATE TABLE IF NOT EXISTS alerts (
    alert_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    result_id INT,
    alert_type VARCHAR(50),
    alert_status ENUM('Unread', 'Read', 'Resolved') DEFAULT 'Unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (result_id) REFERENCES analysis_results(result_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    result_id INT,
    file_path VARCHAR(255),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (result_id) REFERENCES analysis_results(result_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS php_sessions (
    session_id VARCHAR(128) NOT NULL PRIMARY KEY,
    session_data TEXT NOT NULL,
    last_activity INT(10) UNSIGNED NOT NULL
);

-- Create default admin user (password: Admin123)
INSERT IGNORE INTO users (full_name, email, password, role)
VALUES ('Admin', 'admin@cybershield.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin');
