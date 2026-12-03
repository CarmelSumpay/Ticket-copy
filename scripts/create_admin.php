<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 3 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL) || trim($argv[2]) === '') {
    fwrite(STDERR, "Usage: php scripts/create_admin.php admin@example.com \"Admin Name\"\n");
    exit(1);
}

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';

try {
    $database = new Database();
    $db = $database->connection();
    $result = $db->query("SELECT COUNT(*) AS admins FROM users WHERE role = 'admin'");
    $admin_count = (int) $result->fetch_assoc()['admins'];

    if ($admin_count > 0) {
        fwrite(STDERR, "An administrator account already exists; no account was created.\n");
        exit(1);
    }

    $password = bin2hex(random_bytes(16));
    $user_store = new User($db);
    $user_store->create(trim($argv[2]), $argv[1], $password, 'admin');

    fwrite(STDOUT, "Administrator created for {$argv[1]}.\n");
    fwrite(STDOUT, "Temporary password (save it now): {$password}\n");
} catch (mysqli_sql_exception $exception) {
    error_log('Administrator setup failed: ' . $exception->getMessage());
    fwrite(STDERR, "Could not create the administrator. Check the database connection and schema.\n");
    exit(1);
}
