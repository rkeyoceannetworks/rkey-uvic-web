<?php
header('Content-Type: application/json');
if (empty($_SERVER['REMOTE_USER'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '/home/rkey/data/cloudloop/db.php';

try {
    $pdo = get_db();
    $stmt = $pdo->query("SELECT * FROM cloudloop_data ORDER BY received_at DESC LIMIT 50");
    echo json_encode($stmt->fetchAll());
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB Error']);
}
