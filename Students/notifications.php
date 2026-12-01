<?php
session_start();
require_once '../database.php';

if (!isset($_SESSION['project_id'])) {
    header('Location: login.php');
    exit;
}

$projectId = (int) $_SESSION['project_id'];
$errorMessage = '';
$statusMessage = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $errorMessage = 'Your request could not be verified. Please reload the page and try again.';
    } elseif (($_POST['action'] ?? '') !== 'mark_all_read') {
        $errorMessage = 'Unknown notification action.';
    } else {
        $stmt = $conn->prepare('UPDATE Notification SET is_read = 1 WHERE project_id = ? AND is_read = 0');
        if (!$stmt) {
            $errorMessage = 'Could not prepare notification update: ' . $conn->error;
        } else {
            $stmt->bind_param('i', $projectId);
            if ($stmt->execute()) {
                $stmt->close();
                header('Location: notifications.php?status=read');
                exit;
            }
            $errorMessage = 'Could not mark notifications as read: ' . $stmt->error;
            $stmt->close();
        }
    }
}

if (($_GET['status'] ?? '') === 'read') {
    $statusMessage = 'All notifications marked as read.';
}

$notifications = [];
$stmt = $conn->prepare(
    'SELECT notification_id, content, date, is_read
     FROM Notification
     WHERE project_id = ?
     ORDER BY date DESC, notification_id DESC'
);
if (!$stmt) {
    $errorMessage = $errorMessage ?: 'Could not prepare notifications: ' . $conn->error;
} else {
    $stmt->bind_param('i', $projectId);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $notifications = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load notifications: ' . $stmt->error;
    }
    $stmt->close();
}

$hasUnreadNotifications = false;
foreach ($notifications as $notification) {
    if (!(bool) $notification['is_read']) {
        $hasUnreadNotifications = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>THEACUP | Students Notification</title>
</head>

<body class="bg-success-subtle">
    <?php include 'nav.php'; ?>
    <div class="container my-4" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="fw-bold text-dark mb-1">Notifications</h2>
                <small class="text-muted">Updates on your checklist progress, feedback, and grades</small>
            </div>
            <?php if ($hasUnreadNotifications): ?>
                <form method="POST" class="m-0">
                    <input type="hidden" name="action" value="mark_all_read">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Mark all as read</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($statusMessage !== ''): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($notifications)): ?>
            <div class="list-group shadow-sm rounded-3">
                <div class="list-group-item p-4 text-center text-muted">You have no notifications yet.</div>
            </div>
        <?php else: ?>
            <div class="list-group shadow-sm rounded-3">
                <?php foreach ($notifications as $notification): ?>
                    <?php $isRead = (bool) $notification['is_read']; ?>
                    <div class="list-group-item p-3 <?= $isRead ? '' : 'bg-primary-subtle border-start border-primary border-4' ?>">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                            <?php if (!$isRead): ?>
                                <span class="badge bg-primary">New</span>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                            <small class="text-muted">
                                <?= htmlspecialchars(date('F j, Y g:i A', strtotime($notification['date'])), ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        </div>
                        <p class="mb-0 small <?= $isRead ? 'text-muted' : 'fw-semibold text-dark' ?>">
                            <?= htmlspecialchars($notification['content'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>

</body>

</html>