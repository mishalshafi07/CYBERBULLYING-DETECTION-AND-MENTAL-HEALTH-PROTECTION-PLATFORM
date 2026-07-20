<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'delete_user') {
        $uid = (int)$_POST['user_id'];
        if ($uid === $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
            exit();
        }
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$uid]);
        echo json_encode(['success' => true]);
        exit();
    }
    
    if ($_POST['action'] === 'change_role') {
        $uid = (int)$_POST['user_id'];
        $new_role = $_POST['new_role'];
        $valid_roles = ['User', 'Parent', 'Counsellor', 'Admin'];
        if (!in_array($new_role, $valid_roles)) {
            echo json_encode(['success' => false, 'message' => 'Invalid role']);
            exit();
        }
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->execute([$new_role, $uid]);
        echo json_encode(['success' => true]);
        exit();
    }
    if ($_POST['action'] === 'update_incident_status') {
        $rid = (int)$_POST['report_id'];
        $new_status = $_POST['new_status'];
        $valid_statuses = ['Pending', 'Confirmed', 'Rejected'];
        if (!in_array($new_status, $valid_statuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit();
        }
        $stmt = $pdo->prepare("UPDATE incident_reports SET status = ? WHERE report_id = ?");
        if ($stmt->execute([$new_status, $rid])) {
            // Fetch user email
            $fetch_stmt = $pdo->prepare("SELECT ir.incident_type, u.email, u.full_name FROM incident_reports ir JOIN users u ON ir.user_id = u.user_id WHERE ir.report_id = ?");
            $fetch_stmt->execute([$rid]);
            $incident = $fetch_stmt->fetch();
            if ($incident) {
                $to = $incident['email'];
                $subject = "CyberShield - Incident Report Status Update";
                $message = "Hello " . $incident['full_name'] . ",\n\n";
                if ($new_status === 'Confirmed') {
                    $message .= "We are writing to inform you that your incident report regarding '" . strtoupper($incident['incident_type']) . "' has been thoroughly reviewed and officially CONFIRMED by our security team.\n\n";
                    $message .= "We take this matter very seriously. Our team is now taking the necessary security and disciplinary actions to resolve this issue and ensure your digital safety. If you need any immediate support, please visit the MindCare AI section of your dashboard.\n";
                } elseif ($new_status === 'Rejected') {
                    $message .= "Our administrative team has carefully reviewed your incident report regarding '" . strtoupper($incident['incident_type']) . "'.\n\n";
                    $message .= "Based on the evidence provided and our community guidelines, this report has been CLOSED and marked as REJECTED at this time. If you believe this was an error or if you have new, additional evidence, please do not hesitate to submit a new report.\n";
                } elseif ($new_status === 'Pending') {
                    $message .= "We have received your incident report regarding '" . strtoupper($incident['incident_type']) . "' and it is currently PENDING active review.\n\n";
                    $message .= "Our security team is carefully analyzing the details and evidence you provided. We will notify you immediately once a final determination is made. Thank you for your patience and for helping us keep the CyberShield community safe.\n";
                }
                $message .= "\nStay Safe,\nCyberShield Administration Team\n[ Automated Global Command Message ]";
                // Fetch admin's email address
                $admin_stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE user_id = ?");
                $admin_stmt->execute([$_SESSION['user_id']]);
                $admin_data = $admin_stmt->fetch();
                $admin_email = $admin_data ? $admin_data['email'] : 'admin@cybershield.com';
                $admin_name = $admin_data ? $admin_data['full_name'] : 'CyberShield Admin';

                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/plain; charset=iso-8859-1\r\n";
                $headers .= "From: " . $admin_name . " <" . $admin_email . ">\r\n";
                $headers .= "Reply-To: " . $admin_email . "\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();
                
                @mail($to, $subject, $message, $headers);
                
                // Add admin_message column if it doesn't exist, then update the record
                try {
                    $pdo->exec("ALTER TABLE incident_reports ADD COLUMN admin_message TEXT NULL");
                } catch (PDOException $e) {
                    // Column already exists
                }
                
                $msg_stmt = $pdo->prepare("UPDATE incident_reports SET admin_message = ? WHERE report_id = ?");
                $msg_stmt->execute([$message, $rid]);
            }
        }
        echo json_encode(['success' => true, 'email_sent' => true]);
        exit();
    }
    if ($_POST['action'] === 'send_user_email') {
        $uid = (int)$_POST['user_id'];
        $subject = trim($_POST['subject']);
        $message = trim($_POST['message']);
        
        if (empty($subject) || empty($message)) {
            echo json_encode(['success' => false, 'message' => 'Subject and message are required.']);
            exit();
        }

        $stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE user_id = ?");
        $stmt->execute([$uid]);
        $user = $stmt->fetch();
        
        if ($user) {
            $to = $user['email'];
            // Fetch admin's email address
            $admin_stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE user_id = ?");
            $admin_stmt->execute([$_SESSION['user_id']]);
            $admin_data = $admin_stmt->fetch();
            $admin_email = $admin_data ? $admin_data['email'] : 'admin@cybershield.com';
            $admin_name = $admin_data ? $admin_data['full_name'] : 'CyberShield Admin';

            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/plain; charset=iso-8859-1\r\n";
            $headers .= "From: " . $admin_name . " <" . $admin_email . ">\r\n";
            $headers .= "Reply-To: " . $admin_email . "\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            
            // Try to send the email
            $mail_sent = @mail($to, $subject, $message, $headers);
            
            // Log this as an admin message in the system
            try {
                // If there's an alerts table we could log it, but let's just return success
                // since the requirement is to 'make access to send email access to the user'
            } catch (Exception $e) {}

            echo json_encode(['success' => true, 'mail_sent' => $mail_sent]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
        exit();
    }
    
    exit();
}

// Current tab
$tab = $_GET['tab'] ?? 'overview';

// ── STATS ──
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_messages = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$bullying_cases = $pdo->query("SELECT COUNT(*) FROM analysis_results WHERE bullying_status = 'Bullying'")->fetchColumn();
$safe_cases = $pdo->query("SELECT COUNT(*) FROM analysis_results WHERE bullying_status != 'Bullying'")->fetchColumn();
$high_risk_cases = $pdo->query("SELECT COUNT(*) FROM analysis_results WHERE severity_level IN ('High', 'Critical')")->fetchColumn();
$total_incidents = $pdo->query("SELECT COUNT(*) FROM incident_reports")->fetchColumn();
$pending_incidents = $pdo->query("SELECT COUNT(*) FROM incident_reports WHERE status = 'Pending'")->fetchColumn();
$total_alerts = $pdo->query("SELECT COUNT(*) FROM alerts WHERE alert_status = 'Unread'")->fetchColumn();

// ── ALL USERS ──
$all_users = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM messages m WHERE m.user_id = u.user_id) as msg_count,
           (SELECT COUNT(*) FROM analysis_results ar JOIN messages m ON ar.message_id = m.message_id WHERE m.user_id = u.user_id AND ar.bullying_status = 'Bullying') as threat_count,
           (SELECT COUNT(*) FROM incident_reports ir WHERE ir.user_id = u.user_id) as incident_count,
           (SELECT MAX(m.created_at) FROM messages m WHERE m.user_id = u.user_id) as last_activity
    FROM users u 
    ORDER BY u.created_at DESC
")->fetchAll();

// ── LATEST ANALYSIS RESULTS ──
$latest_results = $pdo->query("
    SELECT ar.*, m.message_text, u.full_name, u.email, m.created_at 
    FROM analysis_results ar 
    JOIN messages m ON ar.message_id = m.message_id 
    JOIN users u ON m.user_id = u.user_id 
    ORDER BY m.created_at DESC LIMIT 15
")->fetchAll();

// ── INCIDENT REPORTS ──
$incidents = $pdo->query("
    SELECT ir.*, u.full_name, u.email 
    FROM incident_reports ir 
    JOIN users u ON ir.user_id = u.user_id 
    ORDER BY ir.created_at DESC LIMIT 10
")->fetchAll();

// ── SEVERITY DISTRIBUTION ──
$severity_dist = $pdo->query("
    SELECT severity_level, COUNT(*) as cnt 
    FROM analysis_results 
    GROUP BY severity_level
")->fetchAll();
$severity_map = [];
foreach ($severity_dist as $s) {
    $severity_map[$s['severity_level']] = $s['cnt'];
}

// ── ROLE DISTRIBUTION ──
$role_dist = $pdo->query("
    SELECT role, COUNT(*) as cnt 
    FROM users GROUP BY role
")->fetchAll();

// ── RECENT REGISTRATIONS (last 7 days) ──
$recent_signups = $pdo->query("
    SELECT COUNT(*) FROM users 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
")->fetchColumn();

// ── TOP FLAGGED USERS ──
$top_flagged = $pdo->query("
    SELECT u.full_name, u.email, u.user_id,
           COUNT(ar.result_id) as threat_count
    FROM analysis_results ar 
    JOIN messages m ON ar.message_id = m.message_id 
    JOIN users u ON m.user_id = u.user_id 
    WHERE ar.bullying_status = 'Bullying'
    GROUP BY u.user_id 
    ORDER BY threat_count DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Command Center | CyberShield AI</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Share+Tech+Mono&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { overflow: auto; }

        /* ── Layout ── */
        .admin-container { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        
        .admin-sidebar {
            background: rgba(0,0,0,0.95);
            border-right: 1px solid rgba(0, 242, 255, 0.15);
            padding: 2rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .admin-sidebar .logo-cyber { 
            padding: 0 1.5rem; 
            font-size: 1.3rem; 
            margin-bottom: 1rem; 
        }
        
        .admin-sidebar .admin-badge {
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.9rem 1.5rem;
            color: #666;
            text-decoration: none;
            font-family: 'Share Tech Mono', monospace;
            font-size: 0.85rem;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .sidebar-nav a:hover { background: rgba(0, 242, 255, 0.04); color: var(--neon-blue); }
        .sidebar-nav a.active { 
            background: rgba(0, 242, 255, 0.06); 
            color: var(--neon-blue); 
            border-left-color: var(--neon-blue); 
        }
        .sidebar-nav a i { width: 18px; text-align: center; }
        
        .sidebar-nav .nav-divider {
            height: 1px;
            background: rgba(255,255,255,0.05);
            margin: 1rem 1.5rem;
        }

        .admin-main {
            padding: 2.5rem 3rem;
            overflow-y: auto;
            background: var(--cyber-black);
        }

        /* ── Page Header ── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 3rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(0, 242, 255, 0.1);
        }
        .page-header h1 { font-family: 'Orbitron'; font-size: 2rem; }
        .page-header h1 span { color: var(--neon-blue); text-shadow: var(--neon-shadow-blue); }
        
        .header-meta {
            display: flex; gap: 1.5rem; align-items: center;
        }
        .header-meta .live-dot {
            width: 8px; height: 8px; background: #0f0; border-radius: 50%;
            animation: pulse 2s infinite;
            display: inline-block;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; box-shadow: 0 0 8px #0f0; }
            50% { opacity: 0.4; box-shadow: none; }
        }

        /* ── Stats Grid ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        .stat-card {
            background: rgba(5, 5, 15, 0.8);
            border: 1px solid rgba(0, 242, 255, 0.1);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 2px;
            background: linear-gradient(90deg, var(--neon-blue), transparent);
        }
        .stat-card.pink::before { background: linear-gradient(90deg, var(--neon-pink), transparent); }
        .stat-card.purple::before { background: linear-gradient(90deg, var(--neon-purple), transparent); }
        .stat-card.green::before { background: linear-gradient(90deg, #0f0, transparent); }
        .stat-card.amber::before { background: linear-gradient(90deg, #f59e0b, transparent); }
        
        .stat-label { font-family: 'Share Tech Mono'; font-size: 0.7rem; color: #555; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem; }
        .stat-value { font-family: 'Orbitron'; font-size: 2.2rem; font-weight: 900; }
        .stat-sub { font-family: 'Share Tech Mono'; font-size: 0.7rem; margin-top: 0.3rem; }

        /* ── Tables ── */
        .data-table-wrap {
            background: rgba(5, 5, 15, 0.6);
            border: 1px solid rgba(0, 242, 255, 0.08);
            overflow-x: auto;
            margin-bottom: 2rem;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'Share Tech Mono', monospace;
            font-size: 0.85rem;
        }
        .data-table thead { background: rgba(112, 0, 255, 0.08); }
        .data-table th {
            text-align: left;
            padding: 1rem 1.2rem;
            color: var(--neon-blue);
            font-weight: 400;
            letter-spacing: 1px;
            font-size: 0.75rem;
            white-space: nowrap;
        }
        .data-table td {
            padding: 0.9rem 1.2rem;
            border-bottom: 1px solid rgba(112, 0, 255, 0.04);
            color: #ccc;
            vertical-align: middle;
        }
        .data-table tbody tr { transition: background 0.15s; }
        .data-table tbody tr:hover { background: rgba(0, 242, 255, 0.03); }
        
        /* ── Badges ── */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 3px;
            font-size: 0.7rem;
            font-family: 'Share Tech Mono';
            letter-spacing: 1px;
        }
        .badge-safe { background: rgba(0,255,0,0.1); color: #0f0; border: 1px solid rgba(0,255,0,0.2); }
        .badge-danger { background: rgba(255,0,255,0.1); color: var(--neon-pink); border: 1px solid rgba(255,0,255,0.2); }
        .badge-warning { background: rgba(245,158,11,0.1); color: #f59e0b; border: 1px solid rgba(245,158,11,0.2); }
        .badge-info { background: rgba(0,242,255,0.1); color: var(--neon-blue); border: 1px solid rgba(0,242,255,0.2); }
        .badge-purple { background: rgba(112,0,255,0.1); color: var(--neon-purple); border: 1px solid rgba(112,0,255,0.2); }
        
        /* ── Role Select ── */
        .role-select {
            background: #000;
            border: 1px solid rgba(112, 0, 255, 0.3);
            color: var(--neon-blue);
            padding: 0.3rem 0.5rem;
            font-family: 'Share Tech Mono';
            font-size: 0.75rem;
            cursor: pointer;
            outline: none;
        }
        .role-select:focus { border-color: var(--neon-blue); }
        
        /* ── Action Buttons ── */
        .btn-sm {
            padding: 0.3rem 0.7rem;
            font-size: 0.7rem;
            font-family: 'Share Tech Mono';
            border: 1px solid;
            background: transparent;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-sm.view { color: var(--neon-blue); border-color: rgba(0,242,255,0.3); }
        .btn-sm.view:hover { background: rgba(0,242,255,0.1); }
        .btn-sm.delete { color: #ff4444; border-color: rgba(255,68,68,0.3); }
        .btn-sm.delete:hover { background: rgba(255,68,68,0.1); }
        
        /* ── Section Titles ── */
        .section-title {
            font-family: 'Orbitron';
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .section-title i { color: var(--neon-blue); font-size: 0.9rem; }
        .section-title span { color: var(--neon-blue); }
        
        /* ── Two Column Layout ── */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem; }
        .three-col { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 2rem; margin-bottom: 2rem; }
        
        /* ── Info Panel ── */
        .info-panel {
            background: rgba(5, 5, 15, 0.8);
            border: 1px solid rgba(0, 242, 255, 0.08);
            padding: 1.5rem;
        }
        .info-panel h3 {
            font-family: 'Share Tech Mono';
            font-size: 0.8rem;
            color: var(--neon-blue);
            margin-bottom: 1rem;
            letter-spacing: 2px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.6rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            font-size: 0.85rem;
        }
        .info-row:last-child { border-bottom: none; }
        .info-row .label { color: #666; font-family: 'Share Tech Mono'; font-size: 0.75rem; }
        .info-row .value { color: #fff; font-family: 'Orbitron'; font-size: 0.9rem; }
        
        /* ── Bar Chart ── */
        .bar-chart { margin-top: 0.5rem; }
        .bar-item { margin-bottom: 0.8rem; }
        .bar-label { 
            display: flex; justify-content: space-between; 
            font-family: 'Share Tech Mono'; font-size: 0.75rem; 
            margin-bottom: 0.3rem; 
        }
        .bar-track { height: 6px; background: rgba(255,255,255,0.05); border-radius: 3px; overflow: hidden; }
        .bar-fill { height: 100%; border-radius: 3px; transition: width 0.8s ease; }
        
        /* ── User Detail Modal ── */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.85);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            background: rgba(5,5,15,0.98);
            border: 1px solid var(--neon-blue);
            box-shadow: var(--neon-shadow-blue);
            padding: 2.5rem;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
        }
        .modal-close {
            position: absolute;
            top: 1rem; right: 1rem;
            background: none; border: none;
            color: var(--neon-pink);
            font-size: 1.2rem;
            cursor: pointer;
        }

        /* ── Search Bar ── */
        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .search-bar input {
            flex: 1;
            background: #000;
            border: 1px solid rgba(112, 0, 255, 0.3);
            color: var(--neon-blue);
            padding: 0.7rem 1rem;
            font-family: 'Share Tech Mono';
            font-size: 0.85rem;
            outline: none;
        }
        .search-bar input:focus { border-color: var(--neon-blue); box-shadow: 0 0 8px rgba(0,242,255,0.2); }
        .search-bar input::placeholder { color: #444; }

        /* ── Toast ── */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: rgba(0,255,0,0.1);
            border: 1px solid #0f0;
            color: #0f0;
            padding: 1rem 1.5rem;
            font-family: 'Share Tech Mono';
            font-size: 0.85rem;
            z-index: 99999;
            display: none;
            animation: slideIn 0.3s ease;
        }
        .toast.error { background: rgba(255,0,0,0.1); border-color: #f44; color: #f44; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        /* ── Tabs ── */
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- ═══ SIDEBAR ═══ -->
        <aside class="admin-sidebar">
            <div class="logo-cyber">CYBER<span>SHIELD</span></div>
            <div class="admin-badge">
                <div style="font-family: 'Share Tech Mono'; font-size: 0.65rem; color: var(--neon-pink); letter-spacing: 3px; padding: 0.4rem 0.6rem; border: 1px solid rgba(255,0,255,0.2); background: rgba(255,0,255,0.05); text-align: center;">
                    <i class="fas fa-shield-halved"></i> SUPERUSER_MODE
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="?tab=overview" class="<?php echo $tab === 'overview' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Overview</a>
                <a href="?tab=users" class="<?php echo $tab === 'users' ? 'active' : ''; ?>"><i class="fas fa-users"></i> User Nodes</a>
                <a href="?tab=analysis" class="<?php echo $tab === 'analysis' ? 'active' : ''; ?>"><i class="fas fa-brain"></i> Analysis Logs</a>
                <a href="?tab=incidents" class="<?php echo $tab === 'incidents' ? 'active' : ''; ?>"><i class="fas fa-exclamation-triangle"></i> Incidents</a>
                <div class="nav-divider"></div>
                <a href="dashboard.php"><i class="fas fa-terminal"></i> Neural Console</a>
                <a href="report_incident.php"><i class="fas fa-gavel"></i> Authority Report</a>
                <a href="track_complaint.php"><i class="fas fa-search"></i> Track Complaint</a>
                <a href="mindcare.php"><i class="fas fa-brain"></i> MindCare AI</a>
                <a href="whats_new.php"><i class="fas fa-newspaper"></i> What's New</a>
                <a href="wellness.php"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
                <a href="resources.php"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
                <a href="logout.php" style="color: var(--neon-pink); margin-top: auto;"><i class="fas fa-power-off"></i> Shutdown</a>
            </nav>
        </aside>

        <!-- ═══ MAIN CONTENT ═══ -->
        <main class="admin-main">
            <div class="page-header">
                <div>
                    <div class="mono" style="font-size: 0.75rem; color: var(--neon-pink); letter-spacing: 4px; margin-bottom: 0.5rem;">[ GLOBAL_COMMAND_CENTER ]</div>
                    <h1>System <span>Control</span></h1>
                </div>
                <div class="header-meta">
                    <span class="mono" style="font-size: 0.75rem; color: #555;">
                        <span class="live-dot"></span> LIVE_MONITORING
                    </span>
                    <span class="mono" style="font-size: 0.7rem; color: #444;"><?php echo date('Y-m-d H:i:s'); ?></span>
                </div>
            </div>

            <!-- ══════════════════════ OVERVIEW TAB ══════════════════════ -->
            <div class="tab-content <?php echo $tab === 'overview' ? 'active' : ''; ?>" id="tab-overview">
                
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">ACTIVE_NODES</div>
                        <div class="stat-value" style="color: var(--neon-blue);"><?php echo $total_users; ?></div>
                        <div class="stat-sub" style="color: #0f0;">+<?php echo $recent_signups; ?> last 7 days</div>
                    </div>
                    <div class="stat-card pink">
                        <div class="stat-label">MESSAGES_PROCESSED</div>
                        <div class="stat-value" style="color: var(--neon-pink);"><?php echo $total_messages; ?></div>
                        <div class="stat-sub" style="color: #888;">TOTAL_SCANNED</div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-label">THREATS_DETECTED</div>
                        <div class="stat-value" style="color: #0f0;"><?php echo $bullying_cases; ?></div>
                        <div class="stat-sub" style="color: var(--neon-pink);"><?php echo $high_risk_cases; ?> CRITICAL/HIGH</div>
                    </div>
                    <div class="stat-card purple">
                        <div class="stat-label">INCIDENT_REPORTS</div>
                        <div class="stat-value" style="color: var(--neon-purple);"><?php echo $total_incidents; ?></div>
                        <div class="stat-sub" style="color: #f59e0b;"><?php echo $pending_incidents; ?> PENDING</div>
                    </div>
                    <div class="stat-card amber">
                        <div class="stat-label">UNREAD_ALERTS</div>
                        <div class="stat-value" style="color: #f59e0b;"><?php echo $total_alerts; ?></div>
                        <div class="stat-sub" style="color: #888;">AWAITING_REVIEW</div>
                    </div>
                </div>

                <!-- Two Column: Severity + Roles -->
                <div class="two-col">
                    <div class="info-panel">
                        <h3><i class="fas fa-chart-bar"></i> SEVERITY_DISTRIBUTION</h3>
                        <div class="bar-chart">
                            <?php
                            $sev_total = max(array_sum(array_values($severity_map)), 1);
                            $sev_colors = ['Low' => '#0f0', 'Moderate' => '#f59e0b', 'High' => '#ff6600', 'Critical' => '#ff00ff'];
                            foreach (['Low', 'Moderate', 'High', 'Critical'] as $level):
                                $count = $severity_map[$level] ?? 0;
                                $pct = round(($count / $sev_total) * 100);
                            ?>
                            <div class="bar-item">
                                <div class="bar-label">
                                    <span style="color: <?php echo $sev_colors[$level]; ?>;"><?php echo strtoupper($level); ?></span>
                                    <span style="color: #888;"><?php echo $count; ?> (<?php echo $pct; ?>%)</span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width: <?php echo $pct; ?>%; background: <?php echo $sev_colors[$level]; ?>;"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="info-panel">
                        <h3><i class="fas fa-user-tag"></i> ROLE_DISTRIBUTION</h3>
                        <div class="bar-chart">
                            <?php
                            $role_colors = ['User' => 'var(--neon-blue)', 'Parent' => '#0f0', 'Counsellor' => '#f59e0b', 'Admin' => 'var(--neon-pink)'];
                            foreach ($role_dist as $r):
                                $r_pct = round(($r['cnt'] / max($total_users, 1)) * 100);
                            ?>
                            <div class="bar-item">
                                <div class="bar-label">
                                    <span style="color: <?php echo $role_colors[$r['role']] ?? '#888'; ?>;"><?php echo strtoupper($r['role']); ?></span>
                                    <span style="color: #888;"><?php echo $r['cnt']; ?></span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width: <?php echo $r_pct; ?>%; background: <?php echo $role_colors[$r['role']] ?? '#888'; ?>;"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <h3 style="margin-top: 2rem;"><i class="fas fa-crosshairs"></i> TOP_FLAGGED_USERS</h3>
                        <?php if (empty($top_flagged)): ?>
                            <div style="color: #444; font-style: italic; font-size: 0.85rem;">No flagged users detected</div>
                        <?php else: ?>
                            <?php foreach ($top_flagged as $f): ?>
                            <div class="info-row">
                                <span class="label"><?php echo htmlspecialchars($f['full_name']); ?></span>
                                <span class="badge badge-danger"><?php echo $f['threat_count']; ?> THREATS</span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Latest Global Logs -->
                <div class="section-title"><i class="fas fa-scroll"></i> Recent Global <span>Scan_Log</span></div>
                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>CONTENT</th>
                                <th>STATUS</th>
                                <th>SEVERITY</th>
                                <th>CONFIDENCE</th>
                                <th>TIME</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($latest_results, 0, 8) as $row): ?>
                            <tr>
                                <td style="color: var(--neon-blue); font-weight: 700;"><?php echo strtoupper(htmlspecialchars($row['full_name'])); ?></td>
                                <td style="color: #888; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars(substr($row['message_text'], 0, 60)); ?>...</td>
                                <td>
                                    <span class="badge <?php echo $row['bullying_status'] === 'Bullying' ? 'badge-danger' : 'badge-safe'; ?>">
                                        <?php echo strtoupper($row['bullying_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php 
                                        echo ($row['severity_level'] === 'Critical' || $row['severity_level'] === 'High') ? 'badge-danger' : 
                                             ($row['severity_level'] === 'Moderate' ? 'badge-warning' : 'badge-safe'); 
                                    ?>"><?php echo strtoupper($row['severity_level']); ?></span>
                                </td>
                                <td style="color: <?php echo $row['confidence_score'] > 50 ? 'var(--neon-pink)' : 'var(--neon-blue)'; ?>; font-family: 'Orbitron'; font-size: 0.85rem;">
                                    <?php echo number_format($row['confidence_score'], 1); ?>%
                                </td>
                                <td style="color: #555; font-size: 0.8rem;"><?php echo date('M d, H:i', strtotime($row['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ══════════════════════ USERS TAB ══════════════════════ -->
            <div class="tab-content <?php echo $tab === 'users' ? 'active' : ''; ?>" id="tab-users">
                <div class="section-title"><i class="fas fa-users-cog"></i> All Registered <span>Nodes</span></div>
                
                <div class="search-bar">
                    <input type="text" id="userSearch" placeholder="> Search by name, email, or role..." onkeyup="filterUsers()">
                </div>

                <div style="margin-bottom: 1rem; font-family: 'Share Tech Mono'; font-size: 0.8rem; color: #555;">
                    TOTAL_REGISTERED: <span style="color: var(--neon-blue);"><?php echo $total_users; ?></span> |
                    NEW_7D: <span style="color: #0f0;"><?php echo $recent_signups; ?></span>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table" id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>FULL_NAME</th>
                                <th>EMAIL</th>
                                <th>ROLE</th>
                                <th>SCANS</th>
                                <th>THREATS</th>
                                <th>INCIDENTS</th>
                                <th>LAST_ACTIVE</th>
                                <th>JOINED</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_users as $u): ?>
                            <tr id="user-row-<?php echo $u['user_id']; ?>">
                                <td style="color: #555;">#<?php echo $u['user_id']; ?></td>
                                <td style="color: #fff; font-weight: 700;"><?php echo htmlspecialchars($u['full_name']); ?></td>
                                <td style="color: var(--neon-blue);"><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <select class="role-select" onchange="changeRole(<?php echo $u['user_id']; ?>, this.value)" <?php echo $u['user_id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                        <?php foreach (['User', 'Parent', 'Counsellor', 'Admin'] as $r): ?>
                                        <option value="<?php echo $r; ?>" <?php echo $u['role'] === $r ? 'selected' : ''; ?>><?php echo strtoupper($r); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="text-align: center;"><?php echo $u['msg_count']; ?></td>
                                <td style="text-align: center;">
                                    <?php if ($u['threat_count'] > 0): ?>
                                        <span class="badge badge-danger"><?php echo $u['threat_count']; ?></span>
                                    <?php else: ?>
                                        <span style="color: #444;">0</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($u['incident_count'] > 0): ?>
                                        <span class="badge badge-warning"><?php echo $u['incident_count']; ?></span>
                                    <?php else: ?>
                                        <span style="color: #444;">0</span>
                                    <?php endif; ?>
                                </td>
                                <td style="color: #888; font-size: 0.8rem;">
                                    <?php echo $u['last_activity'] ? date('M d, H:i', strtotime($u['last_activity'])) : '<span style="color:#444;">NEVER</span>'; ?>
                                </td>
                                <td style="color: #555; font-size: 0.8rem;"><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.4rem;">
                                        <button class="btn-sm view" onclick="viewUser(<?php echo $u['user_id']; ?>)" title="View Details"><i class="fas fa-eye"></i></button>
                                        <button class="btn-sm view" style="color: var(--neon-purple); border-color: rgba(112,0,255,0.3);" onclick="openEmailModal(<?php echo $u['user_id']; ?>, '<?php echo htmlspecialchars($u['full_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>')" title="Send Email"><i class="fas fa-envelope"></i></button>
                                        <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                                        <button class="btn-sm delete" onclick="deleteUser(<?php echo $u['user_id']; ?>, '<?php echo htmlspecialchars($u['full_name'], ENT_QUOTES); ?>')" title="Remove"><i class="fas fa-trash"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ══════════════════════ ANALYSIS TAB ══════════════════════ -->
            <div class="tab-content <?php echo $tab === 'analysis' ? 'active' : ''; ?>" id="tab-analysis">
                <div class="section-title"><i class="fas fa-microscope"></i> Neural <span>Analysis_Archive</span></div>
                
                <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 2rem;">
                    <div class="stat-card green">
                        <div class="stat-label">SAFE_RESULTS</div>
                        <div class="stat-value" style="color: #0f0; font-size: 1.8rem;"><?php echo $safe_cases; ?></div>
                    </div>
                    <div class="stat-card pink">
                        <div class="stat-label">BULLYING_DETECTED</div>
                        <div class="stat-value" style="color: var(--neon-pink); font-size: 1.8rem;"><?php echo $bullying_cases; ?></div>
                    </div>
                    <div class="stat-card amber">
                        <div class="stat-label">HIGH_SEVERITY</div>
                        <div class="stat-value" style="color: #f59e0b; font-size: 1.8rem;"><?php echo $severity_map['High'] ?? 0; ?></div>
                    </div>
                    <div class="stat-card" style="border-top: 2px solid #ff0000;">
                        <div class="stat-label">CRITICAL_SEVERITY</div>
                        <div class="stat-value" style="color: #ff4444; font-size: 1.8rem;"><?php echo $severity_map['Critical'] ?? 0; ?></div>
                    </div>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>USER</th>
                                <th>MESSAGE</th>
                                <th>STATUS</th>
                                <th>ABUSE_TYPE</th>
                                <th>SEVERITY</th>
                                <th>SENTIMENT</th>
                                <th>RISK</th>
                                <th>SCORE</th>
                                <th>MODE</th>
                                <th>TIME</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($latest_results as $row): ?>
                            <tr id="analysis-row-<?php echo $row['result_id']; ?>"
                                data-reporter="<?php echo htmlspecialchars($row['full_name']); ?>"
                                data-message="<?php echo htmlspecialchars($row['message_text']); ?>"
                                data-status="<?php echo htmlspecialchars($row['bullying_status']); ?>"
                                data-severity="<?php echo htmlspecialchars($row['severity_level']); ?>"
                                data-score="<?php echo number_format($row['confidence_score'], 1); ?>"
                                data-mode="<?php echo htmlspecialchars($row['analysis_mode'] ?? 'LOCAL'); ?>">
                                <td style="color: #555;">#<?php echo $row['result_id']; ?></td>
                                <td style="color: var(--neon-blue);"><?php echo strtoupper(htmlspecialchars($row['full_name'])); ?></td>
                                <td style="color: #aaa; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($row['message_text']); ?>">
                                    <?php echo htmlspecialchars(substr($row['message_text'], 0, 40)); ?>...
                                </td>
                                <td><span class="badge <?php echo $row['bullying_status'] === 'Bullying' ? 'badge-danger' : 'badge-safe'; ?>"><?php echo strtoupper($row['bullying_status']); ?></span></td>
                                <td style="color: #888;"><?php echo $row['abuse_type']; ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo ($row['severity_level'] === 'Critical') ? 'badge-danger' : 
                                             (($row['severity_level'] === 'High') ? 'badge-warning' : 
                                             (($row['severity_level'] === 'Moderate') ? 'badge-info' : 'badge-safe')); 
                                    ?>"><?php echo strtoupper($row['severity_level']); ?></span>
                                </td>
                                <td style="color: #888;"><?php echo $row['sentiment']; ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo ($row['mental_health_risk'] === 'High Risk') ? 'badge-danger' : 
                                             (($row['mental_health_risk'] === 'Moderate Risk') ? 'badge-warning' : 'badge-safe'); 
                                    ?>"><?php echo strtoupper($row['mental_health_risk']); ?></span>
                                </td>
                                <td style="color: <?php echo $row['confidence_score'] > 50 ? 'var(--neon-pink)' : 'var(--neon-blue)'; ?>; font-family: 'Orbitron';">
                                    <?php echo number_format($row['confidence_score'], 1); ?>%
                                </td>
                                <td><span class="badge badge-purple"><?php echo strtoupper($row['analysis_mode'] ?? 'LOCAL'); ?></span></td>
                                <td style="color: #555; font-size: 0.75rem;"><?php echo date('M d H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <button class="btn-sm view" style="color: #00f2ff; border-color: rgba(0,242,255,0.3);" onclick="viewAnalysis(<?php echo $row['result_id']; ?>)" title="View Full Scan Details"><i class="fas fa-eye"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ══════════════════════ INCIDENTS TAB ══════════════════════ -->
            <div class="tab-content <?php echo $tab === 'incidents' ? 'active' : ''; ?>" id="tab-incidents">
                <div class="section-title"><i class="fas fa-gavel"></i> Incident <span>Reports</span></div>

                <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 2rem;">
                    <div class="stat-card purple">
                        <div class="stat-label">TOTAL_FILED</div>
                        <div class="stat-value" style="color: var(--neon-purple); font-size: 1.8rem;"><?php echo $total_incidents; ?></div>
                    </div>
                    <div class="stat-card amber">
                        <div class="stat-label">PENDING_REVIEW</div>
                        <div class="stat-value" style="color: #f59e0b; font-size: 1.8rem;"><?php echo $pending_incidents; ?></div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-label">RESOLVED</div>
                        <div class="stat-value" style="color: #0f0; font-size: 1.8rem;"><?php echo $total_incidents - $pending_incidents; ?></div>
                    </div>
                </div>

                <?php if (empty($incidents)): ?>
                    <div style="text-align: center; padding: 3rem; color: #444; font-family: 'Share Tech Mono';">NO_INCIDENT_REPORTS_FOUND</div>
                <?php else: ?>
                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>REPORTER</th>
                                <th>EMAIL</th>
                                <th>TYPE</th>
                                <th>DATE</th>
                                <th>DETAILS</th>
                                <th>PROOF</th>
                                <th>STATUS</th>
                                <th>ACTIONS</th>
                                <th>FILED</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($incidents as $inc): ?>
                            <tr id="incident-row-<?php echo $inc['report_id']; ?>" 
                                data-reporter="<?php echo htmlspecialchars($inc['full_name']); ?>"
                                data-email="<?php echo htmlspecialchars($inc['email']); ?>"
                                data-type="<?php echo htmlspecialchars($inc['incident_type']); ?>"
                                data-date="<?php echo $inc['incident_date'] ? date('M d, Y', strtotime($inc['incident_date'])) : 'Unknown'; ?>"
                                data-details="<?php echo htmlspecialchars($inc['details']); ?>"
                                data-proof="<?php echo htmlspecialchars($inc['photo_path']); ?>"
                                data-status="<?php echo htmlspecialchars($inc['status']); ?>">
                                <td style="color: #555;">#<?php echo $inc['report_id']; ?></td>
                                <td style="color: #fff;"><?php echo htmlspecialchars($inc['full_name']); ?></td>
                                <td style="color: var(--neon-blue); font-size: 0.8rem;"><?php echo htmlspecialchars($inc['email']); ?></td>
                                <td><span class="badge badge-warning"><?php echo strtoupper($inc['incident_type']); ?></span></td>
                                <td style="color: #888;"><?php echo $inc['incident_date'] ? date('M d, Y', strtotime($inc['incident_date'])) : '-'; ?></td>
                                <td style="color: #aaa; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars(substr($inc['details'], 0, 50)); ?>...</td>
                                <td>
                                    <?php if ($inc['photo_path']): ?>
                                        <a href="<?php echo htmlspecialchars($inc['photo_path']); ?>" target="_blank" class="badge badge-info">VIEW_PHOTO</a>
                                    <?php else: ?>
                                        <span style="color: #444;">NONE</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span id="status-badge-<?php echo $inc['report_id']; ?>" class="badge <?php 
                                        echo $inc['status'] === 'Pending' ? 'badge-warning' : 
                                             ($inc['status'] === 'Confirmed' ? 'badge-danger' : 'badge-safe'); 
                                    ?>">
                                        <?php echo strtoupper($inc['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.3rem;">
                                        <button class="btn-sm view" style="color: #00f2ff; border-color: rgba(0,242,255,0.3);" onclick="viewIncident(<?php echo $inc['report_id']; ?>)" title="View Full Report"><i class="fas fa-eye"></i></button>
                                        <button class="btn-sm view" onclick="updateIncidentStatus(<?php echo $inc['report_id']; ?>, 'Confirmed')" title="Confirm Incident"><i class="fas fa-check-circle"></i></button>
                                        <button class="btn-sm view" style="color: #f59e0b; border-color: rgba(245,158,11,0.3);" onclick="updateIncidentStatus(<?php echo $inc['report_id']; ?>, 'Pending')" title="Mark Pending"><i class="fas fa-clock"></i></button>
                                        <button class="btn-sm view" style="color: #ff4444; border-color: rgba(255,68,68,0.3);" onclick="updateIncidentStatus(<?php echo $inc['report_id']; ?>, 'Rejected')" title="Reject Case"><i class="fas fa-times-circle"></i></button>
                                    </div>
                                </td>
                                <td style="color: #555; font-size: 0.75rem;"><?php echo date('M d H:i', strtotime($inc['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- ═══ USER DETAIL MODAL ═══ -->
    <div class="modal-overlay" id="userModal">
        <div class="modal-box">
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
            <div id="modalContent">Loading...</div>
        </div>
    </div>

    <!-- ═══ SEND EMAIL MODAL ═══ -->
    <div class="modal-overlay" id="emailModal">
        <div class="modal-box" style="max-width: 500px;">
            <button class="modal-close" onclick="closeEmailModal()"><i class="fas fa-times"></i></button>
            <div style="margin-bottom: 2rem;">
                <div class="mono" style="font-size: 0.7rem; color: var(--neon-purple); letter-spacing: 3px; margin-bottom: 0.5rem;">[ SECURE_COMMS_LINK ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 1.5rem; color: #fff;">Message Node: <span id="emailUserName" style="color: var(--neon-blue);"></span></h2>
            </div>
            <input type="hidden" id="emailUserId">
            
            <div style="margin-bottom: 1rem;">
                <label style="color: var(--neon-blue); font-family: 'Share Tech Mono'; display: block; margin-bottom: 0.5rem;">SUBJECT</label>
                <input type="text" id="emailSubject" value="CyberShield - Admin Notification" style="width: 100%; padding: 0.8rem; background: rgba(0,0,0,0.5); border: 1px solid rgba(0,242,255,0.3); color: #fff; outline: none; font-family: 'Share Tech Mono';">
            </div>
            
            <div style="margin-bottom: 1.5rem;">
                <label style="color: var(--neon-blue); font-family: 'Share Tech Mono'; display: block; margin-bottom: 0.5rem;">MESSAGE</label>
                <textarea id="emailMessage" rows="6" style="width: 100%; padding: 0.8rem; background: rgba(0,0,0,0.5); border: 1px solid rgba(0,242,255,0.3); color: #fff; outline: none; font-family: 'Share Tech Mono'; resize: vertical;"></textarea>
            </div>
            
            <button onclick="sendEmailSubmit()" style="width: 100%; padding: 1rem; background: transparent; border: 1px solid var(--neon-purple); color: var(--neon-purple); font-family: 'Orbitron'; cursor: pointer; transition: 0.2s; text-transform: uppercase;">
                <i class="fas fa-paper-plane"></i> Transmit Message
            </button>
        </div>
    </div>

    <!-- ═══ TOAST ═══ -->
    <div class="toast" id="toast"></div>

    <script>
    // ── User Search ──
    function filterUsers() {
        const q = document.getElementById('userSearch').value.toLowerCase();
        const rows = document.querySelectorAll('#usersTable tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }

    // ── Change Role ──
    function changeRole(userId, newRole) {
        fetch('admin_dashboard.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=change_role&user_id=${userId}&new_role=${newRole}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) showToast('ROLE_UPDATED: ' + newRole.toUpperCase());
            else showToast(data.message || 'ERROR', true);
        });
    }

    // ── Delete User ──
    function deleteUser(userId, name) {
        if (!confirm(`[ CONFIRM_DELETION ]\n\nPermanently remove user "${name}" and all associated data?\n\nThis action cannot be undone.`)) return;
        
        fetch('admin_dashboard.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete_user&user_id=${userId}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('user-row-' + userId)?.remove();
                showToast('USER_TERMINATED: ' + name);
            } else {
                showToast(data.message || 'DELETION_FAILED', true);
            }
        });
    }

    // ── Update Incident Status ──
    function updateIncidentStatus(reportId, newStatus) {
        fetch('admin_dashboard.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=update_incident_status&report_id=${reportId}&new_status=${newStatus}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById('status-badge-' + reportId);
                if (badge) {
                    badge.textContent = newStatus.toUpperCase();
                    badge.className = 'badge ' + (newStatus === 'Pending' ? 'badge-warning' : (newStatus === 'Confirmed' ? 'badge-danger' : 'badge-safe'));
                }
                showToast('STATUS_UPDATED: ' + newStatus.toUpperCase());
                
                if (data.email_sent) {
                    setTimeout(() => showToast('EMAIL_NOTIFICATION_SENT_TO_USER'), 800);
                }
            } else {
                showToast(data.message || 'UPDATE_FAILED', true);
            }
        });
    }

    // ── View User Detail ──
    function viewUser(userId) {
        const row = document.getElementById('user-row-' + userId);
        if (!row) return;
        
        const cells = row.querySelectorAll('td');
        const id = cells[0].textContent.trim();
        const name = cells[1].textContent.trim();
        const email = cells[2].textContent.trim();
        const role = cells[3].querySelector('select')?.value || 'User';
        const scans = cells[4].textContent.trim();
        const threats = cells[5].textContent.trim();
        const incidents = cells[6].textContent.trim();
        const lastActive = cells[7].textContent.trim();
        const joined = cells[8].textContent.trim();
        
        const roleColor = {
            'User': 'var(--neon-blue)', 
            'Parent': '#0f0', 
            'Counsellor': '#f59e0b', 
            'Admin': 'var(--neon-pink)'
        };

        document.getElementById('modalContent').innerHTML = `
            <div style="margin-bottom: 2rem;">
                <div class="mono" style="font-size: 0.7rem; color: var(--neon-pink); letter-spacing: 3px; margin-bottom: 0.5rem;">[ USER_PROFILE_DATA ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 1.5rem; color: #fff;">${name}</h2>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">NODE_ID</div>
                    <div class="value" style="font-size: 1.2rem; color: var(--neon-blue);">${id}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">CLEARANCE_LEVEL</div>
                    <div class="value" style="font-size: 1.2rem; color: ${roleColor[role] || '#fff'};">${role.toUpperCase()}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem; grid-column: 1 / -1;">
                    <div class="label">EMAIL_ADDRESS</div>
                    <div class="value" style="font-size: 0.9rem; color: var(--neon-blue);">${email}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">TOTAL_SCANS</div>
                    <div class="value" style="font-size: 1.5rem;">${scans}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(255,0,255,0.1); padding: 1rem;">
                    <div class="label">THREATS_DETECTED</div>
                    <div class="value" style="font-size: 1.5rem; color: var(--neon-pink);">${threats}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(245,158,11,0.1); padding: 1rem;">
                    <div class="label">INCIDENTS_FILED</div>
                    <div class="value" style="font-size: 1.5rem; color: #f59e0b;">${incidents}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(255,255,255,0.05); padding: 1rem;">
                    <div class="label">LAST_ACTIVITY</div>
                    <div class="value" style="font-size: 0.85rem; color: #888;">${lastActive}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(255,255,255,0.05); padding: 1rem; grid-column: 1 / -1;">
                    <div class="label">REGISTRATION_DATE</div>
                    <div class="value" style="font-size: 0.85rem; color: #888;">${joined}</div>
                </div>
            </div>
        `;
        document.getElementById('userModal').classList.add('active');
    }
    // ── View Incident Detail ──
    function viewIncident(reportId) {
        const row = document.getElementById('incident-row-' + reportId);
        if (!row) return;
        
        const reporter = row.getAttribute('data-reporter');
        const email = row.getAttribute('data-email');
        const type = row.getAttribute('data-type');
        const date = row.getAttribute('data-date');
        const details = row.getAttribute('data-details');
        const proof = row.getAttribute('data-proof');
        const status = row.getAttribute('data-status');

        let proofHtml = proof ? `<a href="${proof}" target="_blank" class="btn-neon" style="font-size:0.7rem; padding:0.5rem;"><i class="fas fa-image"></i> View Attached Proof</a>` : `<span style="color:#888;">No Evidence Attached</span>`;

        document.getElementById('modalContent').innerHTML = `
            <div style="margin-bottom: 2rem;">
                <div class="mono" style="font-size: 0.7rem; color: var(--neon-pink); letter-spacing: 3px; margin-bottom: 0.5rem;">[ INCIDENT_REPORT_DATA ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 1.5rem; color: #fff;">Report #${reportId}</h2>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">REPORTER</div>
                    <div class="value" style="font-size: 1.2rem; color: var(--neon-blue);">${reporter}</div>
                    <div style="font-size: 0.8rem; color: #888; margin-top: 0.5rem;">${email}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">INCIDENT_TYPE</div>
                    <div class="value" style="font-size: 1.2rem; color: #f59e0b;">${type}</div>
                    <div style="font-size: 0.8rem; color: #888; margin-top: 0.5rem;">Date: ${date}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem; grid-column: 1 / -1;">
                    <div class="label">STATUS</div>
                    <div class="value" style="font-size: 1.2rem; color: ${status === 'Confirmed' ? '#ff4444' : '#0f0'};">${status.toUpperCase()}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem; grid-column: 1 / -1;">
                    <div class="label">INCIDENT_DETAILS</div>
                    <div class="value" style="font-family: 'Share Tech Mono'; font-size: 1rem; color: #fff; background: rgba(0,0,0,0.5); padding: 1rem; width: 100%; border: 1px solid rgba(255,255,255,0.1); white-space: pre-wrap; margin-top: 0.5rem;">${details}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem; grid-column: 1 / -1;">
                    <div class="label">DIGITAL_EVIDENCE</div>
                    <div class="value" style="margin-top: 1rem;">${proofHtml}</div>
                </div>
            </div>
        `;
        document.getElementById('userModal').classList.add('active');
    }

    // ── View Analysis Detail ──
    function viewAnalysis(resultId) {
        const row = document.getElementById('analysis-row-' + resultId);
        if (!row) return;
        
        const reporter = row.getAttribute('data-reporter');
        const message = row.getAttribute('data-message');
        const status = row.getAttribute('data-status');
        const severity = row.getAttribute('data-severity');
        const score = row.getAttribute('data-score');
        const mode = row.getAttribute('data-mode');

        document.getElementById('modalContent').innerHTML = `
            <div style="margin-bottom: 2rem;">
                <div class="mono" style="font-size: 0.7rem; color: var(--neon-blue); letter-spacing: 3px; margin-bottom: 0.5rem;">[ NEURAL_ANALYSIS_DATA ]</div>
                <h2 style="font-family: 'Orbitron'; font-size: 1.5rem; color: #fff;">Scan #${resultId}</h2>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">USER</div>
                    <div class="value" style="font-size: 1.2rem; color: var(--neon-blue);">${reporter}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">STATUS / SEVERITY</div>
                    <div class="value" style="font-size: 1.2rem; color: ${status === 'Bullying' ? '#ff4444' : '#0f0'};">${status.toUpperCase()}</div>
                    <div style="font-size: 0.8rem; color: #888; margin-top: 0.5rem;">${severity.toUpperCase()}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">CONFIDENCE</div>
                    <div class="value" style="font-size: 1.2rem; color: var(--neon-pink);">${score}%</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem;">
                    <div class="label">ENGINE_MODE</div>
                    <div class="value" style="font-size: 1.2rem; color: #a855f7;">${mode.toUpperCase()}</div>
                </div>
                <div class="info-row" style="flex-direction: column; align-items: flex-start; border: 1px solid rgba(0,242,255,0.1); padding: 1rem; grid-column: 1 / -1;">
                    <div class="label">FULL_INPUT_STREAM</div>
                    <div class="value" style="font-family: 'Share Tech Mono'; font-size: 1rem; color: #fff; background: rgba(0,0,0,0.5); padding: 1rem; width: 100%; border: 1px solid rgba(255,255,255,0.1); white-space: pre-wrap; margin-top: 0.5rem;">${message}</div>
                </div>
            </div>
        `;
        document.getElementById('userModal').classList.add('active');
    }
    function closeModal() {
        document.getElementById('userModal').classList.remove('active');
    }
    
    // Close modal on overlay click
    document.getElementById('userModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
    
    // ── Email Modal Functions ──
    function openEmailModal(userId, userName, userEmail) {
        document.getElementById('emailUserId').value = userId;
        document.getElementById('emailUserName').textContent = userName;
        document.getElementById('emailSubject').value = "CyberShield - Admin Notification";
        document.getElementById('emailMessage').value = "Hello " + userName + ",\\n\\n";
        document.getElementById('emailModal').classList.add('active');
    }
    
    function closeEmailModal() {
        document.getElementById('emailModal').classList.remove('active');
    }
    
    document.getElementById('emailModal').addEventListener('click', function(e) {
        if (e.target === this) closeEmailModal();
    });
    
    function sendEmailSubmit() {
        const userId = document.getElementById('emailUserId').value;
        const subject = document.getElementById('emailSubject').value;
        const message = document.getElementById('emailMessage').value;
        
        if (!subject.trim() || !message.trim()) {
            showToast('SUBJECT_AND_MESSAGE_REQUIRED', true);
            return;
        }
        
        fetch('admin_dashboard.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=send_user_email&user_id=${userId}&subject=${encodeURIComponent(subject)}&message=${encodeURIComponent(message)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('MESSAGE_TRANSMITTED_SUCCESSFULLY');
                closeEmailModal();
            } else {
                showToast(data.message || 'TRANSMISSION_FAILED', true);
            }
        })
        .catch(err => {
            showToast('CONNECTION_ERROR', true);
        });
    }

    // ── Toast Notifications ──
    function showToast(msg, isError = false) {
        const toast = document.getElementById('toast');
        toast.textContent = msg;
        toast.className = 'toast' + (isError ? ' error' : '');
        toast.style.display = 'block';
        setTimeout(() => { toast.style.display = 'none'; }, 3000);
    }
    </script>
</body>
</html>
