<?php
/**
 * CyberShield - Neural Engine Status Check
 * Quick endpoint to verify if Gemini AI is reachable.
 * Used by dashboard to show live engine status indicator.
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache');

require_once __DIR__ . '/includes/config.php';

$api_url = $config['neural_engine_url'] . "/health";

$ch = curl_init($api_url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_CONNECTTIMEOUT => 3
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$online = false;
$engine = 'deterministic';
$label = 'Local Pattern Matching';

if ($http_code === 200 && $response) {
    $data = json_decode($response, true);
    if ($data && isset($data['status']) && $data['status'] === 'online') {
        $online = true;
        $engine = $data['engine'] ?? 'neural';
        $label = 'CyberShield AI Neural Engine (Python)';
    }
}

echo json_encode([
    'online' => $online,
    'engine' => $engine,
    'label'  => $label
]);
?>
