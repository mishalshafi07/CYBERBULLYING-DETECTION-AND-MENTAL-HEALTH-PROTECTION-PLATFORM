<?php
require_once 'includes/db.php';

try {
    $sql = "ALTER TABLE analysis_results ADD COLUMN IF NOT EXISTS matched_keywords TEXT NULL AFTER recommendation";
    $pdo->exec($sql);
    echo "<div style='background: #000; color: #0f0; padding: 2rem; font-family: monospace; border: 2px solid #0f0;'>";
    echo "[ DATABASE_PATCH_APPLIED ]<br>";
    echo "Added 'matched_keywords' column to analysis_results table.<br>";
    echo "<a href='dashboard.php' style='color: #fff;'>Return to Dashboard</a>";
    echo "</div>";
} catch (PDOException $e) {
    die("PATCH_FAILURE: " . $e->getMessage());
}
?>

