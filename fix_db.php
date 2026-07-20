<?php
require_once 'includes/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS incident_reports (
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
    )";
    
    $pdo->exec($sql);
    echo "<div style='background: #000; color: #0f0; padding: 2rem; font-family: monospace; border: 2px solid #0f0;'>";
    echo "[ DATABASE_PATCH_APPLIED ]<br>";
    echo "Table 'incident_reports' has been established.<br>";
    echo "<a href='report_incident.php' style='color: #fff;'>Return to Authority Report</a>";
    echo "</div>";
} catch (PDOException $e) {
    die("PATCH_FAILURE: " . $e->getMessage());
}
?>
