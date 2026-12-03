<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../includes/functions.php';

$registrations = $_SESSION['registrations'] ?? [];
$analytics = gad_analytics($registrations);
$grand_total = calculate_total($registrations);

echo json_encode([
    'ok' => true,
    'analytics' => $analytics,
    'summary' => [
        'registrations' => count($registrations),
        'tickets' => array_sum(array_column($registrations, 'qty')),
        'revenue' => $grand_total,
    ],
], JSON_UNESCAPED_UNICODE);
