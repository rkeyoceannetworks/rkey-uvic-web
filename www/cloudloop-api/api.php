<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

require_once '/home/rkey/data/cloudloop/db.php';
check_secret('X-API-Key');

$deviceId  = $_GET['device_id']  ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate   = $_GET['end_date']   ?? '';

$query = "SELECT * FROM cloudloop_data WHERE 1=1";
$params = [];

if ($deviceId !== '')  { $query .= " AND raw_payload LIKE ?"; $params[] = "%{$deviceId}%"; }
if ($startDate !== '') { $query .= " AND received_at >= ?";   $params[] = "{$startDate} 00:00:00"; }
if ($endDate !== '')   { $query .= " AND received_at <= ?";   $params[] = "{$endDate} 23:59:59"; }
$query .= " ORDER BY received_at DESC LIMIT 500";

try {
    $pdo = get_db();
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB Error']);
}
