<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$results = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $captcha_input = trim($_POST['captcha'] ?? '');

    // Validate CAPTCHA
    if (empty($captcha_input) || strtoupper($captcha_input) !== $_SESSION['captcha']) {
        $error = "SECURITY_BREACH: CAPTCHA verification failed. Try again.";
    } elseif (empty($email)) {
        $error = "EMAIL_REQUIRED: Please provide your registered email address.";
    } else {
        // Find user by email
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $u_id = $user['user_id'];
            $q = $pdo->prepare("SELECT * FROM incident_reports WHERE user_id = ? ORDER BY created_at DESC");
            $q->execute([$u_id]);
            $results = $q->fetchAll();

            if (empty($results)) {
                $error = "NO_RECORDS_FOUND: No complaints match the provided details.";
            }
        } else {
            $error = "USER_NOT_FOUND: The email provided is not registered in our system.";
        }
    }
}

// Generate a new CAPTCHA token for the form
$_SESSION['captcha'] = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Complaint | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Share+Tech+Mono&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        .console-container { display: grid; grid-template-columns: 280px 1fr; height: 100vh; overflow: hidden; }
        .sidebar-hud { background: rgba(0,0,0,0.9); border-right: 1px solid var(--neon-blue); padding: 2rem; display: flex; flex-direction: column; }
        .main-viewport { padding: 3rem; overflow-y: auto; background: var(--cyber-black); }
        .nav-link { 
            display: flex; align-items: center; gap: 1rem; padding: 1rem; 
            color: #888; text-decoration: none; font-family: 'Share Tech Mono'; 
            border-left: 3px solid transparent; transition: 0.3s;
        }
        .nav-link:hover, .nav-link.active { background: rgba(0, 242, 255, 0.05); color: var(--neon-blue); border-left-color: var(--neon-blue); }
        .track-box { background: rgba(10, 10, 20, 0.9); border: 2px solid var(--neon-blue); padding: 3rem; box-shadow: 0 0 30px rgba(0, 242, 255, 0.1); margin-bottom: 2rem;}
        input { 
            width: 100%; background: #000 !important; border: 1px solid var(--neon-purple); 
            color: var(--neon-blue); padding: 1rem; font-family: 'Share Tech Mono'; 
            margin-bottom: 2rem; outline: none; 
        }
        .btn-cyber { background: var(--neon-blue); color: #000; border: none; padding: 1rem 2rem; font-family: 'Orbitron'; font-weight: bold; cursor: pointer; text-transform: uppercase; letter-spacing: 2px; }
        .btn-cyber:hover { background: #fff; box-shadow: 0 0 15px var(--neon-blue); }
        
        .status-badge { padding: 0.5rem 1rem; border-radius: 4px; font-weight: bold; font-family: 'Orbitron'; font-size: 0.8rem; letter-spacing: 1px; text-transform: uppercase; }
        .status-pending { background: rgba(255, 140, 0, 0.2); color: #ff8c00; border: 1px solid #ff8c00; }
        .status-confirmed { background: rgba(0, 255, 0, 0.2); color: #0f0; border: 1px solid #0f0; }
        .status-rejected { background: rgba(255, 0, 0, 0.2); color: #f00; border: 1px solid #f00; }
        
        .complaint-card { border: 1px solid #333; padding: 1.5rem; margin-bottom: 1rem; background: rgba(0,0,0,0.5); }
        .complaint-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #222; padding-bottom: 1rem; }
        .complaint-detail { margin-bottom: 0.5rem; color: #aaa; }
        .complaint-detail strong { color: var(--neon-blue); }
    </style>
</head>
<body>
    <div class="console-container">
        <aside class="sidebar-hud">
            <div class="logo-cyber" style="font-size: 1.4rem; margin-bottom: 4rem;">CYBER<span>SHIELD</span></div>
            <a href="dashboard.php"      class="nav-link"><i class="fas fa-terminal"></i> Neural Console</a>
            <a href="report_incident.php" class="nav-link"><i class="fas fa-gavel"></i> Authority Report</a>
            <a href="track_complaint.php" class="nav-link active"><i class="fas fa-search"></i> Track Complaint</a>
            <a href="mindcare.php"       class="nav-link"><i class="fas fa-brain"></i> MindCare AI</a>
            <a href="whats_new.php"      class="nav-link"><i class="fas fa-newspaper"></i> What's New</a>
            <a href="wellness.php"       class="nav-link"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
            <a href="resources.php"      class="nav-link"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
            <a href="logout.php"         class="nav-link" style="margin-top: auto; color: var(--neon-pink);"><i class="fas fa-power-off"></i> Disconnect</a>
        </aside>

        <main class="main-viewport" style="position: relative;">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
            <header style="margin-bottom: 4rem; border-bottom: 1px solid rgba(0,242,255,0.1); padding-bottom: 2rem;">
                <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem;">[ TRACE_PROTOCOL ]</div>
                <h1 style="font-family: 'Orbitron'; font-size: 2.5rem;">Complaint <span>Tracking</span></h1>
                <p style="color: #888; font-family: 'Share Tech Mono'; margin-top: 0.5rem;">Enter your email to track the status of your reported incidents.</p>
            </header>

            <?php if ($error): ?>
                <div style="background: rgba(255,0,0,0.1); border-left: 4px solid #f00; color: #f00; padding: 1rem; font-family: 'Share Tech Mono'; margin-bottom: 2rem;">
                    [!] <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="track-box">
                <form method="POST" action="">
                    <label style="color: var(--neon-blue); font-family: 'Orbitron'; display: block; margin-bottom: 0.5rem;">REGISTERED EMAIL</label>
                    <input type="email" name="email" placeholder="user@example.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">

                    <label style="color: var(--neon-blue); font-family: 'Orbitron'; display: block; margin-bottom: 0.5rem;">SECURITY PROTOCOL (CAPTCHA)</label>
                    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
                        <div style="background: #222; border: 1px solid var(--neon-purple); padding: 1rem; color: #fff; font-family: 'Share Tech Mono'; letter-spacing: 5px; font-size: 1.2rem; text-decoration: line-through; user-select: none;">
                            <?= $_SESSION['captcha'] ?>
                        </div>
                        <input type="text" name="captcha" placeholder="Enter CAPTCHA" required style="margin-bottom: 0; flex: 1; text-transform: uppercase;">
                    </div>

                    <button type="submit" class="btn-cyber"><i class="fas fa-satellite-dish"></i> INITIATE TRACE</button>
                </form>
            </div>

            <?php if (!empty($results)): ?>
                <h2 style="color: #fff; font-family: 'Orbitron'; margin-bottom: 1.5rem; margin-top: 3rem;">TRACE_RESULTS [<?= count($results) ?> FOUND]</h2>
                <div class="results-container">
                    <?php foreach ($results as $row): ?>
                        <div class="complaint-card">
                            <div class="complaint-header">
                                <div>
                                    <h3 style="color: var(--neon-purple); margin: 0; font-family: 'Orbitron';">REPORT #<?= $row['report_id'] ?></h3>
                                    <span style="color: #666; font-size: 0.9rem;"><?= htmlspecialchars($row['created_at']) ?></span>
                                </div>
                                <?php
                                    $status = strtolower($row['status']);
                                    $badgeClass = 'status-pending'; // default
                                    $displayStatus = 'PENDING';
                                    
                                    if ($status === 'confirmed') {
                                        $badgeClass = 'status-confirmed';
                                        $displayStatus = 'CONFIRMED';
                                    } elseif ($status === 'rejected' || $status === 'cancelled') {
                                        $badgeClass = 'status-rejected';
                                        $displayStatus = 'REJECTED';
                                    }
                                ?>
                                <span class="status-badge <?= $badgeClass ?>"><?= $displayStatus ?></span>
                            </div>
                            <div class="complaint-detail"><strong>TYPE:</strong> <?= htmlspecialchars($row['incident_type']) ?></div>
                            <div class="complaint-detail"><strong>DATE OF INCIDENT:</strong> <?= htmlspecialchars($row['incident_date']) ?></div>
                            <div class="complaint-detail" style="margin-top: 1rem;"><strong>DETAILS:</strong></div>
                            <div style="background: #050505; padding: 1rem; border: 1px solid #222; color: #ddd; font-style: italic;">
                                <?= nl2br(htmlspecialchars($row['details'])) ?>
                            </div>
                            
                            <?php if (!empty($row['admin_message'])): ?>
                                <div class="complaint-detail" style="margin-top: 1.5rem; border-top: 1px solid #222; padding-top: 1rem;">
                                    <strong style="color: var(--neon-pink);"><i class="fas fa-envelope"></i> ADMIN RESPONSE (EMAIL COPY):</strong>
                                </div>
                                <div style="background: rgba(0, 242, 255, 0.05); padding: 1rem; border-left: 3px solid var(--neon-blue); color: #fff; font-family: 'Inter', sans-serif; line-height: 1.6; white-space: pre-wrap;">
                                    <?= htmlspecialchars($row['admin_message']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

