<?php
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

require_once '/home/rkey/data/cloudloop/db.php';
check_secret('X-Webhook-Secret');

$raw = file_get_contents('php://input');
$decoded = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Ingest failed']);
    exit;
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare("INSERT INTO cloudloop_data (raw_payload) VALUES (?)");
    $stmt->execute([json_encode($decoded)]);

    $body = json_encode(['status' => 'success']);
    header('Content-Length: ' . strlen($body));
    echo $body;
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['error' => 'Ingest failed']);
}
