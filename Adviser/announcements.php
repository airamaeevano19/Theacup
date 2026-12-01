<?php
session_start();
require_once '../database.php';

if (!isset($_SESSION['adviser_id'])) {
    header('Location: login.php');
    exit;
}

$errorMessage = '';
$statusMessage = '';
$statusMessages = [
    'added' => 'Announcement posted successfully.',
    'deleted' => 'Announcement deleted successfully.',
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errorMessage = 'Your request could not be verified. Please reload the page and try again.';
    } elseif (($_POST['action'] ?? '') === 'add_announcement') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($title === '' || $content === '') {
            $errorMessage = 'Enter both a title and announcement content.';
        } else {
            $stmt = $conn->prepare('INSERT INTO Announcement (title, content) VALUES (?, ?)');
            if (!$stmt) {
                $errorMessage = 'Could not prepare announcement: ' . $conn->error;
            } else {
                $stmt->bind_param('ss', $title, $content);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: announcements.php?status=added');
                    exit;
                }
                $errorMessage = 'Could not post announcement: ' . $stmt->error;
                $stmt->close();
            }
        }
    } elseif (($_POST['action'] ?? '') === 'delete_announcement') {
        $announcementId = (int) ($_POST['id'] ?? 0);
        if ($announcementId <= 0) {
            $errorMessage = 'A valid announcement is required.';
        } else {
            $stmt = $conn->prepare('DELETE FROM Announcement WHERE announcement_id = ?');
            if (!$stmt) {
                $errorMessage = 'Could not prepare announcement deletion: ' . $conn->error;
            } else {
                $stmt->bind_param('i', $announcementId);
                if ($stmt->execute() && $stmt->affected_rows === 1) {
                    $stmt->close();
                    header('Location: announcements.php?status=deleted');
                    exit;
                }
                $errorMessage = $stmt->error !== ''
                    ? 'Could not delete announcement: ' . $stmt->error
                    : 'Announcement was not found.';
                $stmt->close();
            }
        }
    } else {
        $errorMessage = 'Unknown announcement action.';
    }
}

if (isset($_GET['status']) && isset($statusMessages[$_GET['status']])) {
    $statusMessage = $statusMessages[$_GET['status']];
}

$announcements = [];
$result = $conn->query(
    'SELECT announcement_id, title, content, date
     FROM Announcement
     ORDER BY date DESC, announcement_id DESC'
);
if ($result) {
    $announcements = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $errorMessage = $errorMessage ?: 'Could not load announcements: ' . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>THEACUP | Adviser Announcement</title>
</head>
<body class="bg-success-subtle">

<!-- Add Announcement Modal -->
<div class="modal fade" id="addModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="addAnnouncementModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom-0 pt-4 px-4">
        <div>
          <h5 class="modal-title fw-bold text-dark" id="addAnnouncementModalLabel">Add New Announcement</h5>
          <p class="text-muted small mb-0">Post a new announcement for students and advisers.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body px-4 py-3">
        <form id="addAnnouncementForm" action="announcements.php" method="POST">
          <input type="hidden" name="action" value="add_announcement">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
          <!-- Title Field -->
          <div class="form-floating mb-3">
            <input type="text" class="form-control rounded-3" id="announcementTitle" name="title" placeholder="Announcement Title" required>
            <label for="announcementTitle" class="text-muted">Announcement Title</label>
          </div>

          <!-- Content Field -->
          <div class="form-floating">
            <textarea class="form-control rounded-3" id="announcementContent" name="content" placeholder="Write your announcement here..." style="height: 150px;" required></textarea>
            <label for="announcementContent" class="text-muted">Content</label>
          </div>
        </form>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
        <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="addAnnouncementForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Post Announcement</button>
      </div>

    </div>
  </div>
</div>

<!-- Delete Announcement Confirmation Modal -->
<div class="modal fade" id="deleteModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="deleteAnnouncementModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content border-0 shadow-lg rounded-4">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
        <h5 class="modal-title fw-bold text-dark" id="deleteAnnouncementModalLabel">Delete Announcement?</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body px-4 py-3">
        <form id="deleteAnnouncementForm" action="announcements.php" method="POST">
          <input type="hidden" name="action" value="delete_announcement">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
          <!-- Hidden ID field for database deletion -->
          <input type="hidden" id="deleteAnnouncementId" name="id">
          
          <p class="text-muted small mb-0">
            Are you sure you want to remove <strong class="text-dark" id="deleteAnnouncementTitle">this announcement</strong>? This action cannot be undone.
          </p>
        </form>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer border-top-0 pb-4 px-4 pt-2 d-flex flex-nowrap gap-2">
        <button type="button" class="btn btn-light text-secondary fw-semibold w-100 rounded-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="deleteAnnouncementForm" class="btn btn-danger fw-semibold w-100 rounded-3 shadow-sm">Delete</button>
      </div>

    </div>
  </div>
</div>

<?php include 'nav.php'; ?>
<div class="container">
    <?php if ($statusMessage !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
            <?= htmlspecialchars($statusMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
            <?= htmlspecialchars($errorMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4 mt-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Announcements</h2>
            <p>Broadcast updates, deadlines, and important information.</p>
        </div>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Create Announcement</button>
        </div>
    </div>

    <div class="container d-flex flex-column gap-2">
        <?php if (empty($announcements)): ?>
            <div class="card">
                <div class="card-body text-center text-muted py-4">No announcements have been posted.</div>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $announcement): ?>
                <div class="card d-flex flex-row align-items-center justify-content-between">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($announcement['title']) ?></h5>
                        <p class="text-muted">
                            <?= htmlspecialchars(date('F j, Y, g:i A', strtotime($announcement['date']))) ?>
                        </p>
                        <p class="card-text"><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                    </div>
                    <div class="p-4">
                        <button type="button"
                            class="btn btn-danger delete-announcement"
                            data-bs-toggle="modal"
                            data-bs-target="#deleteModal"
                            data-id="<?= (int) $announcement['announcement_id'] ?>"
                            data-title="<?= htmlspecialchars($announcement['title'], ENT_QUOTES) ?>">Delete</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
<script>
    document.querySelectorAll('.delete-announcement').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('deleteAnnouncementId').value = button.dataset.id;
            document.getElementById('deleteAnnouncementTitle').textContent = button.dataset.title;
        });
    });
</script>
</body>
</html>