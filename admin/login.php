<?php
session_start();

require_once __DIR__ . '/../includes/functions.php';

if (($_SESSION['user']['role'] ?? null) === 'admin') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_input = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $submitted_token = $_POST['csrf_token'] ?? '';
    $email = is_string($email_input) ? trim($email_input) : '';
    $password = is_string($password) ? $password : '';

    if (!is_string($submitted_token) || !hash_equals($_SESSION['csrf_token'], $submitted_token)) {
        http_response_code(400);
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        try {
            require_once __DIR__ . '/../classes/Database.php';
            require_once __DIR__ . '/../classes/User.php';

            $database = new Database();
            $user_store = new User($database->connection());
            $user = $user_store->authenticate($email, $password);

            if ($user !== null && $user['role'] === 'admin') {
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }

            $error = 'The email or password is incorrect.';
        } catch (mysqli_sql_exception $exception) {
            error_log('Administrator sign-in database query failed: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Sign-in is temporarily unavailable. Check the database connection.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign-in | GATEPASS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header>
    <h1>GATEPASS</h1>
    <a class="admin-link" href="../index.php">Back to ticketing</a>
</header>
<main>
    <section class="box admin-auth">
        <div class="section-head">
            <p class="hero-eyebrow">ADMIN PORTAL</p>
            <h2 class="section-title">Sign in</h2>
            <p class="section-sub">Administrator access is required to view aggregated GAD reports.</p>
        </div>
        <?php if ($error !== ''): ?>
        <div class="errors" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <label>Email
                <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
            </label>
            <label>Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit" class="btn-primary">Sign in</button>
        </form>
    </section>
</main>
</body>
</html>
