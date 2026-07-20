<?php
require_once 'includes/db.php';

echo "<div style='background: #000; color: #0f0; padding: 2rem; font-family: monospace; border: 2px solid #0f0; max-width: 600px; margin: 2rem auto;'>";
echo "<h2 style='color: #0ff;'>[ DATABASE_PATCH_CONSOLE ]</h2>";

try {
    // Patch 1: Add matched_keywords column if missing
    $cols = $pdo->query("SHOW COLUMNS FROM analysis_results LIKE 'matched_keywords'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE analysis_results ADD COLUMN matched_keywords TEXT NULL AFTER recommendation");
        echo "[+] Added 'matched_keywords' column.<br>";
    } else {
        echo "[=] 'matched_keywords' column already exists.<br>";
    }

    // Patch 2: Add analysis_mode column if missing
    $cols = $pdo->query("SHOW COLUMNS FROM analysis_results LIKE 'analysis_mode'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE analysis_results ADD COLUMN analysis_mode VARCHAR(20) DEFAULT 'local' AFTER matched_keywords");
        echo "[+] Added 'analysis_mode' column.<br>";
    } else {
        echo "[=] 'analysis_mode' column already exists.<br>";
    }

    echo "<br><span style='color: #0f0; font-weight: bold;'>[ ALL_PATCHES_APPLIED_SUCCESSFULLY ]</span><br><br>";
    echo "<a href='dashboard.php' style='color: #fff; text-decoration: underline;'>Return to Dashboard</a> | ";
    echo "<a href='index.php' style='color: #fff; text-decoration: underline;'>Go to Homepage</a>";

} catch (PDOException $e) {
    echo "<span style='color: #f00;'>PATCH_FAILURE: " . $e->getMessage() . "</span>";
}
echo "</div>";
?>
