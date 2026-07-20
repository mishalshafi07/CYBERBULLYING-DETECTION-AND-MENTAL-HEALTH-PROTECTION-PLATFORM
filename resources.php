<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$full_name = $_SESSION['full_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Protocols | CyberShield</title>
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
        .resource-card { background: rgba(10, 10, 20, 0.8); border: 1px solid rgba(112, 0, 255, 0.3); padding: 2rem; margin-bottom: 2rem; position: relative; }
    </style>
</head>
<body>
    <div class="console-container">
        <aside class="sidebar-hud">
            <div class="logo-cyber" style="font-size: 1.4rem; margin-bottom: 4rem;">CYBER<span>SHIELD</span></div>
            <a href="dashboard.php"      class="nav-link"><i class="fas fa-terminal"></i> Neural Console</a>
            <a href="report_incident.php" class="nav-link"><i class="fas fa-gavel"></i> Authority Report</a>
            <a href="track_complaint.php" class="nav-link"><i class="fas fa-search"></i> Track Complaint</a>
            <a href="mindcare.php"       class="nav-link"><i class="fas fa-brain"></i> MindCare AI</a>
            <a href="whats_new.php"      class="nav-link"><i class="fas fa-newspaper"></i> What's New</a>
            <a href="wellness.php"       class="nav-link"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
            <a href="resources.php"      class="nav-link active"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
            <a href="logout.php"         class="nav-link" style="margin-top: auto; color: var(--neon-pink);"><i class="fas fa-power-off"></i> Terminate Session</a>
        </aside>

        <main class="main-viewport" style="position: relative;">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
            <header style="margin-bottom: 4rem; border-bottom: 1px solid rgba(0,242,255,0.1); padding-bottom: 2rem;">
                <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem;">[ EXTERNAL_RESOURCES ]</div>
                <h1 style="font-family: 'Orbitron'; font-size: 2.5rem;">Safety <span>Protocols</span></h1>
            </header>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <section class="resource-card" style="border-left: 4px solid var(--neon-pink);">
                    <div class="mono" style="color: var(--neon-pink); margin-bottom: 2rem;">> Emergency_Helplines</div>
                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 1rem;">
                            <span style="color: #888;">National Cybercrime Helpline</span>
                            <span style="color: var(--neon-pink); font-family: 'Orbitron';">1930</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 1rem;">
                            <span style="color: #888;">Child Helpline</span>
                            <span style="color: var(--neon-pink); font-family: 'Orbitron';">1098</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 1rem;">
                            <span style="color: #888;">Women Helpline</span>
                            <span style="color: var(--neon-pink); font-family: 'Orbitron';">1091</span>
                        </div>
                    </div>
                </section>

                <section class="resource-card" style="border-left: 4px solid var(--neon-blue);">
                    <div class="mono" style="color: var(--neon-blue); margin-bottom: 2rem;">> Online_Safety_Resources</div>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <a href="https://cybercrime.gov.in" target="_blank" class="btn-neon" style="font-size: 0.8rem; padding: 1rem;">Visit Cybercrime.gov.in</a>
                        <a href="https://www.unicef.org/stories/how-to-stop-cyberbullying" target="_blank" class="btn-neon pink" style="font-size: 0.8rem; padding: 1rem;"><i class="fas fa-globe" style="margin-right:0.5rem;"></i>Cyberbullying — UNICEF</a>
                    </div>
                </section>
            </div>
            
            <div class="hud-card" style="margin-top: 2rem; border-color: var(--neon-purple);">
                <div class="mono" style="color: var(--neon-purple); margin-bottom: 1rem;">[ ADVISORY_NOTICE ]</div>
                <p style="color: #666; font-size: 0.9rem; line-height: 1.6;">If you are experiencing severe cyberbullying or online harassment, please use the 1930 helpline immediately. Document all communications identified by CyberShield AI as evidence for your report.</p>
            </div>
        </main>
    </div>
</body>
</html>

