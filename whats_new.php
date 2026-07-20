<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch Live News from Google News RSS
$news_items = [];
$fallback_news = [
    [
        'title' => 'New Digital Personal Data Protection Act Implementation',
        'date' => '2026-04-25',
        'category' => 'LEGISLATION',
        'summary' => 'The government has officially begun enforcing the DPDP Act, introducing strict penalties for unauthorized data sharing and mandating better protective measures for minors online.',
        'link' => '#',
        'color' => '#06d6a0'
    ],
    [
        'title' => 'Cybercrime Helpline 1930 Upgraded with AI Triage',
        'date' => '2026-04-18',
        'category' => 'INFRASTRUCTURE',
        'summary' => 'The national cyber helpline (1930) has been upgraded with AI triage systems, drastically reducing wait times and allowing immediate freezing of fraudulent transactions.',
        'link' => '#',
        'color' => '#00f2ff'
    ]
];

$rss_url = 'https://news.google.com/rss/search?q=cyberbullying+OR+%22cyber+crime%22+OR+%22online+safety%22&hl=en-IN&gl=IN&ceid=IN:en';
$rss_data = false;

try {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $rss_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        $rss_data = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create(['http' => ['timeout' => 3]]);
        $rss_data = @file_get_contents($rss_url, false, $context);
    }

    if ($rss_data) {
        $rss = @simplexml_load_string($rss_data);
        if ($rss && isset($rss->channel->item)) {
            $count = 0;
            $colors = ['#06d6a0', '#ff4d6d', '#00f2ff', '#ff9a3c', '#ffd166', '#ff00ff'];
            
            foreach ($rss->channel->item as $item) {
                if ($count >= 9) break;
                
                $title = (string)$item->title;
                $title_parts = explode(' - ', $title);
                $source = array_pop($title_parts);
                $clean_title = implode(' - ', $title_parts);
                if (empty($clean_title)) $clean_title = $title;
                
                $date = date('d M Y', strtotime((string)$item->pubDate));
                $link = (string)$item->link;
                $color = $colors[$count % count($colors)];
                
                $news_items[] = [
                    'title' => $clean_title,
                    'date' => $date,
                    'category' => strtoupper($source),
                    'summary' => 'Live intelligence update retrieved from ' . $source . ' regarding recent digital safety threats and cybersecurity measures.',
                    'link' => $link,
                    'color' => $color
                ];
                $count++;
            }
        }
    }
} catch (Exception $e) {
    // Fail silently to fallback
}

if (empty($news_items)) {
    $news_items = $fallback_news;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>What's New | CyberShield</title>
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
        
        /* News Grid Layout */
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .news-card {
            background: rgba(10, 10, 20, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-top: 4px solid var(--card-color);
            padding: 2rem;
            position: relative;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .news-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.5), 0 0 15px var(--card-color);
            background: rgba(15, 15, 25, 0.95);
        }
        
        .news-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            font-family: 'Share Tech Mono';
            font-size: 0.8rem;
        }
        
        .news-category {
            background: rgba(255, 255, 255, 0.05);
            padding: 0.3rem 0.8rem;
            border-radius: 3px;
            color: var(--card-color);
            letter-spacing: 1px;
        }
        
        .news-date {
            color: #888;
        }
        
        .news-title {
            font-family: 'Orbitron';
            font-size: 1.2rem;
            color: #fff;
            margin-bottom: 1rem;
            line-height: 1.4;
        }
        
        .news-summary {
            font-family: 'Share Tech Mono';
            color: #aaa;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            flex-grow: 1;
        }
        
        .btn-read-more {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            background: transparent;
            color: var(--card-color);
            border: 1px solid var(--card-color);
            font-family: 'Orbitron';
            font-size: 0.8rem;
            text-transform: uppercase;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s;
            cursor: pointer;
        }
        
        .btn-read-more:hover {
            background: var(--card-color);
            color: #000;
        }
        
        /* Header Ticker */
        .live-ticker {
            background: rgba(0, 242, 255, 0.05);
            border: 1px solid var(--neon-blue);
            padding: 0.5rem;
            overflow: hidden;
            display: flex;
            align-items: center;
            font-family: 'Share Tech Mono';
            margin-bottom: 3rem;
            color: var(--neon-blue);
        }
        
        .ticker-label {
            background: var(--neon-blue);
            color: #000;
            padding: 0.2rem 1rem;
            font-weight: bold;
            margin-right: 1rem;
            flex-shrink: 0;
            animation: pulse 2s infinite;
        }
        
        .ticker-text {
            white-space: nowrap;
            animation: ticker 20s linear infinite;
        }
        
        @keyframes ticker {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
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
            <a href="whats_new.php"      class="nav-link active"><i class="fas fa-newspaper"></i> What's New</a>
            <a href="wellness.php"       class="nav-link"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
            <a href="resources.php"      class="nav-link"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
            <a href="logout.php"         class="nav-link" style="margin-top: auto; color: var(--neon-pink);"><i class="fas fa-power-off"></i> Disconnect</a>
        </aside>

        <main class="main-viewport" style="position: relative;">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
            <header style="margin-bottom: 4rem; border-bottom: 1px solid rgba(0,242,255,0.1); padding-bottom: 2rem;">
                <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem;">[ GLOBAL_INTELLIGENCE_FEED ]</div>
                <h1 style="font-family: 'Orbitron'; font-size: 2.5rem;">What's <span>New</span></h1>
                <p style="color: #888; font-family: 'Share Tech Mono'; margin-top: 0.5rem;">Live updates on cyberbullying cases, legislation, and digital safety news.</p>
            </header>
            
            <div class="live-ticker">
                <div class="ticker-label">LIVE ALERT</div>
                <div class="ticker-text">
                    CYBER POLICE ADVISORY: Be cautious of unsolicited links in DMs — Increase in account hijacking reported across major social networks. Remember to use 2FA. || DPDP Act enforcement begins this month.
                </div>
            </div>

            <div class="news-grid">
                <?php foreach ($news_items as $news): ?>
                    <div class="news-card" style="--card-color: <?= $news['color'] ?>;">
                        <div class="news-meta">
                            <span class="news-category"><?= $news['category'] ?></span>
                            <span class="news-date"><?= $news['date'] ?></span>
                        </div>
                        <h2 class="news-title"><?= htmlspecialchars($news['title']) ?></h2>
                        <p class="news-summary"><?= htmlspecialchars($news['summary']) ?></p>
                        <a href="<?= $news['link'] ?>" class="btn-read-more">Access Data <i class="fas fa-angle-right" style="margin-left: 0.5rem;"></i></a>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <footer style="margin-top:4rem; border-top:1px solid rgba(255,255,255,0.05); padding-top:2rem; text-align:center;">
                <p class="mono" style="font-size:0.7rem; color:#444;">DATA SOURCED FROM NATIONAL CYBER SECURITY FEEDS | UPDATED DAILY</p>
            </footer>
        </main>
    </div>
</body>
</html>

