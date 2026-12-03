<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SESSION['user']['role'] ?? null) !== 'admin') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Administrator sign-in is required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Registration.php';

try {
    $database = new Database();
    $registration_store = new Registration($database->connection());
    echo json_encode([
        'ok' => true,
        'reports' => $registration_store->gadAnalytics(),
    ], JSON_UNESCAPED_UNICODE);
} catch (mysqli_sql_exception $exception) {
    error_log('GAD analytics database query failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Analytics are temporarily unavailable.']);
}
