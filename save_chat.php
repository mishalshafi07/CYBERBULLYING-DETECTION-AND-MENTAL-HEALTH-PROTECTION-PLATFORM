<?php
require_once 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("AUTH_FAILURE");
}

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['prompt']) && isset($data['response'])) {
    $user_id = $_SESSION['user_id'];
    $prompt = $data['prompt'];
    $response = $data['response'];

    $stmt = $pdo->prepare("INSERT INTO ai_chats (user_id, prompt, response) VALUES (?, ?, ?)");
    if ($stmt->execute([$user_id, $prompt, $response])) {
        echo json_encode(["status" => "LOGGED"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "DB_FAILURE"]);
    }
}
?>
