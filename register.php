<?php
require_once 'includes/db.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "CRITICAL_ERROR: MISSING_DATA";
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $password)) {
        $error = "CRITICAL_ERROR: Password must contain ONLY uppercase, lowercase letters, and digits.";
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)) {
        $error = "CRITICAL_ERROR: Password must contain both uppercase and lowercase letters.";
    } elseif (preg_match_all('/[0-9]/', $password) !== 3) {
        $error = "CRITICAL_ERROR: Password must contain exactly 3 digits.";
    } else {
        $stmt = $pdo->prepare("SELECT email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "CONFLICT: IDENTITY_EXISTS";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $hashed_password, $role])) {
                $success = "SUCCESS: IDENTITY_REGISTERED. [ <a href='login.php' style='color: var(--neon-blue);'>LOGIN</a> ]";
            } else {
                $error = "FAILURE: DB_WRITE_ERROR";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Identity Register | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body style="display: flex; flex-direction: column; min-height: 100vh;">
    <header class="cyber-header">
        <div class="logo-cyber" style="font-size: 1.4rem;">CYBER<span>SHIELD</span></div>
        <a href="index.php" class="btn-neon" style="padding: 0.5rem 1.5rem; font-size: 0.8rem;">[ RETURN_BASE ]</a>
    </header>

    <div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 4rem 5%;">
        <div class="cyber-auth-box" style="width: 100%; max-width: 550px; border-color: var(--neon-pink);">
            <div style="text-align: center; margin-bottom: 3rem;">
                <div class="mono"
                    style="font-size: 0.8rem; letter-spacing: 5px; margin-bottom: 0.5rem; color: var(--neon-pink);">[
                    IDENTITY_REGISTER ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 2rem; color: #fff;">REGISTER <span>NODE</span></h2>
            </div>

            <?php if ($error): ?>
                <div
                    style="background: rgba(255, 0, 0, 0.1); border: 1px solid #ff0000; padding: 1rem; margin-bottom: 2rem; color: #ff8a8a; font-family: 'Share Tech Mono'; text-align: center;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div
                    style="background: rgba(0, 242, 255, 0.1); border: 1px solid var(--neon-blue); padding: 1rem; margin-bottom: 2rem; color: var(--neon-blue); font-family: 'Share Tech Mono'; text-align: center;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div>
                        <label class="mono"
                            style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Your Name</label>
                        <input type="text" name="full_name" class="cyber-input-field" style="margin-bottom: 0;" required
                            placeholder="Your Name">
                    </div>
                    <div>
                        <label class="mono"
                            style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Your Email ID</label>
                        <input type="email" name="email" class="cyber-input-field" style="margin-bottom: 0;" required
                            placeholder="Your Email ID" autocomplete="off">
                    </div>
                </div>
                <div style="margin-top: 2rem;">
                    <label class="mono"
                        style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Password</label>
                    <input type="password" name="password" class="cyber-input-field" required placeholder="Password" autocomplete="new-password">
                    <div class="mono" style="font-size: 0.65rem; color: #888; margin-top: 0.5rem;">
                        Must contain uppercase and lowercase letters, and exactly 3 digits. No special characters allowed.
                    </div>
                </div>
                <div>
                    <label class="mono"
                        style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">ACCESS_ROLE</label>
                    <select name="role" class="cyber-input-field" style="background: #000;">
                        <option value="User">Standard Operative</option>
                        <option value="Admin">Administrator</option>
                    </select>
                </div>
                <button type="submit" class="btn-neon pink" style="width: 100%;">REQUEST_NODE_REGISTRATION</button>
            </form>
            <p
                style="text-align: center; margin-top: 2rem; font-family: 'Share Tech Mono'; color: #444; font-size: 0.85rem;">
                Already verified? <a href="login.php"
                    style="color: var(--neon-blue); text-decoration: none;">ACCESS_TERMINAL</a>
            </p>
        </div>
    </div>

    <div class="cyber-readout">
        <div>ENFORCE_COMMUNICATION_SAFETY // v2.4.0</div>
        <div>DATA_STORED_IN_SECURE_VAULT</div>
    </div>
</body>

</html>