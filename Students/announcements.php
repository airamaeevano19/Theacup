<?php
session_start();
require_once '../database.php';

if (!isset($_SESSION['project_id'])) {
    header('Location: login.php');
    exit;
}

$errorMessage = '';
$announcements = [];
$result = $conn->query(
    'SELECT title, content, date
     FROM Announcement
     ORDER BY date DESC, announcement_id DESC'
);
if ($result) {
    $announcements = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $errorMessage = 'Could not load announcements: ' . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <title>THEACUP | Student Announcement</title>
</head>

<body class="bg-success-subtle">

    <?php include 'nav.php'; ?>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 mt-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">Announcements</h2>
                <p class="text-muted mb-0">View updates and important informations from adviser.</p>
            </div>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-column gap-3">
            <?php if (empty($announcements)): ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 text-center text-muted">No announcements have been posted.</div>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $announcement): ?>
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h5 class="card-title fw-bold text-dark mb-0">
                                    <?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="badge bg-light text-muted border rounded-pill px-3 py-1 fw-normal">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= htmlspecialchars(date('F j, Y, g:i A', strtotime($announcement['date'])), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <p class="card-text text-secondary mb-0">
                                <?= nl2br(htmlspecialchars($announcement['content'], ENT_QUOTES, 'UTF-8')) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
</body>

</html>