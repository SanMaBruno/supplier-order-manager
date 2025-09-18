<?php
declare(strict_types=1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = db_pdo();
    $stmt = $pdo->query('SELECT 1 as ok');
    $row = $stmt->fetch();
    echo json_encode([
        'status' => 'ok',
        'db' => 'connected',
        'result' => $row['ok'] ?? null,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);
}
