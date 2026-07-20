<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$role = $_SESSION['role'];

// Fetch stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM messages WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_scans = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM analysis_results ar JOIN messages m ON ar.message_id = m.message_id WHERE m.user_id = ? AND ar.bullying_status = 'Bullying'");
$stmt->execute([$user_id]);
$bullying_found = $stmt->fetch()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neural Console | CyberShield</title>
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
        .scan-module { background: rgba(10, 10, 20, 0.8); border: 1px solid var(--neon-blue); padding: 2.5rem; position: relative; }
        textarea { width: 100%; height: 200px; background: #000; border: 1px solid var(--neon-purple); color: var(--neon-blue); padding: 1.5rem; font-family: 'Share Tech Mono'; outline: none; margin-bottom: 2rem; }
    </style>
</head>
<body>
    <div class="console-container">
        <aside class="sidebar-hud">
            <div class="logo-cyber" style="font-size: 1.4rem; margin-bottom: 4rem;">CYBER<span>SHIELD</span></div>
            <a href="dashboard.php" class="nav-link active"><i class="fas fa-terminal"></i> Neural Console</a>
            <a href="report_incident.php" class="nav-link"><i class="fas fa-gavel"></i> Authority Report</a>
            <a href="track_complaint.php" class="nav-link"><i class="fas fa-search"></i> Track Complaint</a>
            <a href="mindcare.php" class="nav-link"><i class="fas fa-brain"></i> MindCare AI</a>
            <a href="whats_new.php" class="nav-link"><i class="fas fa-newspaper"></i> What's New</a>
            <a href="wellness.php" class="nav-link"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
            <a href="resources.php" class="nav-link"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
            <a href="logout.php" class="nav-link" style="margin-top: auto; color: var(--neon-pink);"><i class="fas fa-power-off"></i> Terminate Session</a>
        </aside>

        <main class="main-viewport" style="position: relative;">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
            <header style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 4rem; border-bottom: 1px solid rgba(0,242,255,0.1); padding-bottom: 2rem;">
                <div>
                    <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem;">[ OPERATIVE_COMMAND ]</div>
                    <h1 style="font-family: 'Orbitron'; font-size: 2.5rem;">Welcome, <span><?php echo htmlspecialchars($full_name); ?></span></h1>
                </div>
                <div class="mono" style="font-size: 0.8rem; color: var(--neon-blue); border: 1px solid var(--neon-blue); padding: 0.5rem 1rem;">
                    CLEARANCE: <span style="color: #fff;"><?php echo strtoupper($role); ?></span>
                </div>
            </header>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 4rem;">
                <div class="hud-card">
                    <div class="mono" style="font-size: 0.7rem;">TOTAL_SCANS_LOGGED</div>
                    <div style="font-family: 'Orbitron'; font-size: 2.5rem; color: var(--neon-blue);"><?php echo $total_scans; ?></div>
                </div>
                <div class="hud-card pink">
                    <div class="mono" style="font-size: 0.7rem;">NEURAL_THREATS_DETECTED</div>
                    <div style="font-family: 'Orbitron'; font-size: 2.5rem; color: var(--neon-pink);"><?php echo $bullying_found; ?></div>
                </div>
            </div>

            <section class="scan-module" style="margin-bottom: 3rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <div class="mono">> Neural_Inquiry_Input</div>
                    <div id="engine-status" class="mono" style="font-size: 0.75rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span id="status-dot" style="width: 8px; height: 8px; border-radius: 50%; background: #888; display: inline-block;"></span>
                        <span id="status-text" style="color: #888;">CHECKING ENGINE...</span>
                    </div>
                </div>
                <form action="process_analysis.php" method="POST">
                    <textarea name="message_text" placeholder="Paste data stream here for neural analysis..."></textarea>
                    <button type="submit" class="btn-neon" style="width: auto; padding-left: 4rem; padding-right: 4rem;">EXECUTE_ANALYSIS</button>
                </form>
            </section>

            <style>
                @keyframes pulse-green { 
                    0%, 100% { box-shadow: 0 0 0 0 rgba(0,255,100,0.6); } 
                    50% { box-shadow: 0 0 0 5px rgba(0,255,100,0); } 
                }
                .engine-online { background: #0f0 !important; animation: pulse-green 2s infinite; }
                .engine-offline { background: #ff8c00 !important; }
            </style>

            <script>
            // Live Neural Engine status check
            (function() {
                const dot = document.getElementById('status-dot');
                const text = document.getElementById('status-text');
                
                fetch('check_engine_status.php')
                    .then(r => r.json())
                    .then(data => {
                        if (data.online) {
                            dot.className = 'engine-online';
                            text.style.color = '#0f0';
                            text.textContent = 'NEURAL ENGINE ONLINE';
                        } else {
                            dot.className = 'engine-offline';
                            text.style.color = '#ff8c00';
                            text.textContent = 'DETERMINISTIC MODE';
                        }
                    })
                    .catch(() => {
                        dot.className = 'engine-offline';
                        text.style.color = '#ff8c00';
                        text.textContent = 'DETERMINISTIC MODE';
                    });
            })();
            </script>

            <section class="scan-history">
                <div class="mono" style="margin-bottom: 1.5rem; color: #888;">> Recent_Neural_Logs</div>
                <div style="background: rgba(10, 10, 20, 0.5); border: 1px solid rgba(0, 242, 255, 0.1); padding: 1rem;">
                    <table style="width: 100%; border-collapse: collapse; font-family: 'Share Tech Mono';">
                        <thead>
                            <tr style="text-align: left; color: var(--neon-blue); border-bottom: 1px solid rgba(0, 242, 255, 0.2);">
                                <th style="padding: 1rem;">TIMESTAMP</th>
                                <th style="padding: 1rem;">PREVIEW</th>
                                <th style="padding: 1rem;">TOXICITY</th>
                                <th style="padding: 1rem;">STATUS</th>
                                <th style="padding: 1rem;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare("SELECT ar.*, m.message_text, m.created_at 
                                                  FROM analysis_results ar 
                                                  JOIN messages m ON ar.message_id = m.message_id 
                                                  WHERE m.user_id = ? 
                                                  ORDER BY m.created_at DESC LIMIT 5");
                            $stmt->execute([$user_id]);
                            $recent_logs = $stmt->fetchAll();
                            
                            if (empty($recent_logs)):
                                echo "<tr><td colspan='5' style='padding: 2rem; text-align: center; color: #444;'>NO_LOGS_DETECTED</td></tr>";
                            else:
                                foreach ($recent_logs as $log):
                                    $preview = strlen($log['message_text']) > 40 ? substr($log['message_text'], 0, 40) . '...' : $log['message_text'];
                                    $toxicity_color = $log['confidence_score'] > 50 ? 'var(--neon-pink)' : 'var(--neon-blue)';
                            ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <td style="padding: 1rem; color: #888;"><?php echo date('Y-m-d H:i', strtotime($log['created_at'])); ?></td>
                                <td style="padding: 1rem; color: #aaa;"><?php echo htmlspecialchars($preview); ?></td>
                                <td style="padding: 1rem; color: <?php echo $toxicity_color; ?>; font-family: 'Orbitron';"><?php echo number_format($log['confidence_score'], 1); ?>%</td>
                                <td style="padding: 1rem;">
                                    <span style="color: <?php echo $log['bullying_status'] == 'Bullying' ? 'var(--neon-pink)' : '#0f0'; ?>;">
                                        <?php echo strtoupper($log['bullying_status']); ?>
                                    </span>
                                </td>
                                <td style="padding: 1rem;">
                                    <a href="result.php?id=<?php echo $log['result_id']; ?>" class="mono" style="color: var(--neon-blue); font-size: 0.8rem; text-decoration: none;">[ VIEW ]</a>
                                </td>
                            </tr>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>

