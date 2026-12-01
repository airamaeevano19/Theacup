<?php
session_start();
require_once '../database.php';

if (!isset($_SESSION['adviser_id'])) {
    header('Location: login.php');
    exit;
}

$adviserId = (int) $_SESSION['adviser_id'];
$adviserName = $_SESSION['adviser_name'] ?? 'Adviser';
$errorMessage = '';
$statusMessage = '';
$statusMessages = [
    'checklist_saved' => 'Project progress saved.',
    'comment_added' => 'Comment sent.',
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function adviserOwnsProject($conn, $adviserId, $projectId, &$error)
{
    $stmt = $conn->prepare('SELECT project_id FROM Project WHERE project_id = ? AND adviser_id = ?');
    if (!$stmt) {
        $error = 'Could not verify project access: ' . $conn->error;
        return false;
    }

    $stmt->bind_param('ii', $projectId, $adviserId);
    if (!$stmt->execute()) {
        $error = 'Could not verify project access: ' . $stmt->error;
        $stmt->close();
        return false;
    }

    $stmt->store_result();
    $ownsProject = $stmt->num_rows === 1;
    $stmt->close();
    return $ownsProject;
}

function projectDocumentHref($filePath)
{
    $path = str_replace('\\', '/', trim((string) $filePath));
    $segments = explode('/', trim($path, '/'));
    if ($path === '' || in_array('..', $segments, true) || strpos($path, ':') !== false) {
        return '';
    }

    return '../' . implode('/', array_map('rawurlencode', $segments));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errorMessage = 'Your request could not be verified. Please reload the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $ownershipError = '';
        $ownsProject = $projectId > 0 && adviserOwnsProject($conn, $adviserId, $projectId, $ownershipError);

        if ($ownershipError !== '') {
            $errorMessage = $ownershipError;
        } elseif (!$ownsProject) {
            $errorMessage = 'The selected project was not found.';
        } elseif ($action === 'save_checklist') {
            $milestoneNames = [
                'Title' => 'Title',
                'Chapter 1' => 'chapter 1',
                'Chapter 2' => 'chapter 2',
                'Chapter 3' => 'chapter 3',
                'Chapter 4' => 'chapter 4',
                'Chapter 5' => 'chapter 5',
                'Final Revision' => 'final revision',
            ];
            $selectedMilestones = $_POST['milestones'] ?? [];
            if (!is_array($selectedMilestones)) {
                $selectedMilestones = [];
            }
            $selectedMilestones = array_values(array_unique(array_filter(
                $selectedMilestones,
                function ($milestone) use ($milestoneNames) {
                    return is_string($milestone) && isset($milestoneNames[$milestone]);
                }
            )));

            if (!$conn->begin_transaction()) {
                $errorMessage = 'Could not save project progress: ' . $conn->error;
            } else {
                $deleteStmt = $conn->prepare('DELETE FROM Checklist WHERE project_id = ?');
                $insertStmt = $conn->prepare(
                    'INSERT INTO Checklist (chapter_number, project_id, is_approved) VALUES (?, ?, 1)'
                );

                if (!$deleteStmt || !$insertStmt) {
                    $errorMessage = 'Could not prepare checklist update: ' . $conn->error;
                } else {
                    $deleteStmt->bind_param('i', $projectId);
                    if (!$deleteStmt->execute()) {
                        $errorMessage = 'Could not clear previous checklist progress: ' . $deleteStmt->error;
                    } else {
                        foreach ($selectedMilestones as $milestone) {
                            $chapter = $milestoneNames[$milestone];
                            $insertStmt->bind_param('si', $chapter, $projectId);
                            if (!$insertStmt->execute()) {
                                $errorMessage = 'Could not save checklist progress: ' . $insertStmt->error;
                                break;
                            }
                        }
                    }
                }

                if ($deleteStmt) {
                    $deleteStmt->close();
                }
                if ($insertStmt) {
                    $insertStmt->close();
                }

                if ($errorMessage === '') {
                    $notificationStmt = $conn->prepare(
                        'INSERT INTO Notification (project_id, content) VALUES (?, ?)'
                    );
                    if (!$notificationStmt) {
                        $errorMessage = 'Could not prepare checklist notification: ' . $conn->error;
                    } else {
                        $notificationContent = 'Your adviser updated your checklist progress.';
                        $notificationStmt->bind_param('is', $projectId, $notificationContent);
                        if (!$notificationStmt->execute()) {
                            $errorMessage = 'Could not save checklist notification: ' . $notificationStmt->error;
                        }
                        $notificationStmt->close();
                    }
                }

                if ($errorMessage === '') {
                    if ($conn->commit()) {
                        header('Location: students.php?status=checklist_saved&project_id=' . $projectId);
                        exit;
                    }
                    $errorMessage = 'Could not finish saving project progress: ' . $conn->error;
                }
                $conn->rollback();
            }
        } elseif ($action === 'add_comment') {
            $comment = trim($_POST['comment'] ?? '');
            if ($comment === '') {
                $errorMessage = 'Enter a comment before sending.';
            } else {
                if (!$conn->begin_transaction()) {
                    $errorMessage = 'Could not save comment: ' . $conn->error;
                } else {
                    $stmt = $conn->prepare(
                    'INSERT INTO `Comment` (`comment`, commenter, project_id) VALUES (?, \'adviser\', ?)'
                    );
                    if (!$stmt) {
                        $errorMessage = 'Could not prepare comment: ' . $conn->error;
                    } else {
                        $stmt->bind_param('si', $comment, $projectId);
                        if (!$stmt->execute()) {
                            $errorMessage = 'Could not send comment: ' . $stmt->error;
                        }
                        $stmt->close();
                    }

                    if ($errorMessage === '') {
                        $notificationStmt = $conn->prepare(
                            'INSERT INTO Notification (project_id, content) VALUES (?, ?)'
                        );
                        if (!$notificationStmt) {
                            $errorMessage = 'Could not prepare comment notification: ' . $conn->error;
                        } else {
                            $notificationContent = 'Your adviser has left feedback on your project.';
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
        } else {
            $errorMessage = 'Unknown project action.';
        }
    }
}

if (isset($_GET['status'], $_GET['project_id']) && isset($statusMessages[$_GET['status']])) {
    $statusMessage = $statusMessages[$_GET['status']];
}

$projects = [];
$projectStmt = $conn->prepare(
    'SELECT p.project_id, p.title, p.section, p.isCapstone, p.leader_name, p.groupmate1, p.groupmate2,
            p.email, p.project_file
     FROM Project p
     WHERE p.adviser_id = ?
     ORDER BY p.project_id'
);
if ($projectStmt) {
    $projectStmt->bind_param('i', $adviserId);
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

$projectIds = array_map('intval', array_column($projects, 'project_id'));
$checklistsByProject = [];
$commentsByProject = [];
if (!empty($projectIds)) {
    $checklistStmt = $conn->prepare(
        'SELECT c.project_id, c.chapter_number FROM Checklist c
         INNER JOIN Project p ON p.project_id = c.project_id
         WHERE p.adviser_id = ? AND c.is_approved = 1'
    );
    if ($checklistStmt) {
        $checklistStmt->bind_param('i', $adviserId);
        if ($checklistStmt->execute()) {
            $checklistResult = $checklistStmt->get_result();
            while ($checklist = $checklistResult->fetch_assoc()) {
                $checklistsByProject[(int) $checklist['project_id']][] = $checklist['chapter_number'];
            }
            $checklistResult->free();
        } else {
            $errorMessage = $errorMessage ?: 'Could not load project progress: ' . $checklistStmt->error;
        }
        $checklistStmt->close();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load project progress: ' . $conn->error;
    }

    $commentStmt = $conn->prepare(
        'SELECT c.project_id, c.comment, c.commenter, c.date
         FROM `Comment` c
         INNER JOIN Project p ON p.project_id = c.project_id
         WHERE p.adviser_id = ?
         ORDER BY c.date, c.comment_id'
    );
    if ($commentStmt) {
        $commentStmt->bind_param('i', $adviserId);
        if ($commentStmt->execute()) {
            $commentResult = $commentStmt->get_result();
            while ($comment = $commentResult->fetch_assoc()) {
                $commentsByProject[(int) $comment['project_id']][] = $comment;
            }
            $commentResult->free();
        } else {
            $errorMessage = $errorMessage ?: 'Could not load project comments: ' . $commentStmt->error;
        }
        $commentStmt->close();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load project comments: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>THEACUP | Adviser Projects Table</title>
</head>

<body class="bg-success-subtle">

<!-- Progress Checklist Modal -->
<div class="modal fade" id="checklistModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="checklistModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom-0 pt-4 px-4">
        <div>
          <h5 class="modal-title fw-bold text-dark" id="checklistModalLabel">Project Progress Checklist</h5>
          <p class="text-muted small mb-0">Check off the completed milestones for this project.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body px-4 py-3">
        <form id="checklistForm" action="students.php" method="POST">
          <input type="hidden" name="action" value="save_checklist">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
          <!-- Hidden Project ID field -->
          <input type="hidden" id="checklistProjectId" name="project_id" value="">

          <div class="list-group rounded-3">
            <!-- Title -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkTitle" name="milestones[]" value="Title" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Title</span>
            </label>

            <!-- Chapter 1 -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkChapter1" name="milestones[]" value="Chapter 1" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Chapter 1</span>
            </label>

            <!-- Chapter 2 -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkChapter2" name="milestones[]" value="Chapter 2" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Chapter 2</span>
            </label>

            <!-- Chapter 3 -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkChapter3" name="milestones[]" value="Chapter 3" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Chapter 3</span>
            </label>

            <!-- Chapter 4 -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkChapter4" name="milestones[]" value="Chapter 4" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Chapter 4</span>
            </label>

            <!-- Chapter 5 -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkChapter5" name="milestones[]" value="Chapter 5" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Chapter 5</span>
            </label>

            <!-- Final Revision -->
            <label class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 px-3">
              <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="checkFinalRevision" name="milestones[]" value="Final Revision" style="width: 1.25em; height: 1.25em;">
              <span class="fw-semibold text-dark">Final Revision</span>
            </label>
          </div>
        </form>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
        <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="checklistForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save Progress</button>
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

    <?php if ($statusMessage !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show mx-auto mt-3" style="max-width: 1200px;" role="alert">
            <?= htmlspecialchars($statusMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show mx-auto mt-3" style="max-width: 1200px;" role="alert">
            <?= htmlspecialchars($errorMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="fw-bold text-dark mb-1">Projects</h2>
            <input type="search" class="form-control w-25" id="projectSearch" placeholder="Search projects" aria-label="Search projects">
        </div>
        <div class="border rounded-3 overflow-auto">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr class="table-dark">
                        <th scope="col">#</th>
                        <th scope="col">Title / Document</th>
                        <th scope="col">Students</th>
                        <th scope="col">Email</th>
                        <th scope="col"></th>
                    </tr>
                </thead>
                <tbody id="projectsTableBody">
                    <?php if (empty($projects)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No projects assigned to you.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projects as $index => $project): ?>
                            <?php
                            $projectId = (int) $project['project_id'];
                            $projectComments = $commentsByProject[$projectId] ?? [];
                            $commentsJson = htmlspecialchars(
                                json_encode($projectComments, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            $checklistJson = htmlspecialchars(
                                json_encode($checklistsByProject[$projectId] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            $documentHref = projectDocumentHref($project['project_file']);
                            ?>
                            <tr class="project-row">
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
                                <td class="text-nowrap">
                                    <button type="button"
                                        class="btn btn-info open-checklist"
                                        data-bs-toggle="modal"
                                        data-bs-target="#checklistModal"
                                        data-project-id="<?= $projectId ?>"
                                        data-checklist="<?= $checklistJson ?>">Checklist</button>
                                    <button type="button"
                                        class="btn btn-primary open-comments"
                                        data-bs-toggle="modal"
                                        data-bs-target="#commentsModal"
                                        data-project-id="<?= $projectId ?>"
                                        data-project-title="<?= htmlspecialchars($project['title'], ENT_QUOTES) ?>"
                                        data-comments="<?= $commentsJson ?>">Comments</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <tr id="noSearchResults" class="d-none">
                        <td colspan="5" class="text-center text-muted py-4">No projects match your search.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
    <script>
        const adviserDisplayName = <?= json_encode($adviserName, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const searchInput = document.getElementById('projectSearch');
        const projectRows = Array.from(document.querySelectorAll('.project-row'));
        const noSearchResults = document.getElementById('noSearchResults');

        searchInput.addEventListener('input', function() {
            const query = searchInput.value.trim().toLocaleLowerCase();
            let visibleCount = 0;
            projectRows.forEach(function(row) {
                const matches = row.textContent.toLocaleLowerCase().includes(query);
                row.classList.toggle('d-none', !matches);
                if (matches) {
                    visibleCount += 1;
                }
            });
            noSearchResults.classList.toggle('d-none', visibleCount > 0 || projectRows.length === 0);
        });

        document.querySelectorAll('.open-checklist').forEach(function(button) {
            button.addEventListener('click', function() {
                document.getElementById('checklistProjectId').value = button.dataset.projectId;
                const selectedMilestones = JSON.parse(button.dataset.checklist || '[]')
                    .map(function(milestone) { return milestone.toLocaleLowerCase(); });
                document.querySelectorAll('#checklistForm input[name="milestones[]"]').forEach(function(input) {
                    input.checked = selectedMilestones.includes(input.value.toLocaleLowerCase());
                });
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

                comments.forEach(function(comment) {
                    const isAdviser = comment.commenter === 'adviser';
                    const wrapper = document.createElement('div');
                    wrapper.className = isAdviser
                        ? 'd-flex align-items-start justify-content-end gap-2'
                        : 'd-flex align-items-start gap-2';

                    const bubble = document.createElement('div');
                    bubble.className = isAdviser
                        ? 'bg-primary text-white rounded-4 rounded-top-0 p-3 shadow-sm'
                        : 'bg-white border rounded-4 rounded-top-0 p-3 shadow-sm';
                    bubble.style.maxWidth = '78%';

                    const meta = document.createElement('div');
                    meta.className = 'd-flex align-items-center justify-content-between gap-3 mb-1';
                    const author = document.createElement('span');
                    author.className = isAdviser ? 'fw-semibold small' : 'fw-semibold small text-dark';
                    author.textContent = isAdviser ? adviserDisplayName + ' (Adviser)' : comment.commenter;
                    const date = document.createElement('span');
                    date.className = isAdviser ? 'text-white-50' : 'text-muted';
                    date.style.fontSize = '0.72rem';
                    date.textContent = comment.date;
                    meta.append(author, date);

                    const text = document.createElement('p');
                    text.className = isAdviser ? 'small mb-0' : 'small text-body mb-0';
                    text.textContent = comment.comment;
                    bubble.append(meta, text);
                    wrapper.appendChild(bubble);
                    messages.appendChild(wrapper);
                });
            });
        });

        const requestedProjectId = new URLSearchParams(window.location.search).get('project_id');
        const requestedStatus = new URLSearchParams(window.location.search).get('status');
        if (requestedProjectId && requestedStatus === 'checklist_saved') {
            const button = Array.from(document.querySelectorAll('.open-checklist'))
                .find(function(item) { return item.dataset.projectId === requestedProjectId; });
            if (button) button.click();
        } else if (requestedProjectId && requestedStatus === 'comment_added') {
            const button = Array.from(document.querySelectorAll('.open-comments'))
                .find(function(item) { return item.dataset.projectId === requestedProjectId; });
            if (button) button.click();
        }
        if (requestedProjectId && ['checklist_saved', 'comment_added'].includes(requestedStatus)) {
            const cleanUrl = new URL(window.location.href);
            cleanUrl.searchParams.delete('status');
            cleanUrl.searchParams.delete('project_id');
            window.history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
        }
    </script>
</body>

</html>