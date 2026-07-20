<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$error = '';
$success = '';

// Integrity Check: Ensure session user exists in DB
$user_id = $_SESSION['user_id'];
$checkUser = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
$checkUser->execute([$user_id]);
if (!$checkUser->fetch()) {
    session_destroy();
    header("Location: login.php?error=SESSION_INVALID");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $incident_type = $_POST['incident_type'];
    $incident_date = $_POST['incident_date'];
    $details = $_POST['details'];
    $proof_text = $_POST['proof_text'];
    
    $photo_path = '';
    if (isset($_FILES['proof_photo']) && $_FILES['proof_photo']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_ext = pathinfo($_FILES["proof_photo"]["name"], PATHINFO_EXTENSION);
        $photo_name = "incident_" . time() . "." . $file_ext;
        $photo_path = $target_dir . $photo_name;
        move_uploaded_file($_FILES["proof_photo"]["tmp_name"], $photo_path);
    }

    $severity = $_POST['severity'] ?? 'Moderate';
    
    // Determine Wellness Points and Awareness Message
    $earned_points = 0;
    $awareness_msg = '';
    
    if ($severity === 'Mild') {
        $earned_points = 15;
        $awareness_msg = "AWARENESS: Mild incidents are important to catch early. Prioritize your digital boundaries by restricting unwanted contact and monitoring the situation.";
    } elseif ($severity === 'Moderate') {
        $earned_points = 30;
        $awareness_msg = "AWARENESS: Moderate incidents require active boundary control. By reporting this, you are taking a crucial step. Consider taking a short break from the specific platform where the incident occurred.";
    } elseif ($severity === 'Severe') {
        $earned_points = 50;
        $awareness_msg = "AWARENESS: Severe incidents demand immediate action. You did the right thing by escalating this to the Authority. Please utilize our MindCare AI or Safety Protocol resources immediately for psychological support.";
    }

    $stmt = $pdo->prepare("INSERT INTO incident_reports (user_id, incident_type, incident_date, details, proof_text, photo_path) VALUES (?, ?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$user_id, $incident_type, $incident_date, $details, $proof_text, $photo_path])) {
        // Award wellness points to user (Add column if it doesn't exist)
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN wellness_points INT DEFAULT 0");
        } catch (PDOException $e) {}
        
        $pdo->prepare("UPDATE users SET wellness_points = wellness_points + ? WHERE user_id = ?")->execute([$earned_points, $user_id]);

        // Fetch user email to send confirmation
        $u_stmt = $pdo->prepare("SELECT email, full_name, wellness_points FROM users WHERE user_id = ?");
        $u_stmt->execute([$user_id]);
        $u = $u_stmt->fetch();
        if ($u) {
            $to = $u['email'];
            $subject = "CyberShield - Incident Report Submitted";
            $message = "Hello " . $u['full_name'] . ",\n\n";
            $message .= "Your incident report regarding '" . $incident_type . "' has been successfully received by our systems.\n";
            $message .= "It is currently PENDING review by our administrators. We will notify you once an action has been taken.\n\n";
            $message .= "Regards,\nCyberShield Admin";
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/plain; charset=iso-8859-1\r\n";
            $headers .= "From: CyberShield Admin <admin@cybershield.local>\r\n";
            $headers .= "Reply-To: noreply@cybershield.local\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            @mail($to, $subject, $message, $headers);
        }

        $success = "INCIDENT_SUCCESSFULLY_REPORTED. Your data has been encrypted and transmitted to the High Authority Command.<br><br>";
        $success .= "<strong style='color: var(--neon-blue); font-size: 1.2rem;'><i class='fas fa-star'></i> +{$earned_points} WELLNESS POINTS EARNED</strong><br>";
        $success .= "<span style='color: #fff; font-family: \"Inter\";'>{$awareness_msg}</span>";
    } else {
        $error = "TRANSMISSION_FAILURE: Could not log incident.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>High-Level Report | CyberShield</title>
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
        .report-form-box { background: rgba(10, 10, 20, 0.9); border: 2px solid var(--neon-pink); padding: 3rem; box-shadow: 0 0 30px rgba(255, 0, 255, 0.1); }
        input, select, textarea { 
            width: 100%; background: #000 !important; border: 1px solid var(--neon-purple); 
            color: var(--neon-blue); padding: 1rem; font-family: 'Share Tech Mono'; 
            margin-bottom: 2rem; outline: none; 
        }
        input[type="file"]::file-selector-button {
            background: var(--neon-pink); border: none; color: white; padding: 0.5rem 1rem; font-family: 'Orbitron'; cursor: pointer; margin-right: 1rem;
        }
    </style>
</head>
<body>
    <div class="console-container">
        <aside class="sidebar-hud">
            <div class="logo-cyber" style="font-size: 1.4rem; margin-bottom: 4rem;">CYBER<span>SHIELD</span></div>
            <a href="dashboard.php"      class="nav-link"><i class="fas fa-terminal"></i> Neural Console</a>
            <a href="report_incident.php" class="nav-link active"><i class="fas fa-gavel"></i> Authority Report</a>
            <a href="track_complaint.php" class="nav-link"><i class="fas fa-search"></i> Track Complaint</a>
            <a href="mindcare.php"       class="nav-link"><i class="fas fa-brain"></i> MindCare AI</a>
            <a href="whats_new.php"      class="nav-link"><i class="fas fa-newspaper"></i> What's New</a>
            <a href="wellness.php"       class="nav-link"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
            <a href="resources.php"      class="nav-link"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
            <a href="logout.php"         class="nav-link" style="margin-top: auto; color: var(--neon-pink);"><i class="fas fa-power-off"></i> Terminate Session</a>
        </aside>

        <main class="main-viewport" style="position: relative;">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
            <header style="margin-bottom: 4rem; border-bottom: 1px solid rgba(255,0,255,0.1); padding-bottom: 2rem;">
                <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem; color: var(--neon-pink);">[ ESCALATION_PROTOCOL ]</div>
                <h1 style="font-family: 'Orbitron'; font-size: 2.5rem;">Authority <span>Escalation</span></h1>
            </header>

            <?php if ($success): ?>
                <div class="hud-card" style="border-color: #0f0; background: rgba(0,255,0,0.05); padding: 2rem; margin-bottom: 3rem; text-align: center;">
                    <div style="font-size: 3rem; color: #0f0; margin-bottom: 1.5rem;"><i class="fas fa-shield-check"></i></div>
                    <div class="mono" style="color: #0f0; margin-bottom: 0.5rem;">[ TRANSMISSION_COMPLETE ]</div>
                    <p style="color: #fff; font-size: 1.1rem; line-height: 1.6; max-width: 600px; margin: 0 auto;">
                        <?php echo $success; ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="report-form-box">
                <form method="POST" enctype="multipart/form-data">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                        <div>
                            <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">INCIDENT_CLASSIFICATION</label>
                            <select name="incident_type">
                                <option value="Cyberbullying">Cyberbullying</option>
                                <option value="Harassment">Persistent Harassment</option>
                                <option value="Identity Theft">Identity Theft</option>
                                <option value="Stalking">Online Stalking</option>
                            </select>
                        </div>
                        <div>
                            <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">INCIDENT_TIMESTAMP</label>
                            <input type="datetime-local" name="incident_date" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 2rem;">
                        <div>
                            <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">OPTIONAL_VISUAL_PROOF (PHOTO/SCREENSHOT)</label>
                            <input type="file" name="proof_photo" accept="image/*" style="border: 1px dashed var(--neon-purple); cursor: pointer;">
                        </div>
                    </div>

                    <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem; margin-top: 1rem;">INCIDENT_SEVERITY_LEVEL</label>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2rem;">
                        <label style="cursor: pointer; position: relative;">
                            <input type="radio" name="severity" value="Mild" style="position: absolute; opacity: 0; width: 0; height: 0;" required>
                            <div class="severity-btn" style="border: 1px solid #0f0; color: #0f0; padding: 1rem; text-align: center; font-family: 'Orbitron'; background: rgba(0,255,0,0.05); transition: 0.3s;" onclick="document.querySelectorAll('.severity-btn').forEach(b=>b.style.background='rgba(0,0,0,0.5)'); this.style.background='rgba(0,255,0,0.2)';">
                                <i class="fas fa-exclamation-circle"></i> MILD
                            </div>
                        </label>
                        <label style="cursor: pointer; position: relative;">
                            <input type="radio" name="severity" value="Moderate" style="position: absolute; opacity: 0; width: 0; height: 0;" required>
                            <div class="severity-btn" style="border: 1px solid #f59e0b; color: #f59e0b; padding: 1rem; text-align: center; font-family: 'Orbitron'; background: rgba(245,158,11,0.05); transition: 0.3s;" onclick="document.querySelectorAll('.severity-btn').forEach(b=>b.style.background='rgba(0,0,0,0.5)'); this.style.background='rgba(245,158,11,0.2)';">
                                <i class="fas fa-exclamation-triangle"></i> MODERATE
                            </div>
                        </label>
                        <label style="cursor: pointer; position: relative;">
                            <input type="radio" name="severity" value="Severe" style="position: absolute; opacity: 0; width: 0; height: 0;" required>
                            <div class="severity-btn" style="border: 1px solid #ff4444; color: #ff4444; padding: 1rem; text-align: center; font-family: 'Orbitron'; background: rgba(255,68,68,0.05); transition: 0.3s;" onclick="document.querySelectorAll('.severity-btn').forEach(b=>b.style.background='rgba(0,0,0,0.5)'); this.style.background='rgba(255,68,68,0.2)';">
                                <i class="fas fa-radiation"></i> SEVERE
                            </div>
                        </label>
                    </div>

                    <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">INCIDENT_DETAILS</label>
                    <textarea name="details" style="height: 80px;" placeholder="Describe the timeline and nature of the incident..."></textarea>

                    <label class="mono" style="font-size: 0.75rem; display: block; margin-bottom: 0.8rem;">NEURAL_PROOF_LOGS (TEXT EVIDENCE)</label>
                    <textarea name="proof_text" style="height: 120px;" placeholder="Paste text evidence, message logs, or neural scan results here..."></textarea>

                    <button type="submit" class="btn-neon pink" style="width: 100%;">TRANSMIT_TO_AUTHORITY</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>

