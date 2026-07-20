<?php
require_once 'includes/db.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "ERROR: CREDENTIALS_REQUIRED";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == 'Admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "INVALID: ACCESS_DENIED";
        }
    }
}

// Handle GET errors
if (isset($_GET['error'])) {
    if ($_GET['error'] == 'SESSION_INVALID')
        $error = "INTEGRITY_VIOLATION: RE-AUTHENTICATION REQUIRED";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminal Access | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body style="display: flex; flex-direction: column; min-height: 100vh;">
    <header class="cyber-header">
        <div class="logo-cyber" style="font-size: 1.4rem;">CYBER<span>SHIELD</span></div>
        <a href="index.php" class="btn-neon" style="padding: 0.5rem 1.5rem; font-size: 0.8rem;">[ RETURN_BASE ]</a>
    </header>

    <div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 4rem 5%;">
        <div class="cyber-auth-box" style="width: 100%; max-width: 450px;">
            <div style="text-align: center; margin-bottom: 3rem;">
                <div class="mono" style="font-size: 0.8rem; letter-spacing: 5px; margin-bottom: 0.5rem;">[ AUTH_SEQUENCE
                    ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 2rem; color: #fff;">ACCESS <span>TERMINAL</span></h2>
            </div>

            <?php if ($error): ?>
                <div
                    style="background: rgba(255, 0, 0, 0.1); border: 1px solid #ff0000; padding: 1rem; margin-bottom: 2rem; color: #ff8a8a; font-family: 'Share Tech Mono'; text-align: center;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div style="margin-bottom: 2rem;">
                    <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Your Email
                        ID</label>
                    <input type="email" name="email" class="cyber-input-field" required placeholder="Your Email ID"
                        autocomplete="off">
                </div>
                <div style="margin-bottom: 3rem;">
                    <label class="mono"
                        style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">Password</label>
                    <input type="password" name="password" class="cyber-input-field" required placeholder="Password"
                        autocomplete="new-password">
                </div>
                <button type="submit" class="btn-neon" style="width: 100%;">AUTHENTICATE_SESSION</button>
            </form>
            <p style="text-align: center; margin-top: 1rem; font-family: 'Share Tech Mono'; font-size: 0.85rem;">
                <a href="forgot_password.php" style="color: var(--neon-blue); text-decoration: none;">[FORGET PASSWORD]</a>
            </p>
            <p
                style="text-align: center; margin-top: 1rem; font-family: 'Share Tech Mono'; color: #444; font-size: 0.85rem;">
                New node? <a href="register.php"
                    style="color: var(--neon-pink); text-decoration: none;">REGISTER_IDENTITY</a>
            </p>
        </div>
    </div>

    <div class="cyber-readout">
        <div>AUTHORIZED_OPERATORS_ONLY</div>
        <div>SESSION_ENCRYPTED_2048bit</div>
    </div>
</body>

</html>