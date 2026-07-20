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
    <title>MindCare AI | CyberShield</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Share+Tech+Mono&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        .console-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            height: 100vh;
            overflow: hidden;
        }

        .sidebar-hud {
            background: rgba(0, 0, 0, 0.9);
            border-right: 1px solid var(--neon-blue);
            padding: 2rem;
            display: flex;
            flex-direction: column;
        }

        .main-viewport {
            padding: 3rem;
            overflow-y: auto;
            background: var(--cyber-black);
            display: flex;
            flex-direction: column;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            color: #888;
            text-decoration: none;
            font-family: 'Share Tech Mono';
            border-left: 3px solid transparent;
            transition: 0.3s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(0, 242, 255, 0.05);
            color: var(--neon-blue);
            border-left-color: var(--neon-blue);
        }

        /* Chat Interface */
        .chat-container {
            border: 1px solid var(--neon-blue);
            flex: 1;
            display: flex;
            flex-direction: column;
            background: rgba(10, 10, 20, 0.9);
            position: relative;
        }

        .chat-header {
            background: rgba(0, 242, 255, 0.1);
            border-bottom: 1px solid var(--neon-blue);
            padding: 1rem 2rem;
            font-family: 'Orbitron';
            display: flex;
            justify-content: space-between;
        }

        .chat-messages {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .message {
            max-width: 80%;
            padding: 1rem;
            font-family: 'Share Tech Mono';
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .user-msg {
            align-self: flex-end;
            background: rgba(255, 0, 255, 0.05);
            border: 1px solid var(--neon-pink);
            color: #fff;
        }

        .ai-msg {
            align-self: flex-start;
            background: rgba(0, 242, 255, 0.05);
            border: 1px solid var(--neon-blue);
            color: var(--neon-blue);
        }

        .chat-input-area {
            padding: 2rem;
            border-top: 1px solid rgba(0, 242, 255, 0.1);
            display: flex;
            gap: 1rem;
        }

        .chat-input {
            flex: 1;
            background: #000;
            border: 1px solid var(--neon-purple);
            color: var(--neon-blue);
            padding: 1rem;
            font-family: 'Share Tech Mono';
            outline: none;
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
            <a href="mindcare.php"       class="nav-link active"><i class="fas fa-brain"></i> MindCare AI</a>
            <a href="whats_new.php"      class="nav-link"><i class="fas fa-newspaper"></i> What's New</a>
            <a href="wellness.php"       class="nav-link"><i class="fas fa-heart-pulse"></i> Mental Wellness</a>
            <a href="resources.php"      class="nav-link"><i class="fas fa-shield-alt"></i> Safety Protocol</a>
            <a href="logout.php" class="nav-link" style="margin-top: auto; color: var(--neon-pink);"><i class="fas fa-power-off"></i> Terminate Session</a>
        </aside>

        <main class="main-viewport" style="position: relative;">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
            <a href="admin_dashboard.php" class="btn-neon" style="position: absolute; top: 2rem; right: 2rem; font-size: 0.7rem; padding: 0.5rem 1rem; z-index: 100;"><i class="fas fa-user-crown"></i> ADMIN COMMAND</a>
            <?php endif; ?>
            <header style="margin-bottom: 2rem;">
                <div class="mono" style="font-size: 0.8rem; margin-bottom: 0.5rem; color: var(--neon-blue);">[
                    NEURAL_ASSISTANT_ACTIVE ]</div>
                <h1 style="font-family: 'Orbitron'; font-size: 2rem;">MindCare <span>AI Guardian</span></h1>
            </header>

            <div class="chat-container">
                <div class="chat-header">
                    <span>AI ASSISTANT</span>
                    <span style="color: #0f0; font-size: 0.7rem;"><i class="fas fa-circle"></i> NODE_READY</span>
                </div>
                <div class="chat-messages" id="chatArea">
                    <div class="message ai-msg">
                        [ SYSTEM ]: Hello <?php echo htmlspecialchars($full_name); ?>. I am your MindCare AI Guardian.
                        If you have any doubts about cyberbullying, online safety, or your mental well-being, ask me
                        anything. I am here to clear all your doubts.
                    </div>
                </div>
                <div class="chat-input-area">
                    <input type="text" id="userInput" class="chat-input"
                        placeholder="Enter inquiry for neural processing...">
                    <button onclick="sendMessage()" id="sendBtn" class="btn-neon"
                        style="padding: 0.5rem 2rem; font-size: 0.8rem;">TRANSMIT</button>
                </div>
            </div>
        </main>
    </div>

    <script>
        const API_KEY = "AIzaSyC-FJJzt5m4_d30kFUm8-MrpOyRb6-vmcQ";
        // Aligned with verified key diagnostics: models/gemini-flash-latest
        const API_URL = `https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent?key=${API_KEY}`;

        async function sendMessage() {
            const input = document.getElementById('userInput');
            const chatArea = document.getElementById('chatArea');
            const btn = document.getElementById('sendBtn');
            const text = input.value.trim();

            if (!text) return;

            // User Message
            const userMsg = document.createElement('div');
            userMsg.className = 'message user-msg';
            userMsg.innerText = text;
            chatArea.appendChild(userMsg);
            input.value = '';
            chatArea.scrollTop = chatArea.scrollHeight;

            // Loading state
            btn.disabled = true;
            btn.innerText = "PROCESSING...";

            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        contents: [{ parts: [{ text: `You are MindCare AI Guardian, a supportive assistant on the CyberShield platform. Help the user with their doubts about cyberbullying and mental health. User says: ${text}` }] }]
                    })
                });

                const data = await response.json();

                if (data.error) {
                    throw new Error(data.error.message || "Unknown API Error");
                }

                const aiText = data.candidates[0].content.parts[0].text;

                const aiMsg = document.createElement('div');
                aiMsg.className = 'message ai-msg';
                aiMsg.innerText = aiText;
                chatArea.appendChild(aiMsg);

                // PERSISTENCE LOGGING
                fetch('save_chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ prompt: text, response: aiText })
                });
            } catch (error) {
                console.error("Neural Link Error:", error);
                const errMsg = document.createElement('div');
                errMsg.className = 'message ai-msg';
                errMsg.style.borderColor = 'red';
                errMsg.style.color = '#ff8a8a';
                errMsg.innerText = `[ ERROR ]: ${error.message}. Please verify your API Key or Network Link.`;
                chatArea.appendChild(errMsg);
            }

            btn.disabled = false;
            btn.innerText = "TRANSMIT";
            chatArea.scrollTop = chatArea.scrollHeight;
        }

        document.getElementById('userInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') sendMessage();
        });
    </script>
</body>

</html>
