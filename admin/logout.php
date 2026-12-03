<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$submitted_token = $_POST['csrf_token'] ?? '';
if (!is_string($submitted_token) || !hash_equals($_SESSION['csrf_token'] ?? '', $submitted_token)) {
    http_response_code(400);
    exit('Invalid session token.');
}

unset($_SESSION['user']);
session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header('Location: login.php');
exit;
