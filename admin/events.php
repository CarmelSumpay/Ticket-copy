<?php
session_start();

if (($_SESSION['user']['role'] ?? null) !== 'admin') {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';

$error = '';
$success = $_SESSION['event_success'] ?? '';
unset($_SESSION['event_success']);
$name = '';
$event_date = '';
$editing_id = null;
$events = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted_token) || !hash_equals($_SESSION['csrf_token'], $submitted_token)) {
        http_response_code(400);
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            $database = new Database();
            $db = $database->connection();

            if ($action === 'delete') {
                $id_input = $_POST['id'] ?? '';
                $id = filter_var(is_string($id_input) ? $id_input : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false) {
                    $error = 'Choose a valid event to delete.';
                } else {
                    $stmt = $db->prepare('DELETE FROM events WHERE id = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();

                    if ($stmt->affected_rows === 0) {
                        $error = 'That event no longer exists.';
                    } else {
                        $_SESSION['event_success'] = 'Event deleted.';
                        header('Location: events.php');
                        exit;
                    }
                }
            } elseif ($action === 'create' || $action === 'update') {
                $name_input = $_POST['name'] ?? '';
                $date_input = $_POST['event_date'] ?? '';
                $name = is_string($name_input) ? trim($name_input) : '';
                $event_date = is_string($date_input) ? trim($date_input) : '';
                if ($action === 'update') {
                    $id_input = $_POST['id'] ?? '';
                    $editing_id = filter_var(is_string($id_input) ? $id_input : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                }

                if ($name === '' || strlen($name) > 180) {
                    $error = 'Enter an event title of 1 to 180 characters.';
                } elseif ($event_date === '' || strlen($event_date) > 50) {
                    $error = 'Enter an event date of 1 to 50 characters.';
                } elseif ($action === 'create') {
                    $event_key = strtolower($name);
                    $event_key = preg_replace('/[^a-z0-9]+/', '_', $event_key);
                    $event_key = trim(substr($event_key, 0, 100), '_');
                    if ($event_key === '') {
                        $event_key = 'event';
                    }

                    $base_key = substr($event_key, 0, 90);
                    $suffix = 1;
                    do {
                        $stmt = $db->prepare('SELECT id FROM events WHERE event_key = ?');
                        $stmt->bind_param('s', $event_key);
                        $stmt->execute();
                        $exists = $stmt->get_result()->num_rows > 0;
                        $stmt->close();
                        if ($exists) {
                            $event_key = $base_key . '_' . $suffix;
                            $suffix++;
                        }
                    } while ($exists);

                    $stmt = $db->prepare('INSERT INTO events (event_key, name, event_date) VALUES (?, ?, ?)');
                    $stmt->bind_param('sss', $event_key, $name, $event_date);
                    $stmt->execute();
                    $_SESSION['event_success'] = 'Event added.';
                    header('Location: events.php');
                    exit;
                } else {
                    if ($editing_id === false) {
                        $error = 'Choose a valid event to update.';
                    } else {
                        $id = $editing_id;
                        $stmt = $db->prepare('UPDATE events SET name = ?, event_date = ? WHERE id = ?');
                        $stmt->bind_param('ssi', $name, $event_date, $id);
                        $stmt->execute();
                        if ($stmt->affected_rows === 0) {
                            $check = $db->prepare('SELECT id FROM events WHERE id = ?');
                            $check->bind_param('i', $id);
                            $check->execute();
                            if ($check->get_result()->num_rows === 0) {
                                $error = 'That event no longer exists.';
                            }
                            $check->close();
                        }

                        if ($error === '') {
                            $_SESSION['event_success'] = 'Event updated.';
                            header('Location: events.php');
                            exit;
                        }
                        $editing_id = $id;
                    }
                }
            } else {
                $error = 'Choose a valid event action.';
            }
        } catch (mysqli_sql_exception $exception) {
            error_log('Event management database operation failed: ' . $exception->getMessage());
            if ($exception->getCode() === 1451) {
                $error = 'This event cannot be deleted because registrations refer to it.';
            } elseif ($exception->getCode() === 1142) {
                $error = 'The database account lacks permission for this action. Grant UPDATE and DELETE on the events table to the account used by this site.';
            } else {
                http_response_code(503);
                $error = 'Event management is temporarily unavailable. Check the database connection and schema.';
            }
        }
    }
}

try {
    $database = new Database();
    $db = $database->connection();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
        $edit_input = $_GET['edit'];
        $editing_id = filter_var(is_string($edit_input) ? $edit_input : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($editing_id === false) {
            $editing_id = null;
            $error = 'Choose a valid event to edit.';
        } else {
            $stmt = $db->prepare('SELECT id, event_key, name, event_date FROM events WHERE id = ?');
            $stmt->bind_param('i', $editing_id);
            $stmt->execute();
            $editing_event = $stmt->get_result()->fetch_assoc();
            if ($editing_event === null) {
                $editing_id = null;
                $error = 'That event no longer exists.';
            } else {
                $name = $editing_event['name'];
                $event_date = $editing_event['event_date'];
            }
            $stmt->close();
        }
    }

    $stmt = $db->prepare('SELECT id, event_key, name, event_date FROM events ORDER BY event_date, name');
    $stmt->execute();
    $result = $stmt->get_result();
    while ($event_row = $result->fetch_assoc()) {
        $events[] = $event_row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Event management page query failed: ' . $exception->getMessage());
    http_response_code(503);
    $error = $exception->getCode() === 1142
        ? 'The database account lacks permission to read the events table.'
        : 'Events could not be loaded. Check the database connection and schema.';
}

$is_editing = is_int($editing_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage events | GATEPASS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header>
    <h1>GATEPASS</h1>
    <div class="admin-header-meta">
        <p class="header-counter">Admin: <?= e($_SESSION['user']['name']) ?></p>
        <a class="admin-link" href="../index.php">Ticketing site</a>
    </div>
    <nav class="admin-nav" aria-label="Admin navigation">
        <a class="admin-link is-active" href="events.php" aria-current="page">Manage events</a>
        <a class="admin-link" href="index.php">GAD reports</a>
    </nav>
</header>
<main>
    <section class="box event-management" aria-labelledby="events-title">
        <div class="section-head">
            <p class="hero-eyebrow">ADMIN PORTAL</p>
            <h2 class="section-title" id="events-title">Manage events</h2>
            <p class="section-sub">Add, edit, or remove events in the database.</p>
        </div>

        <?php if ($success !== ''): ?>
        <p class="event-message" role="status"><?= e($success) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
        <div class="errors" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <h3><?= $is_editing ? 'Edit event' : 'Add event' ?></h3>
        <form class="event-admin-form" method="post" action="events.php<?= $is_editing ? '?edit=' . $editing_id : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="<?= $is_editing ? 'update' : 'create' ?>">
            <?php if ($is_editing): ?>
            <input type="hidden" name="id" value="<?= $editing_id ?>">
            <?php endif; ?>
            <label>Event title
                <input type="text" name="name" maxlength="180" value="<?= e($name) ?>" required>
            </label>
            <label>Event date
                <input type="text" name="event_date" maxlength="50" value="<?= e($event_date) ?>" placeholder="e.g. November 4, 2026" required>
            </label>
            <div class="event-form-actions">
                <button type="submit" class="btn-primary"><?= $is_editing ? 'Save changes' : 'Add event' ?></button>
                <?php if ($is_editing): ?>
                <a class="admin-link" href="events.php">Cancel</a>
                <?php endif; ?>
            </div>
        </form>

        <h3>Existing events</h3>
        <div class="table-wrap">
            <table class="attendee-table event-table">
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Date</th>
                        <th scope="col">Event key</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($events === []): ?>
                    <tr><td colspan="4">No events found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($events as $event_row): ?>
                    <tr>
                        <td><?= e($event_row['name']) ?></td>
                        <td><?= e($event_row['event_date']) ?></td>
                        <td><code><?= e($event_row['event_key']) ?></code></td>
                        <td>
                            <div class="event-actions">
                                <a class="sort-pill" href="events.php?edit=<?= (int) $event_row['id'] ?>">Edit</a>
                                <form method="post" action="events.php" onsubmit="return confirm('Delete this event?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $event_row['id'] ?>">
                                    <button class="event-delete" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="field-hint">The current events table stores only a title, date, and event key. Price, capacity, and status are not part of its schema.</p>
    </section>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <button type="submit" class="gad-logout">Sign out</button>
    </form>
</main>
</body>
</html>
