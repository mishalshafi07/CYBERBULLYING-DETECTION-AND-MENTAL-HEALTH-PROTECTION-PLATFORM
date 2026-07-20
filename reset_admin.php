<?php
require 'includes/db.php';

try {
    $admin_email = 'admin@cybershield.com';
    $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$admin_email]);
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['System Admin', $admin_email, $admin_pass, 'Admin']);
        echo "Admin created.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, role = 'Admin' WHERE email = ?");
        $stmt->execute([$admin_pass, $admin_email]);
        echo "Admin updated.";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
