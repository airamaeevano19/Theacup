<?php
session_start();
require_once '../database.php';

if (!isset($_SESSION['panelist_id'])) {
    header('Location: login.php');
    exit;
}

$panelistId = (int) $_SESSION['panelist_id'];
$errorMessage = '';
$statusMessage = '';
$statusMessages = [
    'grade_saved' => 'Project grade saved.',
    'comment_added' => 'Comment sent.',
];
$gradeOptions = ['1.00', '1.25', '1.50', '1.75', '2.00', '2.25', '2.50', '2.75', '3.00', '5.00', 'INC'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errorMessage = 'Your request could not be verified. Please reload the page and try again.';
    } elseif (($_POST['action'] ?? '') === 'add_comment') {
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $commentInput = $_POST['comment'] ?? '';
        $comment = is_string($commentInput) ? trim($commentInput) : '';

        if ($projectId <= 0 || $comment === '') {
            $errorMessage = 'Select a project and enter a comment.';
        } else {
            $accessStmt = $conn->prepare(
                'SELECT panelist1_id, panelist2_id FROM Project
                 WHERE project_id = ? AND (panelist1_id = ? OR panelist2_id = ?)'
            );
            $commenter = '';
            if (!$accessStmt) {
                $errorMessage = 'Could not verify project access: ' . $conn->error;
            } else {
                $accessStmt->bind_param('iii', $projectId, $panelistId, $panelistId);
                if (!$accessStmt->execute()) {
                    $errorMessage = 'Could not verify project access: ' . $accessStmt->error;
                } else {
                    $accessStmt->bind_result($assignedPanelist1Id, $assignedPanelist2Id);
                    if ($accessStmt->fetch()) {
                        $commenter = (int) $assignedPanelist1Id === $panelistId ? 'panelist1' : 'panelist2';
                    } else {
                        $errorMessage = 'The selected project was not found.';
                    }
                }
                $accessStmt->close();
            }

            if ($errorMessage === '') {
                if (!$conn->begin_transaction()) {
                    $errorMessage = 'Could not save comment: ' . $conn->error;
                } else {
                    $commentStmt = $conn->prepare(
                        'INSERT INTO `Comment` (`comment`, commenter, project_id) VALUES (?, ?, ?)'
                    );
                    if (!$commentStmt) {
                        $errorMessage = 'Could not prepare comment: ' . $conn->error;
                    } else {
                        $commentStmt->bind_param('ssi', $comment, $commenter, $projectId);
                        if (!$commentStmt->execute()) {
                            $errorMessage = 'Could not send comment: ' . $commentStmt->error;
                        }
                        $commentStmt->close();
                    }

                    if ($errorMessage === '') {
                        $notificationStmt = $conn->prepare(
                            'INSERT INTO Notification (project_id, content) VALUES (?, ?)'
                        );
                        if (!$notificationStmt) {
                            $errorMessage = 'Could not prepare comment notification: ' . $conn->error;
                        } else {
                            $notificationContent = 'Your panelist has left feedback on your project.';
                            $notificationStmt->bind_param('is', $projectId, $notificationContent);
                            if (!$notificationStmt->execute()) {
                                $errorMessage = 'Could not save comment notification: ' . $notificationStmt->error;
                            }
                            $notificationStmt->close();
                        }
                    }

                    if ($errorMessage === '' && $conn->commit()) {
                        header('Location: students.php?status=comment_added&project_id=' . $projectId);
                        exit;
                    }
                    if ($errorMessage === '') {
                        $errorMessage = 'Could not finish saving comment: ' . $conn->error;
                    }
                    $conn->rollback();
                }
            }
        }
    } elseif (($_POST['action'] ?? '') === 'save_grade') {
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $grade = $_POST['grade'] ?? '';

        if ($projectId <= 0 || !in_array($grade, $gradeOptions, true)) {
            $errorMessage = 'Select a valid project and grade.';
        } else {
            $accessStmt = $conn->prepare(
                'SELECT project_id FROM Project
                 WHERE project_id = ? AND (panelist1_id = ? OR panelist2_id = ?)'
            );
            if (!$accessStmt) {
                $errorMessage = 'Could not verify project access: ' . $conn->error;
            } else {
                $accessStmt->bind_param('iii', $projectId, $panelistId, $panelistId);
                if (!$accessStmt->execute()) {
                    $errorMessage = 'Could not verify project access: ' . $accessStmt->error;
                } else {
                    $accessStmt->store_result();
                    if ($accessStmt->num_rows !== 1) {
                        $errorMessage = 'The selected project was not found.';
                    }
                }
                $accessStmt->close();
            }

            if ($errorMessage === '') {
                if (!$conn->begin_transaction()) {
                    $errorMessage = 'Could not save grade: ' . $conn->error;
                } else {
                    $gradeStmt = $conn->prepare('UPDATE Project SET grade = ? WHERE project_id = ?');
                    if (!$gradeStmt) {
                        $errorMessage = 'Could not prepare grade update: ' . $conn->error;
                    } else {
                        $gradeStmt->bind_param('si', $grade, $projectId);
                        if (!$gradeStmt->execute()) {
                            $errorMessage = 'Could not save grade: ' . $gradeStmt->error;
                        }
                        $gradeStmt->close();
                    }

                    if ($errorMessage === '') {
                        $notificationStmt = $conn->prepare(
                            'INSERT INTO Notification (project_id, content) VALUES (?, ?)'
                        );
                        if (!$notificationStmt) {
                            $errorMessage = 'Could not prepare grade notification: ' . $conn->error;
                        } else {
                            $notificationContent = 'Your panelist updated your project grade to ' . $grade . '.';
                            $notificationStmt->bind_param('is', $projectId, $notificationContent);
                            if (!$notificationStmt->execute()) {
                                $errorMessage = 'Could not save grade notification: ' . $notificationStmt->error;
                            }
                            $notificationStmt->close();
                        }
                    }

                    if ($errorMessage === '' && $conn->commit()) {
                        header('Location: students.php?status=grade_saved');
                        exit;
                    }
                    if ($errorMessage === '') {
                        $errorMessage = 'Could not finish saving grade: ' . $conn->error;
                    }
                    $conn->rollback();
                }
            }
        }
    } else {
        $errorMessage = 'Unknown project action.';
    }
}

if (isset($_GET['status']) && isset($statusMessages[$_GET['status']])) {
    $statusMessage = $statusMessages[$_GET['status']];
}

$projects = [];
$projectStmt = $conn->prepare(
    'SELECT project_id, title, section, isCapstone, leader_name, groupmate1, groupmate2,
            email, project_file, grade, panelist1_id, panelist2_id
     FROM Project
     WHERE panelist1_id = ? OR panelist2_id = ?
     ORDER BY project_id'
);
if ($projectStmt) {
    $projectStmt->bind_param('ii', $panelistId, $panelistId);
    if ($projectStmt->execute()) {
        $projectResult = $projectStmt->get_result();
        $projects = $projectResult->fetch_all(MYSQLI_ASSOC);
        $projectResult->free();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load projects: ' . $projectStmt->error;
    }
    $projectStmt->close();
} else {
    $errorMessage = $errorMessage ?: 'Could not load projects: ' . $conn->error;
}

$commentsByProject = [];
$commentListStmt = $conn->prepare(
    'SELECT c.project_id, c.comment, c.commenter, c.date
     FROM `Comment` c
     INNER JOIN Project p ON p.project_id = c.project_id
     WHERE p.panelist1_id = ? OR p.panelist2_id = ?
     ORDER BY c.date, c.comment_id'
);
if ($commentListStmt) {
    $commentListStmt->bind_param('ii', $panelistId, $panelistId);
    if ($commentListStmt->execute()) {
        $commentResult = $commentListStmt->get_result();
        while ($comment = $commentResult->fetch_assoc()) {
            $commentsByProject[(int) $comment['project_id']][] = $comment;
        }
        $commentResult->free();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load project comments: ' . $commentListStmt->error;
    }
    $commentListStmt->close();
} else {
    $errorMessage = $errorMessage ?: 'Could not load project comments: ' . $conn->error;
}

function panelistDocumentHref($filePath)
{
    $path = str_replace('\\', '/', trim((string) $filePath));
    $segments = explode('/', trim($path, '/'));
    if ($path === '' || in_array('..', $segments, true) || strpos($path, ':') !== false) {
        return '';
    }

    return '../' . implode('/', array_map('rawurlencode', $segments));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <title>THEACUP | Panelist Projects Table</title>
</head>

<body class="bg-success-subtle">

<!-- Grade Project Modal -->
<div class="modal fade" id="gradeModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="gradeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">

      <!-- Modal Header -->
      <div class="modal-header border-bottom-0 pt-4 px-4">
        <div>
          <h5 class="modal-title fw-bold text-dark" id="gradeModalLabel">Grade Project</h5>
          <p class="text-muted small mb-0" id="gradeProjectSubtitle">Theacup — BSIT4W</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body px-4 py-3">
        <form id="gradeForm" action="students.php" method="POST">
          <input type="hidden" name="action" value="save_grade">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
          <!-- Hidden Project ID field -->
          <input type="hidden" id="gradeProjectId" name="project_id" value="">

          <!-- Grade Input -->
          <div class="form-floating mb-3">
            <select class="form-select rounded-3" id="projectGrade" name="grade" required>
              <option value="" selected disabled>Select grade</option>
              <option value="1.00">1.00</option>
              <option value="1.25">1.25</option>
              <option value="1.50">1.50</option>
              <option value="1.75">1.75</option>
              <option value="2.00">2.00</option>
              <option value="2.25">2.25</option>
              <option value="2.50">2.50</option>
              <option value="2.75">2.75</option>
              <option value="3.00">3.00</option>
              <option value="5.00">5.00 (Failed)</option>
              <option value="INC">INC</option>
            </select>
            <label for="projectGrade" class="text-muted">Grade</label>
          </div>

        </form>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
        <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="gradeForm" class="btn btn-success fw-semibold px-4 rounded-3 shadow-sm">Save Grade</button>
      </div>

    </div>
  </div>
</div>

<!-- Comments Modal -->
<div class="modal fade" id="commentsModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="commentsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg rounded-4">

      <!-- Modal Header -->
      <div class="modal-header border-bottom-0 pt-4 px-4">
        <div>
          <h5 class="modal-title fw-bold text-dark" id="commentsModalLabel">Project Comments</h5>
          <p class="text-muted small mb-0" id="commentsProjectSubtitle">Theacup — Group Thread</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body: Chat History -->
      <div class="modal-body px-4 py-3 bg-light-subtle" style="max-height: 380px;" id="commentsThread">
        <!-- Hidden Project ID for saving new comments -->
        <input type="hidden" id="commentProjectId" form="newCommentForm" name="project_id" value="">
        <div class="d-flex flex-column gap-3" id="commentsMessages">
          <p class="text-muted text-center small mb-0">No comments yet.</p>
        </div>
      </div>

      <!-- Modal Footer: New Comment Input -->
      <div class="modal-footer border-top pt-3 pb-4 px-4 bg-white">
        <form id="newCommentForm" class="w-100" action="students.php" method="POST">
          <input type="hidden" name="action" value="add_comment">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
          <div class="d-flex align-items-end gap-2">
            <div class="form-floating flex-grow-1">
              <textarea class="form-control rounded-3" id="newCommentInput" name="comment" placeholder="Write a comment..." style="height: 68px;" required></textarea>
              <label for="newCommentInput" class="text-muted">Write a new comment...</label>
            </div>
            <button type="submit" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm" style="height: 68px;">
              <i class="fa-solid fa-paper-plane me-1"></i> Send
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>

<?php include 'nav.php'; ?>

<div class="container mt-4">
    <?php if ($statusMessage !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($statusMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($errorMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold text-dark mb-1">Projects</h2>
        <input type="text" class="form-control w-25" placeholder="Search Projects">
    </div>
    <div class="border rounded-3 overflow-auto">
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr class="table-dark">
                    <th scope="col">#</th>
                    <th scope="col">Title / Document</th>
                    <th scope="col">Students</th>
                    <th scope="col">Email</th>
                    <th scope="col">Grade</th>
                    <th scope="col"></th>
                </tr>
            </thead>
            <tbody>
                    <?php if (empty($projects)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No projects assigned to you.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projects as $index => $project): ?>
                            <?php
                            $projectId = (int) $project['project_id'];
                            $documentHref = panelistDocumentHref($project['project_file']);
                            $projectComments = $commentsByProject[$projectId] ?? [];
                            $commentsJson = htmlspecialchars(
                                json_encode($projectComments, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            $myCommenter = (int) $project['panelist1_id'] === $panelistId ? 'panelist1' : 'panelist2';
                            ?>
                            <tr>
                                <th scope="row"><?= $index + 1 ?></th>
                                <td>
                                    <strong><?= htmlspecialchars($project['title']) ?></strong><br>
                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($project['section'] ?? '') ?></span><br>
                                    <span class="badge <?= $project['isCapstone'] ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= $project['isCapstone'] ? 'Capstone' : 'Thesis' ?>
                                    </span><br>
                                    <?php if ($documentHref !== ''): ?>
                                        <a href="<?= htmlspecialchars($documentHref, ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                                            <small>View Document</small>
                                        </a>
                                    <?php else: ?>
                                        <small class="text-muted">No document uploaded</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span><?= htmlspecialchars($project['leader_name'] ?? '') ?></span><br>
                                    <span class="badge bg-secondary text-white">Leader</span>
                                    <?php if (!empty($project['groupmate1'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($project['groupmate1']) ?></small>
                                    <?php endif; ?>
                                    <?php if (!empty($project['groupmate2'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($project['groupmate2']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($project['email'] ?? '') ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($project['grade'] ?? '-') ?></td>
                                <td class="text-nowrap">
                                    <button type="button"
                                        class="btn btn-success open-grade"
                                        data-bs-toggle="modal"
                                        data-bs-target="#gradeModal"
                                        data-project-id="<?= (int) $project['project_id'] ?>"
                                        data-title="<?= htmlspecialchars($project['title'], ENT_QUOTES) ?>"
                                        data-section="<?= htmlspecialchars($project['section'] ?? '', ENT_QUOTES) ?>"
                                        data-grade="<?= htmlspecialchars($project['grade'] ?? '', ENT_QUOTES) ?>">Grade</button>
                                    <button type="button"
                                        class="btn btn-primary open-comments"
                                        data-bs-toggle="modal"
                                        data-bs-target="#commentsModal"
                                        data-project-id="<?= $projectId ?>"
                                        data-project-title="<?= htmlspecialchars($project['title'], ENT_QUOTES) ?>"
                                        data-my-commenter="<?= $myCommenter ?>"
                                        data-comments="<?= $commentsJson ?>">Comments</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
<script>
    const panelistDisplayName = <?= json_encode($_SESSION['panelist_name'] ?? 'Panelist', JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    document.querySelectorAll('.open-grade').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('gradeProjectId').value = button.dataset.projectId;
            document.getElementById('gradeProjectSubtitle').textContent =
                button.dataset.title + ' — ' + button.dataset.section;
            document.getElementById('projectGrade').value = button.dataset.grade;
        });
    });

    document.querySelectorAll('.open-comments').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('commentProjectId').value = button.dataset.projectId;
            document.getElementById('commentsProjectSubtitle').textContent =
                button.dataset.projectTitle + ' — Group Thread';

            const messages = document.getElementById('commentsMessages');
            messages.replaceChildren();
            const comments = JSON.parse(button.dataset.comments || '[]');
            if (comments.length === 0) {
                const emptyMessage = document.createElement('p');
                emptyMessage.className = 'text-muted text-center small mb-0';
                emptyMessage.textContent = 'No comments yet.';
                messages.appendChild(emptyMessage);
                return;
            }

            const commenterLabels = {
                panelist1: 'Panelist 1',
                panelist2: 'Panelist 2',
                adviser: 'Adviser',
                student: 'Student'
            };
            comments.forEach(function(comment) {
                const isMine = comment.commenter === button.dataset.myCommenter;
                const wrapper = document.createElement('div');
                wrapper.className = isMine
                    ? 'd-flex align-items-start justify-content-end gap-2'
                    : 'd-flex align-items-start gap-2';

                const bubble = document.createElement('div');
                bubble.className = isMine
                    ? 'bg-primary text-white rounded-4 rounded-top-0 p-3 shadow-sm'
                    : 'bg-white border rounded-4 rounded-top-0 p-3 shadow-sm';
                bubble.style.maxWidth = '78%';

                const meta = document.createElement('div');
                meta.className = 'd-flex align-items-center justify-content-between gap-3 mb-1';
                const author = document.createElement('span');
                author.className = isMine ? 'fw-semibold small' : 'fw-semibold small text-dark';
                author.textContent = isMine
                    ? panelistDisplayName + ' (' + commenterLabels[comment.commenter] + ')'
                    : commenterLabels[comment.commenter] || 'User';
                const date = document.createElement('span');
                date.className = isMine ? 'text-white-50' : 'text-muted';
                date.style.fontSize = '0.72rem';
                date.textContent = comment.date;
                meta.append(author, date);

                const text = document.createElement('p');
                text.className = isMine ? 'small mb-0' : 'small text-body mb-0';
                text.textContent = comment.comment;
                bubble.append(meta, text);
                wrapper.appendChild(bubble);
                messages.appendChild(wrapper);
            });
        });
    });

    const requestedProjectId = new URLSearchParams(window.location.search).get('project_id');
    const requestedStatus = new URLSearchParams(window.location.search).get('status');
    if (requestedProjectId && requestedStatus === 'comment_added') {
        const button = Array.from(document.querySelectorAll('.open-comments'))
            .find(function(item) { return item.dataset.projectId === requestedProjectId; });
        if (button) button.click();

        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('status');
        cleanUrl.searchParams.delete('project_id');
        window.history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
    }
</script>
</body>

</html>