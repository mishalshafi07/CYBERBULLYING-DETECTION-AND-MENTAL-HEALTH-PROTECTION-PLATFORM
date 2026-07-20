<?php
/**
 * CyberShield - Python Neural Engine Diagnostics
 * Run this in your browser to check Python + Flask API status
 */
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>CyberShield - Neural Engine Diagnostics</title>
    <style>
        body { background: #0a0a14; color: #e0e0e0; font-family: 'Consolas', monospace; padding: 2rem; }
        h1 { color: #00f2ff; }
        .check { padding: 0.8rem; margin: 0.5rem 0; border-left: 3px solid #333; }
        .pass { border-left-color: #0f0; background: rgba(0,255,0,0.05); }
        .fail { border-left-color: #f00; background: rgba(255,0,0,0.05); }
        .warn { border-left-color: #ff0; background: rgba(255,255,0,0.05); }
        pre { background: #111; padding: 1rem; overflow-x: auto; }
        .action { background: rgba(0,242,255,0.1); border: 1px solid #00f2ff; padding: 1.5rem; margin: 1rem 0; }
        code { background: #222; padding: 0.2rem 0.5rem; }
    </style>
</head>
<body>
    <h1>🔍 Neural Engine Diagnostics</h1>
    <p>CyberShield Python Neural Engine status check</p>
    <hr style="border-color: #333;">

    <?php
    // 1. Check Python
    echo "<h2>1. Python Installation</h2>";
    $python_cmd = null;
    foreach (['python', 'python3', 'py'] as $cmd) {
        $output = [];
        $ret = -1;
        @exec("$cmd --version 2>&1", $output, $ret);
        if ($ret === 0 && !empty($output)) {
            $python_cmd = $cmd;
            echo "<div class='check pass'>✅ Found: <strong>" . htmlspecialchars(implode(' ', $output)) . "</strong> (command: <code>$cmd</code>)</div>";
            break;
        }
    }
    if (!$python_cmd) {
        echo "<div class='check fail'>❌ Python NOT found on PATH</div>";
        echo "<div class='action'><strong>Action Required:</strong><br>
        1. Download Python from <a href='https://python.org/downloads' style='color:#00f2ff'>python.org/downloads</a><br>
        2. During install, CHECK <strong>'Add Python to PATH'</strong><br>
        3. Restart your terminal/Apache after installing</div>";
    }

    // 2. Check pip packages
    echo "<h2>2. Required Python Packages</h2>";
    if ($python_cmd) {
        $required = ['flask', 'flask_cors'];
        foreach ($required as $pkg) {
            $output = [];
            $ret = -1;
            @exec("$python_cmd -c \"import $pkg; print($pkg.__name__ + ' v' + getattr($pkg, '__version__', 'installed'))\" 2>&1", $output, $ret);
            if ($ret === 0) {
                echo "<div class='check pass'>✅ <strong>$pkg</strong> - " . htmlspecialchars(implode(' ', $output)) . "</div>";
            } else {
                echo "<div class='check fail'>❌ <strong>$pkg</strong> - NOT installed</div>";
                echo "<div class='action'>Run: <code>$python_cmd -m pip install $pkg</code></div>";
            }
        }
    }

    // 3. Check if Flask API is running
    echo "<h2>3. Flask API Server (port 5000)</h2>";
    $engine_url = $config['neural_engine_url'];
    $ch = curl_init($engine_url . '/analyze');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['text' => 'diagnostic test']));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($http_code === 200) {
        echo "<div class='check pass'>✅ Flask API is <strong>RUNNING</strong> and responding at <code>" . htmlspecialchars($engine_url) . "</code></div>";
        $decoded = json_decode($response, true);
        echo "<pre>" . htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT)) . "</pre>";
        echo "<div class='check pass' style='font-size: 1.2rem;'>🎉 <strong>Neural Engine is ONLINE!</strong> All analyses will use the Python API.</div>";
    } else {
        echo "<div class='check fail'>❌ Flask API is <strong>NOT RUNNING</strong> — Error: " . htmlspecialchars($error) . "</div>";
        echo "<div class='action'><strong>To start the Neural Engine:</strong><br><br>
        Open a <strong>new terminal/CMD window</strong> and run:<br><br>
        <pre>cd " . realpath(__DIR__ . '/api') . "\n$python_cmd app.py</pre>
        <br>Keep that terminal open. The API runs on <code><?php echo htmlspecialchars($engine_url); ?></code><br>
        Then refresh this page to verify.</div>";
    }

    // 4. Check PHP cURL extension
    echo "<h2>4. PHP cURL Extension</h2>";
    if (function_exists('curl_init')) {
        echo "<div class='check pass'>✅ PHP cURL extension is <strong>enabled</strong></div>";
    } else {
        echo "<div class='check fail'>❌ PHP cURL extension is <strong>disabled</strong></div>";
        echo "<div class='action'>Enable <code>extension=curl</code> in your <code>php.ini</code> and restart Apache.</div>";
    }
    ?>

    <hr style="border-color: #333; margin-top: 2rem;">
    <h2>📋 Quick Start Guide</h2>
    <div class="action">
        <strong>Steps to get the Neural Engine running:</strong><br><br>
        <strong>Step 1:</strong> Install Python dependencies (one-time):<br>
        <pre>pip install flask flask-cors</pre>
        <strong>Step 2:</strong> Start the Flask API server:<br>
        <pre>cd <?php echo realpath(__DIR__ . '/api') ?: __DIR__ . '\api'; ?>
<?php echo $python_cmd ?: 'python'; ?> app.py</pre>
        <strong>Step 3:</strong> Refresh this page to verify ✅<br><br>
        <strong>Step 4:</strong> Go to <a href="dashboard.php" style="color:#00f2ff">Dashboard</a> and analyze text — it will use the Neural Engine!
    </div>

    <p style="color: #666; margin-top: 2rem;">CyberShield Diagnostics v1.0 | <?php echo date('Y-m-d H:i:s'); ?></p>
</body>
</html>
