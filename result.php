<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}
$result_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT ar.*, m.message_text, m.created_at as submitted_at 
                      FROM analysis_results ar 
                      JOIN messages m ON ar.message_id = m.message_id 
                      WHERE ar.result_id = ? AND m.user_id = ?");
$stmt->execute([$result_id, $_SESSION['user_id']]);
$result = $stmt->fetch();
if (!$result) {
    $_SESSION['error'] = "Report not found or access denied.";
    header("Location: dashboard.php");
    exit();
}

$severity_color = 'var(--neon-blue)';
if (in_array($result['severity_level'], ['High', 'Critical', 'Severe', 'Moderate'])) {
    $severity_color = 'var(--neon-pink)';
}

$matched_keywords = json_decode($result['matched_keywords'] ?? '[]', true) ?: [];
$has_statements = !empty($matched_keywords);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analysis Report | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-width: 280px; }
        .console-container { 
            display: grid; 
            grid-template-columns: var(--sidebar-width) 1fr; 
            height: 100vh; 
            overflow: hidden; 
        }
        .sidebar-hud { 
            background: rgba(0,0,0,0.9); 
            border-right: 1px solid var(--neon-blue); 
            padding: 2rem; 
            display: flex; flex-direction: column; 
        }
        .main-viewport { 
            padding: 3rem; 
            overflow-y: auto; 
            background: var(--cyber-black); 
        }
        .nav-link { 
            display: flex; align-items: center; gap: 1rem; padding: 1rem; 
            color: #888; text-decoration: none; font-family: 'Share Tech Mono'; 
            border-left: 3px solid transparent; transition: 0.3s;
        }
        .nav-link:hover { 
            background: rgba(0, 242, 255, 0.05); color: var(--neon-blue); border-left-color: var(--neon-blue); 
        }
        
        .report-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 2rem; margin-top: 2rem; 
        }
        .telemetry-node { 
            background: rgba(10, 10, 20, 0.9); 
            border: 1px solid rgba(0, 242, 255, 0.2); 
            padding: 2rem; 
            position: relative; overflow: hidden; 
        }
        .telemetry-node::before { 
            content: ''; position: absolute; left: 0; top: 0; width: 3px; height: 100%; background: var(--neon-blue); 
        }
        .telemetry-node.warning::before { background: var(--neon-pink); }
        .telemetry-node.warning { border-color: rgba(255, 0, 255, 0.2); }
        
        .status-header { 
            font-family: 'Orbitron'; font-size: 0.7rem; color: #888; margin-bottom: 0.5rem; letter-spacing: 2px; 
        }
        .status-value { 
            font-family: 'Orbitron'; font-size: clamp(1.2rem, 4vw, 1.8rem); color: #fff; 
        }
        
        .recommendation-banner { 
            grid-column: 1 / -1; 
            background: rgba(112, 0, 255, 0.05); 
            border: 1px solid var(--neon-purple); 
            padding: 2.5rem; 
            margin-top: 1rem; 
            position: relative; 
        }
        .recommendation-banner i { 
            position: absolute; right: 2rem; top: 2rem; font-size: 3rem; opacity: 0.1; color: var(--neon-purple); 
        }



        /* Responsive */
        @media (max-width: 768px) {
            :root { --sidebar-width: 0; }
            .console-container { grid-template-columns: 1fr; }
            .sidebar-hud { 
                position: fixed; left: 0; top: 0; width: var(--sidebar-width); height: 100vh; z-index: 1000; 
                transform: translateX(-100%); transition: transform 0.3s; 
            }
            .sidebar-hud.open { transform: translateX(0); }
            .main-viewport { padding: 1rem; }
            .report-grid { grid-template-columns: 1fr; gap: 1rem; }
            header { flex-direction: column; gap: 1rem; text-align: center; }
        }

        /* Print Styles */
        @media print {
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }

            body { background: #fff !important; margin: 0; padding: 0; }

            /* Hide sidebar and nav elements */
            .sidebar-hud,
            .console-container > aside { display: none !important; }

            /* Make the grid a single column so main-viewport is full width */
            .console-container {
                display: block !important;
                height: auto !important;
                overflow: visible !important;
            }

            .main-viewport {
                display: block !important;
                width: 100% !important;
                padding: 1.5rem !important;
                overflow: visible !important;
                background: #fff !important;
            }

            /* Hide action buttons */
            button, a.btn-neon { display: none !important; }

            /* Make all text black on white */
            body, p, div, span, h1, h2, h3, h4, footer {
                color: #000 !important;
                background: transparent !important;
            }

            /* Telemetry cards */
            .telemetry-node {
                border: 1px solid #ccc !important;
                background: #f9f9f9 !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .telemetry-node::before { background: #333 !important; }
            .telemetry-node.warning::before { background: #c00 !important; }

            .status-header { color: #555 !important; }
            .status-value { color: #000 !important; font-size: 1.4rem !important; }

            /* Report grid */
            .report-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 1rem !important;
            }

            /* Recommendation banner */
            .recommendation-banner {
                border: 1px solid #888 !important;
                background: #f0f0f0 !important;
                grid-column: 1 / -1 !important;
            }
            .recommendation-banner i { display: none !important; }

            /* Keyword badges */
            span[style*="neon-pink"] {
                border: 1px solid #c00 !important;
                color: #c00 !important;
                background: #ffe0e0 !important;
            }

            /* Source message */
            p[style*="neon-blue"] { color: #003a8c !important; }

            /* Engine status banners */
            .main-viewport > header > div > div[style*="background"] {
                border: 1px solid #aaa !important;
                background: #f5f5f5 !important;
                color: #333 !important;
            }

            /* Footer */
            footer {
                border-top: 1px solid #ccc !important;
                margin-top: 1rem !important;
            }
            footer p { color: #555 !important; font-size: 0.75rem !important; }

            /* Progress bar */
            div[style*="height: 4px"] { background: #ddd !important; }
            div[style*="height: 100%; background"] { background: #003a8c !important; }

            /* Mono labels */
            .mono { color: #444 !important; }

            /* Header */
            header h1, header h1 span { color: #000 !important; }
            header { border-bottom: 1px solid #ccc !important; }

            /* Logo */
            .logo-cyber, .logo-cyber span { color: #000 !important; }
        }
    </style>
</head>
<body>
    <div class="console-container">
        <aside class="sidebar-hud">
            <div class="logo-cyber" style="font-size: 1.4rem; margin-bottom: 4rem;">CYBER<span>SHIELD</span></div>
            <a href="dashboard.php" class="nav-link"><i class="fas fa-terminal"></i> Neural Console</a>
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
            <header style="margin-bottom: 4rem; border-bottom: 1px solid rgba(0,242,255,0.1); padding-bottom: 2rem; display: flex; justify-content: space-between; align-items: flex-end;">
                <div>
    <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem;">[ DIAGNOSTIC_READOUT_COMPLETE ]</div>
    <h1 style="font-family: 'Orbitron'; font-size: 2.2rem;">Analysis <span>Report</span></h1>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <a href="dashboard.php" class="btn-neon" style="font-size: 0.8rem; padding: 0.8rem 2rem;">&lt; RETURN</a>
                    <button onclick="window.print()" class="btn-neon pink" style="font-size: 0.8rem; padding: 0.8rem 2rem;"><i class="fas fa-file-pdf"></i> RECORD_LOG</button>
                </div>
            </header>

            <div class="telemetry-node" style="margin-bottom: 2rem; background: rgba(255,255,255,0.02); min-height: 100px;">
                <div class="status-header">SOURCE_INPUT_STREAM</div>
                <p style="font-family: 'Share Tech Mono'; font-size: 1.1rem; color: var(--neon-blue); font-style: italic;">"<?php echo htmlspecialchars($result['message_text']); ?>"</p>
            </div>

            <div class="report-grid">
                <div class="telemetry-node <?php echo ($result['bullying_status'] == 'Bullying' || $result['bullying_status'] == 'Risk Detected') ? 'warning' : ''; ?>">
                    <div class="status-header">THREAT_STATUS</div>
                    <div class="status-value" style="color: <?php echo ($result['bullying_status'] == 'Bullying' || $result['bullying_status'] == 'Risk Detected') ? 'var(--neon-pink)' : '#0f0'; ?>;">
                        <?php echo strtoupper($result['bullying_status']); ?>
                    </div>
                </div>

                <div class="telemetry-node">
                    <div class="status-header">TOXICITY_PERCENTAGE</div>
                    <div class="status-value" style="color: <?php echo $result['confidence_score'] > 50 ? 'var(--neon-pink)' : 'var(--neon-blue)'; ?>;">
                        <?php echo number_format($result['confidence_score'], 1); ?>%
                    </div>
                    <div style="width: 100%; height: 4px; background: rgba(255,255,255,0.1); margin-top: 1rem;">
                        <div style="width: <?php echo $result['confidence_score']; ?>%; height: 100%; background: <?php echo $result['confidence_score'] > 50 ? 'var(--neon-pink)' : 'var(--neon-blue)'; ?>; transition: width 0.5s;"></div>
                    </div>
                </div>

                <div class="telemetry-node">
                    <div class="status-header">MENTAL_HEALTH_RISK</div>
                    <div class="status-value" style="color: <?php echo strpos($result['mental_health_risk'], 'Risk') !== false ? 'var(--neon-pink)' : 'var(--neon-blue)'; ?>;">
                        <?php echo strtoupper($result['mental_health_risk']); ?>
                    </div>
                </div>

                <div class="telemetry-node <?php echo ($result['severity_level'] == 'High' || $result['severity_level'] == 'Critical' || $result['severity_level'] == 'Severe') ? 'warning' : ''; ?>">
                    <div class="status-header">SEVERITY_LEVEL</div>
                    <div class="status-value" style="color: <?php echo $severity_color; ?>;">
                        <?php echo strtoupper($result['severity_level']); ?>
                    </div>
                </div>

                <div class="telemetry-node">
                    <div class="status-header">SENTIMENT_POLARITY</div>
                    <div class="status-value" style="color: var(--neon-blue); font-size: 1.2rem;">
                        <?php echo strtoupper($result['sentiment']); ?> / <?php echo strtoupper($result['emotion']); ?>
                    </div>
                </div>

                <div class="recommendation-banner">
                    <i class="fas fa-shield-virus"></i>
                    <div class="status-header" style="color: var(--neon-purple); margin-bottom: 1rem;">[ GUARDIAN_RECOMMENDATIONS ]</div>
                    <p style="font-family: 'Share Tech Mono'; line-height: 1.8; color: #fff; font-size: 1.1rem;">
                        <?php echo $result['recommendation']; ?>
                    </p>
                </div>

                <div class="telemetry-node" style="grid-column: 1 / -1;">
                    <div class="status-header">[ ANALYSIS_STATEMENTS_CONTEXT ] <?php echo $has_statements ? '(Matched ' . count($matched_keywords) . ')' : ''; ?></div>
                    <?php if ($has_statements): ?>
                    <div style="margin-top: 1rem;">
                        <?php foreach ($matched_keywords as $kw): ?>
                        <span style="display: inline-block; background: rgba(255,0,255,0.1); border: 1px solid var(--neon-pink); padding: 0.3rem 0.8rem; margin: 0.3rem; border-radius: 4px; font-family: 'Share Tech Mono'; font-size: 0.9rem; color: var(--neon-pink);">
                            <?php echo strtoupper($kw); ?>
                        </span>
                        <?php endforeach; ?>
                        <p style="font-size: 0.85rem; color: #888; margin-top: 1rem; font-style: italic;">
                            These keywords triggered the bullying detection. Full context analyzed above.
                        </p>
                    </div>
                    <?php else: ?>
                    <p style="color: #888; font-style: italic; margin-top: 1rem;">No triggering keywords detected. Analysis based on overall patterns.</p>
                    <?php endif; ?>
                </div>
            </div>



            <footer style="margin-top: 4rem; text-align: center; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 2rem; display: flex; justify-content: space-between; align-items: center;">
<p class="mono" style="font-size: 0.7rem; color: #444;">ID: <?php echo $result['result_id']; ?> | TIMESTAMP: <?php echo $result['submitted_at']; ?></p>
                <button onclick="window.print()" class="btn-neon" style="font-size: 0.7rem; padding: 0.5rem 1.5rem;"><i class="fas fa-print"></i> PRINT_HARD_COPY</button>
            </footer>
        </main>
    </div>
</body>
</html>

