<?php
require_once 'includes/db.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email) || empty($new_password) || empty($confirm_password)) {
        $error = "ERROR: ALL_FIELDS_REQUIRED";
    } elseif ($new_password !== $confirm_password) {
        $error = "ERROR: PASSWORDS_DO_NOT_MATCH";
    } elseif (!preg_match('/[A-Z]/', $new_password) || 
              !preg_match('/[a-z]/', $new_password) || 
              preg_match_all('/[0-9]/', $new_password) !== 3 || 
              !preg_match('/^[a-zA-Z0-9]+$/', $new_password)) {
        $error = "ERROR: PASSWORD_COMPLEXITY (Requires upper/lowercase, exactly 3 digits, no special chars)";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            if ($update_stmt->execute([$hashed_password, $email])) {
                $success = "PASSWORD_RESET_SUCCESSFUL. YOU_MAY_NOW_LOGIN.";
            } else {
                $error = "ERROR: SYSTEM_FAILURE";
            }
        } else {
            $error = "ERROR: IDENTITY_NOT_FOUND";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Identity | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="display: flex; flex-direction: column; min-height: 100vh;">
    <header class="cyber-header">
        <div class="logo-cyber" style="font-size: 1.4rem;">CYBER<span>SHIELD</span></div>
        <a href="login.php" class="btn-neon" style="padding: 0.5rem 1.5rem; font-size: 0.8rem;">[ RETURN_TO_LOGIN ]</a>
    </header>

    <div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 4rem 5%;">
        <div class="cyber-auth-box" style="width: 100%; max-width: 450px;">
            <div style="text-align: center; margin-bottom: 3rem;">
                <div class="mono" style="font-size: 0.8rem; letter-spacing: 5px; margin-bottom: 0.5rem;">[ SECURITY_OVERRIDE ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 2rem; color: #fff;">RESET <span>IDENTITY</span></h2>
            </div>
            
            <?php if ($error): ?>
                <div style="background: rgba(255, 0, 0, 0.1); border: 1px solid #ff0000; padding: 1rem; margin-bottom: 2rem; color: #ff8a8a; font-family: 'Share Tech Mono'; text-align: center;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: rgba(0, 255, 255, 0.1); border: 1px solid var(--neon-blue); padding: 1rem; margin-bottom: 2rem; color: var(--neon-blue); font-family: 'Share Tech Mono'; text-align: center;">
                    <?php echo $success; ?><br><br>
                    <a href="login.php" style="color: #fff; text-decoration: underline;">[ PROCEED_TO_LOGIN ]</a>
                </div>
            <?php else: ?>
                <form method="POST" autocomplete="off">
                    <div style="margin-bottom: 1.5rem;">
                        <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Target Email ID</label>
                        <input type="email" name="email" class="cyber-input-field" required placeholder="Your Email ID" autocomplete="off">
                    </div>
                    <div style="margin-bottom: 1.5rem;">
                        <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">New Password</label>
                        <input type="password" name="new_password" class="cyber-input-field" required placeholder="New Password" autocomplete="new-password">
                        <small style="color: #888; font-family: 'Share Tech Mono'; font-size: 0.7rem; display: block; margin-top: 0.5rem;">Must contain uppercase, lowercase, exactly 3 digits, no special chars.</small>
                    </div>
                    <div style="margin-bottom: 3rem;">
                        <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="cyber-input-field" required placeholder="Confirm New Password" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn-neon" style="width: 100%;">OVERRIDE_PASSWORD</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="cyber-readout">
        <div>AUTHORIZED_OPERATORS_ONLY</div>
        <div>SESSION_ENCRYPTED_2048bit</div>
    </div>
</body>
</html>
