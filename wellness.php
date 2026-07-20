<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mental Wellness | CyberShield</title>
    <meta name="description" content="CyberShield Mental Wellness Center — Breathing exercises, stress relief tips, positive affirmations and curated YouTube resources for every severity level.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Share+Tech+Mono&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* ── Layout ───────────────────────────────────────────────────── */
        .console-container { display: grid; grid-template-columns: 280px 1fr; height: 100vh; overflow: hidden; }
        .sidebar-hud { background: rgba(0,0,0,0.9); border-right: 1px solid var(--neon-blue); padding: 2rem; display: flex; flex-direction: column; overflow-y: auto; }
        .main-viewport { padding: 3rem; overflow-y: auto; background: var(--cyber-black); }
        .nav-link {
            display: flex; align-items: center; gap: 1rem; padding: 1rem;
            color: #888; text-decoration: none; font-family: 'Share Tech Mono';
            border-left: 3px solid transparent; transition: 0.3s;
        }
        .nav-link:hover, .nav-link.active { background: rgba(0,242,255,0.05); color: var(--neon-blue); border-left-color: var(--neon-blue); }

        /* ── Tabs ─────────────────────────────────────────────────────── */
        .sev-tabs { display: flex; gap: 0; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 3rem; }
        .sev-tab {
            padding: 0.9rem 1.8rem; cursor: pointer; font-family: 'Share Tech Mono'; font-size: 0.75rem;
            letter-spacing: 1.5px; color: #666; border: none; background: transparent;
            border-bottom: 3px solid transparent; transition: 0.25s; outline: none;
        }
        .sev-tab:hover { color: #aaa; }
        .sev-tab.active { color: var(--active-color, #06d6a0); border-bottom-color: var(--active-color, #06d6a0); background: rgba(255,255,255,0.02); }

        /* ── Panel ────────────────────────────────────────────────────── */
        .sev-panel { display: none; }
        .sev-panel.active { display: block; animation: fadeUp 0.4s ease; }
        @keyframes fadeUp { from { opacity:0; transform: translateY(12px); } to { opacity:1; transform: translateY(0); } }

        .panel-header {
            display: flex; align-items: center; gap: 1.2rem;
            padding: 1.5rem 2rem; border-radius: 6px; margin-bottom: 2rem;
        }
        .panel-header-icon { font-size: 2rem; }
        .panel-badge {
            font-family: 'Share Tech Mono'; font-size: 0.72rem; letter-spacing: 2px;
            border: 1px solid; padding: 0.25rem 0.9rem; border-radius: 3px; margin-left: auto;
        }
        .panel-intro {
            font-family: 'Share Tech Mono'; font-size: 0.88rem; color: #bbb;
            line-height: 1.75; padding: 1rem 1.4rem; margin-bottom: 2rem;
            background: rgba(255,255,255,0.02); border-left: 3px solid;
        }

        /* ── Wellness Grid ────────────────────────────────────────────── */
        .wellness-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px,1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .w-card {
            background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07);
            padding: 1.6rem; border-radius: 4px;
        }
        .w-card-title {
            font-family: 'Orbitron'; font-size: 0.65rem; letter-spacing: 2px;
            margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.5rem;
        }
        .breath-item { margin-bottom: 1.2rem; padding-bottom: 1.2rem; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .breath-item:last-child { border-bottom: none; margin-bottom: 0; }
        .breath-item h4 { font-family: 'Orbitron'; font-size: 0.7rem; margin-bottom: 0.4rem; color: #fff; }
        .breath-item p { font-family: 'Share Tech Mono'; font-size: 0.82rem; color: #999; line-height: 1.6; }
        .w-card ul { list-style: none; padding: 0; margin: 0; }
        .w-card li { display: flex; align-items: flex-start; gap: 0.6rem; margin-bottom: 0.8rem; font-family: 'Share Tech Mono'; font-size: 0.83rem; color: #ccc; line-height: 1.5; }
        .dot { flex-shrink: 0; margin-top: 2px; }

        /* ── Affirmation Ticker ───────────────────────────────────────── */
        .aff-ticker {
            text-align: center; font-family: 'Share Tech Mono'; font-size: 1rem;
            color: #fff; padding: 1.2rem; letter-spacing: 1px; opacity: 1;
            transition: opacity 0.6s; min-height: 3rem; margin: 1.5rem 0;
        }

        /* ── Crisis Box ───────────────────────────────────────────────── */
        .crisis-box { background: rgba(255,0,0,0.07); border: 1px solid #ff4d6d; padding: 1.4rem 1.8rem; border-radius: 4px; margin-bottom: 2rem; }
        .crisis-box-title { font-family: 'Orbitron'; font-size: 0.65rem; color: #ff4d6d; letter-spacing: 2px; margin-bottom: 1rem; }
        .crisis-links { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px,1fr)); gap: 0.8rem; }
        .crisis-link {
            display: flex; align-items: center; gap: 0.7rem;
            background: rgba(255,77,109,0.1); border: 1px solid rgba(255,77,109,0.35);
            padding: 0.7rem 1rem; border-radius: 4px; text-decoration: none;
            color: #ff9db0; font-family: 'Share Tech Mono'; font-size: 0.82rem; transition: background 0.2s;
        }
        .crisis-link:hover { background: rgba(255,77,109,0.2); }

        /* ── YouTube Row ──────────────────────────────────────────────── */
        .yt-section-title { font-family: 'Orbitron'; font-size: 0.65rem; letter-spacing: 2px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.6rem; }
        .yt-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 1rem; margin-bottom: 3rem; }
        .yt-card { border-radius: 4px; overflow: hidden; border: 1px solid rgba(255,255,255,0.08); text-decoration: none; display: block; transition: transform 0.2s, border-color 0.2s; }
        .yt-card:hover { transform: translateY(-3px); border-color: rgba(255,51,51,0.6); }
        .yt-card img { width: 100%; height: 130px; object-fit: cover; display: block; }
        .yt-card-lbl { padding: 0.7rem 0.9rem; background: rgba(0,0,0,0.6); font-family: 'Share Tech Mono'; font-size: 0.75rem; color: #ccc; display: flex; align-items: center; gap: 0.5rem; }
        .yt-card-lbl .fab { color: #ff3333; }
    </style>
</head>
<body>
<div class="console-container">
    <aside class="sidebar-hud">
        <div class="logo-cyber" style="font-size:1.4rem; margin-bottom:4rem;">CYBER<span>SHIELD</span></div>
        <a href="dashboard.php"     class="nav-link"><i class="fas fa-terminal"></i> Neural Console</a>
        <a href="report_incident.php" class="nav-link"><i class="fas fa-gavel"></i> Authority Report</a>
        <a href="track_complaint.php" class="nav-link"><i class="fas fa-search"></i> Track Complaint</a>
        <a href="mindcare.php"      class="nav-link"><i class="fas fa-brain"></i> MindCare AI</a>
        <a href="whats_new.php"      class="nav-link"><i class="fas fa-newspaper"></i> What's New</a>
        <a href="wellness.php"      class="nav-link active"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
        <a href="resources.php"     class="nav-link"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
        <a href="logout.php"        class="nav-link" style="margin-top:auto; color:var(--neon-pink);"><i class="fas fa-power-off"></i> Terminate Session</a>
    </aside>

    <main class="main-viewport" style="position: relative;">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
        <header style="margin-bottom:3rem; border-bottom:1px solid rgba(0,242,255,0.1); padding-bottom:2rem;">
            <div class="mono" style="font-size:0.8rem; margin-bottom:0.5rem;">[ MENTAL_WELLNESS_CENTER ]</div>
            <h1 style="font-family:'Orbitron'; font-size:2.2rem;">Mental <span>Wellness</span></h1>
            <p style="font-family:'Share Tech Mono'; color:#888; font-size:0.88rem; margin-top:0.5rem;">
                Breathing exercises, stress relief tips, affirmations &amp; curated wellness resources — tailored to each severity level.
            </p>
        </header>

        <!-- Severity Tabs -->
        <div class="sev-tabs">
            <button class="sev-tab active" style="--active-color:#06d6a0;" onclick="switchTab('none', this)">✅ SAFE</button>
            <button class="sev-tab"        style="--active-color:#ffd166;" onclick="switchTab('mild', this)">🟡 MILD</button>
            <button class="sev-tab"        style="--active-color:#ff9a3c;" onclick="switchTab('moderate', this)">🟠 MODERATE</button>
            <button class="sev-tab"        style="--active-color:#ff4d6d;" onclick="switchTab('severe', this)">🔴 SEVERE</button>
        </div>

        <!-- ══════════════════════════════════════════════════════════
             SAFE PANEL
        ══════════════════════════════════════════════════════════ -->
        <div id="panel-none" class="sev-panel active">
            <div class="panel-header" style="background:rgba(6,214,160,0.07); border:1px solid rgba(6,214,160,0.3);">
                <span class="panel-header-icon" style="color:#06d6a0;"><i class="fas fa-heart"></i></span>
                <div>
                    <div style="font-family:'Orbitron'; font-size:0.9rem; color:#06d6a0;">Safe Content — Keep Spreading Positivity!</div>
                </div>
                <span class="panel-badge" style="color:#06d6a0; border-color:#06d6a0;">✅ SAFE</span>
            </div>
            <p class="panel-intro" style="border-color:#06d6a0;">
                Your message was identified as safe and positive. Here are ways to maintain great mental wellness and keep spreading kindness online.
            </p>
            <div class="wellness-grid">
                <div class="w-card">
                    <div class="w-card-title" style="color:#06d6a0;"><i class="fas fa-wind"></i> BREATHING EXERCISES</div>
                    <div class="breath-item">
                        <h4>Gratitude Breathing</h4>
                        <p>Breathe in 5s, hold 3s, breathe out 5s. With each exhale, think of one thing you are grateful for.</p>
                    </div>
                    <div class="breath-item">
                        <h4>Energizing Breath</h4>
                        <p>Take 20 quick inhale-exhales through the nose, then one long deep exhale. Amplifies your positive energy.</p>
                    </div>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#06d6a0;"><i class="fas fa-leaf"></i> WELLNESS TIPS</div>
                    <ul>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span>Share your positive energy — happiness multiplies when spread to others.</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span>Write down 3 things you appreciate about yourself today.</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span>Encourage someone around you — a kind word costs nothing.</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span>Use this balanced emotional state to pursue something creative.</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span>Celebrate small wins every day — they build lasting confidence.</span></li>
                    </ul>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#06d6a0;"><i class="fas fa-star"></i> POSITIVE AFFIRMATIONS</div>
                    <ul>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span style="font-style:italic;">"I radiate kindness and it returns to me."</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span style="font-style:italic;">"I am grateful for this moment and all it holds."</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span style="font-style:italic;">"My positivity uplifts everyone around me."</span></li>
                        <li><span class="dot" style="color:#06d6a0;">&#9656;</span><span style="font-style:italic;">"Life is good, and I choose to see the best in it."</span></li>
                    </ul>
                </div>
            </div>
            <div id="ticker-none" class="aff-ticker" style="color:#06d6a0;"></div>
            <div class="yt-section-title" style="color:#06d6a0;"><i class="fab fa-youtube" style="color:#ff3333; font-size:1rem;"></i> YOUTUBE WELLNESS RESOURCES</div>
            <div class="yt-row">
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/c1Ndym-CFqc" title="Headspace Meditation" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> Let Go of Stress</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/tEmt1Znux58" title="Calm Breathing" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> Calm Breathe Bubble</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/syx3a1_LeFo" title="Everyday Meditation" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> 10-Min Positivity</div>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════
             MILD PANEL
        ══════════════════════════════════════════════════════════ -->
        <div id="panel-mild" class="sev-panel">
            <div class="panel-header" style="background:rgba(255,209,102,0.07); border:1px solid rgba(255,209,102,0.3);">
                <span class="panel-header-icon" style="color:#ffd166;"><i class="fas fa-exclamation-circle"></i></span>
                <div>
                    <div style="font-family:'Orbitron'; font-size:0.9rem; color:#ffd166;">Mild Unkind Content — Pause and Breathe</div>
                </div>
                <span class="panel-badge" style="color:#ffd166; border-color:#ffd166;">🟡 MILD (30–50%)</span>
            </div>
            <p class="panel-intro" style="border-color:#ffd166;">
                Messages in this category show signs of mild negativity, passive-aggression, teasing or unkind language. Take a moment to pause, breathe, and recenter before continuing.
            </p>
            <div class="wellness-grid">
                <div class="w-card">
                    <div class="w-card-title" style="color:#ffd166;"><i class="fas fa-wind"></i> BREATHING EXERCISES</div>
                    <div class="breath-item">
                        <h4>4-4-4 Box Breathing</h4>
                        <p>Inhale 4s, Hold 4s, Exhale 4s. Repeat 4 cycles. A simple rhythm that calms a reactive mind quickly.</p>
                    </div>
                    <div class="breath-item">
                        <h4>Belly Breathing</h4>
                        <p>Place one hand on your stomach. Breathe in slowly (5s), feel belly rise. Breathe out (5s). Repeat 5 times.</p>
                    </div>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#ffd166;"><i class="fas fa-leaf"></i> STRESS RELIEF TIPS</div>
                    <ul>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span>Step away from the screen for 10 minutes before responding.</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span>Ask yourself: "Would I say this to someone I care about?"</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span>Channel frustration into journaling — write it out privately.</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span>Listen to calming music to reset your emotional tone.</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span>Talk to a friend about how you are feeling right now.</span></li>
                    </ul>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#ffd166;"><i class="fas fa-star"></i> POSITIVE AFFIRMATIONS</div>
                    <ul>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span style="font-style:italic;">"I choose kindness — it reflects my true character."</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span style="font-style:italic;">"I pause before I speak, and I speak with intention."</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span style="font-style:italic;">"My words have power — I use them to build, not break."</span></li>
                        <li><span class="dot" style="color:#ffd166;">&#9656;</span><span style="font-style:italic;">"Every moment is a chance to choose better."</span></li>
                    </ul>
                </div>
            </div>
            <div id="ticker-mild" class="aff-ticker" style="color:#ffd166;"></div>
            <div class="yt-section-title" style="color:#ffd166;"><i class="fab fa-youtube" style="color:#ff3333; font-size:1rem;"></i> YOUTUBE WELLNESS RESOURCES</div>
            <div class="yt-row">
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/aw7-8OsE6j0" title="Headspace Breathe" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> 1-Min Pause & Breathe</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/Uxbdx-SeOOo" title="4-7-8 Breathing" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> 4-7-8 Breathing Rhythm</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/OD2KjGvE0Hk" title="Headspace Wind Down" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> Wind Down & Relax</div>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════
             MODERATE PANEL
        ══════════════════════════════════════════════════════════ -->
        <div id="panel-moderate" class="sev-panel">
            <div class="panel-header" style="background:rgba(255,154,60,0.07); border:1px solid rgba(255,154,60,0.3);">
                <span class="panel-header-icon" style="color:#ff9a3c;"><i class="fas fa-exclamation-triangle"></i></span>
                <div>
                    <div style="font-family:'Orbitron'; font-size:0.9rem; color:#ff9a3c;">Moderate Bullying Detected — Seek Support</div>
                </div>
                <span class="panel-badge" style="color:#ff9a3c; border-color:#ff9a3c;">🟠 MODERATE (50–70%)</span>
            </div>
            <p class="panel-intro" style="border-color:#ff9a3c;">
                Moderate bullying includes clear insults, harassment, body shaming, or repeated taunting. Please reach out to a trusted adult or counselor for support. You are not alone.
            </p>
            <div class="wellness-grid">
                <div class="w-card">
                    <div class="w-card-title" style="color:#ff9a3c;"><i class="fas fa-wind"></i> BREATHING EXERCISES</div>
                    <div class="breath-item">
                        <h4>4-7-8 Calming Breath</h4>
                        <p>Inhale for 4 counts, Hold for 7 counts, Exhale for 8 counts. Repeat 4 cycles. Activates your body's natural calming response.</p>
                    </div>
                    <div class="breath-item">
                        <h4>Slow Exhale Technique</h4>
                        <p>Breathe in normally, then exhale for twice as long (3s in, 6s out). A longer exhale directly reduces the stress response.</p>
                    </div>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#ff9a3c;"><i class="fas fa-leaf"></i> STRESS RELIEF TIPS</div>
                    <ul>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span>Stop the conversation immediately — do not engage further.</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span>Screenshot and report the content to your platform or school.</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span>Talk to a trusted adult, teacher, or school counselor today.</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span>Take a full digital break for at least 30 minutes.</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span>Write your feelings in a private journal to process emotions.</span></li>
                    </ul>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#ff9a3c;"><i class="fas fa-star"></i> POSITIVE AFFIRMATIONS</div>
                    <ul>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span style="font-style:italic;">"I am not defined by how others treat me."</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span style="font-style:italic;">"I deserve to be treated with respect and dignity."</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span style="font-style:italic;">"Speaking up for myself is an act of courage."</span></li>
                        <li><span class="dot" style="color:#ff9a3c;">&#9656;</span><span style="font-style:italic;">"I am worthy of safety, kindness, and support."</span></li>
                    </ul>
                </div>
            </div>
            <div id="ticker-moderate" class="aff-ticker" style="color:#ff9a3c;"></div>
            <div class="yt-section-title" style="color:#ff9a3c;"><i class="fab fa-youtube" style="color:#ff3333; font-size:1rem;"></i> YOUTUBE WELLNESS RESOURCES</div>
            <div class="yt-row">
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/peZjesQTRnA" title="What is Cyberbullying" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> What is Cyberbullying?</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/30VMIEmA114" title="Grounding Technique" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> 5-4-3-2-1 Grounding</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/Yy_eXmZem5I" title="Stop Bullying" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> Speak Up Against Bullying</div>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════
             SEVERE PANEL
        ══════════════════════════════════════════════════════════ -->
        <div id="panel-severe" class="sev-panel">
            <div class="panel-header" style="background:rgba(255,77,109,0.07); border:1px solid rgba(255,77,109,0.3);">
                <span class="panel-header-icon" style="color:#ff4d6d;"><i class="fas fa-skull-crossbones"></i></span>
                <div>
                    <div style="font-family:'Orbitron'; font-size:0.9rem; color:#ff4d6d;">Severe Threat Detected — Immediate Action Required</div>
                </div>
                <span class="panel-badge" style="color:#ff4d6d; border-color:#ff4d6d;">🔴 SEVERE (80–100%)</span>
            </div>
            <p class="panel-intro" style="border-color:#ff4d6d;">
                Severe bullying includes explicit threats, hate speech, self-harm encouragement, or extreme abuse. If you feel unsafe at any time, contact emergency services or a crisis helpline immediately.
            </p>

            <!-- Crisis Links -->
            <div class="crisis-box">
                <div class="crisis-box-title"><i class="fas fa-exclamation-triangle"></i>&nbsp; EMERGENCY CRISIS RESOURCES</div>
                <div class="crisis-links">
                    <a href="https://icallhelpline.org/" target="_blank" rel="noopener" class="crisis-link"><i class="fas fa-phone" style="color:#ff4d6d; flex-shrink:0;"></i> iCall Helpline India</a>
                    <a href="https://www.vandrevalafoundation.com/" target="_blank" rel="noopener" class="crisis-link"><i class="fas fa-heart" style="color:#ff4d6d; flex-shrink:0;"></i> Vandrevala Foundation</a>
                    <a href="https://cybercrime.gov.in/" target="_blank" rel="noopener" class="crisis-link"><i class="fas fa-shield-alt" style="color:#ff4d6d; flex-shrink:0;"></i> Cybercrime Report Portal</a>
                    <a href="tel:1930" class="crisis-link"><i class="fas fa-exclamation-circle" style="color:#ff4d6d; flex-shrink:0;"></i> National Cyber Helpline: 1930</a>
                </div>
            </div>

            <div class="wellness-grid">
                <div class="w-card">
                    <div class="w-card-title" style="color:#ff4d6d;"><i class="fas fa-wind"></i> BREATHING EXERCISES</div>
                    <div class="breath-item">
                        <h4>Emergency Grounding Breath</h4>
                        <p>Breathe in slowly for 4 counts, hold for 4, out for 4. Repeat until your heart rate slows. You are safe right now.</p>
                    </div>
                    <div class="breath-item">
                        <h4>Physiological Sigh</h4>
                        <p>Take a deep breath in, then one more small inhale on top, then exhale fully and slowly. The fastest known way to calm your nervous system.</p>
                    </div>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#ff4d6d;"><i class="fas fa-bolt"></i> IMMEDIATE ACTION STEPS</div>
                    <ul>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>🚨 If in immediate danger — call emergency services (112 / 100) NOW.</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>Block the sender on every platform immediately.</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>Do not delete evidence — screenshot and save all messages first.</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>Report to your school, platform, or cybercrime authority right away.</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>Call iCall: 9152987821 | Vandrevala: 1860-2662-345</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>Tell a trusted adult, parent, or guardian immediately.</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span>You are NOT alone — reaching out is the bravest thing you can do.</span></li>
                    </ul>
                </div>
                <div class="w-card">
                    <div class="w-card-title" style="color:#ff4d6d;"><i class="fas fa-star"></i> POSITIVE AFFIRMATIONS</div>
                    <ul>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span style="font-style:italic;">"I am safe, and I am taking the right steps to protect myself."</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span style="font-style:italic;">"Asking for help is strength, not weakness."</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span style="font-style:italic;">"This is not my fault — I deserve safety and justice."</span></li>
                        <li><span class="dot" style="color:#ff4d6d;">&#9656;</span><span style="font-style:italic;">"I will get through this — I am stronger than this moment."</span></li>
                    </ul>
                </div>
            </div>
            <div id="ticker-severe" class="aff-ticker" style="color:#ff4d6d;"></div>
            <div class="yt-section-title" style="color:#ff4d6d;"><i class="fab fa-youtube" style="color:#ff3333; font-size:1rem;"></i> YOUTUBE WELLNESS RESOURCES</div>
            <div class="yt-row">
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/aSmBExFkX3o" title="Stop Panic Attack" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> How to Stop Panic Attacks</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/8VwFSQbXVQ0" title="Panic Attack Relief Breathing" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> Panic Relief Breathing</div>
                </div>
                <div class="yt-card" style="border: none; background: transparent;">
                    <iframe width="100%" height="180" src="https://www.youtube.com/embed/Icw7vI-0vcc" title="Cyberbullying Prevention" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border-radius: 4px;"></iframe>
                    <div class="yt-card-lbl" style="border-radius: 0 0 4px 4px;"><i class="fab fa-youtube"></i> Stop Cyberbullying Today</div>
                </div>
            </div>
        </div>

        <footer style="margin-top:3rem; border-top:1px solid rgba(255,255,255,0.05); padding-top:1.5rem; text-align:center;">
            <p class="mono" style="font-size:0.7rem; color:#444;">CYBERSHIELD MENTAL WELLNESS CENTER | Your wellbeing matters. You are never alone.</p>
        </footer>
    </main>
</div>

<script>
// ── Tab Switcher ───────────────────────────────────────────────────────────
function switchTab(id, btn) {
    document.querySelectorAll('.sev-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.sev-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-' + id).classList.add('active');
    btn.classList.add('active');
    startTicker(id);
}

// ── Affirmation Tickers ────────────────────────────────────────────────────
const affs = {
    none:     ['"I radiate kindness and it returns to me."', '"I am grateful for this moment."', '"Life is good, and I choose to see the best in it."', '"My positivity uplifts everyone around me."'],
    mild:     ['"I choose kindness — it reflects my true character."', '"Every moment is a chance to choose better."', '"My words have power — I use them to build, not break."', '"I pause before I speak."'],
    moderate: ['"I am not defined by how others treat me."', '"I deserve respect and dignity."', '"Speaking up for myself is courage."', '"I am worthy of safety and support."'],
    severe:   ['"I am safe, and I am taking the right steps."', '"Asking for help is strength."', '"This is not my fault."', '"I will get through this — I am stronger than this moment."']
};
const timers = {};
function startTicker(id) {
    if (timers[id]) return;
    const el = document.getElementById('ticker-' + id);
    if (!el) return;
    let i = 0;
    function show() {
        el.style.opacity = 0;
        setTimeout(() => { el.textContent = affs[id][i % affs[id].length]; el.style.opacity = 1; i++; }, 600);
    }
    show();
    timers[id] = setInterval(show, 5000);
}
// Start the default (Safe) ticker on load
startTicker('none');
</script>
</body>
</html>

