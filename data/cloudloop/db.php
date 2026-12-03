<?php
//define('WEBHOOK_SECRET', 'YOUR_SECRET_HERE');
$secretsFile = __DIR__ . '/secrets.php';
if (!is_file($secretsFile)) {
    http_response_code(500);
    exit('Server misconfiguration: missing secrets.php');
}
$secrets = require $secretsFile;

define('WEBHOOK_SECRET', $secrets['WEBHOOK_SECRET'] ?? '');
define('DB_PATH', '/home/rkey/data/cloudloop/cloudloop.sqlite');

function get_db(): PDO {
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS cloudloop_data (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        raw_payload TEXT NOT NULL,
        received_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
    ");
    return $pdo;
}

function check_secret(string $headerName): void {
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $headerName));
    $auth = $_SERVER[$serverKey] ?? ($_GET['token'] ?? '');
    //if (!is_string($auth) || !hash_equals(WEBHOOK_SECRET, $auth)) {
    if (WEBHOOK_SECRET === '' || !is_string($auth) || !hash_equals(WEBHOOK_SECRET, $auth)) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

