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
$statusMessages = [
    'title_saved' => 'Project title updated.',
    'revision_uploaded' => 'PDF revision uploaded.',
    'comment_added' => 'Message sent.',
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errorMessage = 'Your request could not be verified. Please reload the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_title') {
            $titleInput = $_POST['title'] ?? '';
            $title = is_string($titleInput) ? trim($titleInput) : '';
            if ($title === '') {
                $errorMessage = 'Project title cannot be empty.';
            } else {
                $stmt = $conn->prepare('UPDATE Project SET title = ? WHERE project_id = ?');
                if (!$stmt) {
                    $errorMessage = 'Could not prepare title update: ' . $conn->error;
                } else {
                    $stmt->bind_param('si', $title, $projectId);
                    if ($stmt->execute()) {
                        $stmt->close();
                        header('Location: students.php?status=title_saved');
                        exit;
                    }
                    $errorMessage = 'Could not update project title: ' . $stmt->error;
                    $stmt->close();
                }
            }
        } elseif ($action === 'upload_revision') {
            $upload = $_FILES['revision_pdf'] ?? null;
            if (!is_array($upload) || !isset($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK) {
                $uploadError = is_array($upload) ? ($upload['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
                $uploadMessages = [
                    UPLOAD_ERR_INI_SIZE => 'The PDF exceeds the server upload limit.',
                    UPLOAD_ERR_FORM_SIZE => 'The PDF exceeds the allowed upload size.',
                    UPLOAD_ERR_PARTIAL => 'The PDF upload was incomplete. Please try again.',
                    UPLOAD_ERR_NO_FILE => 'Select a PDF file to upload.',
                    UPLOAD_ERR_NO_TMP_DIR => 'The server upload directory is unavailable.',
                    UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded PDF.',
                    UPLOAD_ERR_EXTENSION => 'The server blocked the PDF upload.',
                ];
                $errorMessage = $uploadMessages[$uploadError] ?? 'The PDF upload failed.';
            } elseif (($upload['size'] ?? 0) <= 0 || $upload['size'] > 10 * 1024 * 1024) {
                $errorMessage = 'PDF files must be smaller than 10 MB.';
            } elseif (!is_uploaded_file($upload['tmp_name'] ?? '')) {
                $errorMessage = 'The uploaded file could not be verified.';
            } else {
                $originalName = is_string($upload['name'] ?? null) ? $upload['name'] : '';
                $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $fileHandle = fopen($upload['tmp_name'], 'rb');
                $fileHeader = $fileHandle ? fread($fileHandle, 5) : false;
                if ($fileHandle) {
                    fclose($fileHandle);
                }

                if ($fileHandle === false) {
                    $errorMessage = 'The uploaded file could not be read.';
                } elseif ($fileExtension !== 'pdf' || $fileHeader !== '%PDF-') {
                    $errorMessage = 'Only valid PDF files can be uploaded.';
                } else {
                    $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'revisions';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                        $errorMessage = 'The server could not create the PDF upload directory.';
                    } else {
                        $fileName = bin2hex(random_bytes(16)) . '.pdf';
                        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
                        $relativePath = 'uploads/revisions/' . $fileName;

                        if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                            $errorMessage = 'The server could not save the uploaded PDF.';
                        } else {
                            $stmt = $conn->prepare('UPDATE Project SET project_file = ? WHERE project_id = ?');
                            if (!$stmt) {
                                unlink($destination);
                                $errorMessage = 'Could not prepare revision update: ' . $conn->error;
                            } else {
                                $stmt->bind_param('si', $relativePath, $projectId);
                                if ($stmt->execute()) {
                                    $stmt->close();
                                    header('Location: students.php?status=revision_uploaded');
                                    exit;
                                }
                                unlink($destination);
                                $errorMessage = 'Could not save PDF revision: ' . $stmt->error;
                                $stmt->close();
                            }
                        }
                    }
                }
            }
        } elseif ($action === 'add_comment') {
            $commentInput = $_POST['comment'] ?? '';
            $comment = is_string($commentInput) ? trim($commentInput) : '';
            if ($comment === '') {
                $errorMessage = 'Enter a message before sending.';
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO `Comment` (`comment`, commenter, project_id) VALUES (?, \'student\', ?)'
                );
                if (!$stmt) {
                    $errorMessage = 'Could not prepare message: ' . $conn->error;
                } else {
                    $stmt->bind_param('si', $comment, $projectId);
                    if ($stmt->execute()) {
                        $stmt->close();
                        header('Location: students.php?status=comment_added');
                        exit;
                    }
                    $errorMessage = 'Could not send message: ' . $stmt->error;
                    $stmt->close();
                }
            }
        } else {
            $errorMessage = 'Unknown project action.';
        }
    }
}

if (isset($_GET['status']) && isset($statusMessages[$_GET['status']])) {
    $statusMessage = $statusMessages[$_GET['status']];
}

$project = null;
$projectStmt = $conn->prepare(
    'SELECT p.project_id, p.title, p.isCapstone, p.section, p.leader_name, p.groupmate1, p.groupmate2,
            p.project_file, p.grade, a.first_name AS adviser_first_name, a.last_name AS adviser_last_name,
            p1.first_name AS panelist1_first_name, p1.last_name AS panelist1_last_name,
            p2.first_name AS panelist2_first_name, p2.last_name AS panelist2_last_name
     FROM Project p
     LEFT JOIN Adviser a ON a.adviser_id = p.adviser_id
     LEFT JOIN Panelist p1 ON p1.panelist_id = p.panelist1_id
     LEFT JOIN Panelist p2 ON p2.panelist_id = p.panelist2_id
     WHERE p.project_id = ?'
);
if (!$projectStmt) {
    $errorMessage = 'Could not load project: ' . $conn->error;
} else {
    $projectStmt->bind_param('i', $projectId);
    if ($projectStmt->execute()) {
        $projectResult = $projectStmt->get_result();
        $project = $projectResult->fetch_assoc();
        $projectResult->free();
    } else {
        $errorMessage = 'Could not load project: ' . $projectStmt->error;
    }
    $projectStmt->close();
}

if (!$project) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$milestones = [
    'Title' => 'Title',
    'chapter 1' => 'Chapter 1',
    'chapter 2' => 'Chapter 2',
    'chapter 3' => 'Chapter 3',
    'chapter 4' => 'Chapter 4',
    'chapter 5' => 'Chapter 5',
    'final revision' => 'Final Revision',
];
$approvedMilestones = [];
$checklistStmt = $conn->prepare(
    'SELECT chapter_number FROM Checklist WHERE project_id = ? AND is_approved = 1'
);
if ($checklistStmt) {
    $checklistStmt->bind_param('i', $projectId);
    if ($checklistStmt->execute()) {
        $checklistResult = $checklistStmt->get_result();
        while ($checklist = $checklistResult->fetch_assoc()) {
            $approvedMilestones[$checklist['chapter_number']] = true;
        }
        $checklistResult->free();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load project checklist: ' . $checklistStmt->error;
    }
    $checklistStmt->close();
} else {
    $errorMessage = $errorMessage ?: 'Could not load project checklist: ' . $conn->error;
}

$comments = [];
$commentStmt = $conn->prepare(
    'SELECT comment, commenter, date FROM `Comment` WHERE project_id = ? ORDER BY date, comment_id'
);
if ($commentStmt) {
    $commentStmt->bind_param('i', $projectId);
    if ($commentStmt->execute()) {
        $commentResult = $commentStmt->get_result();
        $comments = $commentResult->fetch_all(MYSQLI_ASSOC);
        $commentResult->free();
    } else {
        $errorMessage = $errorMessage ?: 'Could not load messages: ' . $commentStmt->error;
    }
    $commentStmt->close();
} else {
    $errorMessage = $errorMessage ?: 'Could not load messages: ' . $conn->error;
}

$latestAnnouncement = null;
$announcementResult = $conn->query(
    'SELECT title, date FROM Announcement ORDER BY date DESC, announcement_id DESC LIMIT 1'
);
if ($announcementResult) {
    $latestAnnouncement = $announcementResult->fetch_assoc();
    $announcementResult->free();
} else {
    $errorMessage = $errorMessage ?: 'Could not load latest announcement: ' . $conn->error;
}

$approvedCount = count($approvedMilestones);
$milestoneCount = count($milestones);
$progressPercent = (int) round(($approvedCount / $milestoneCount) * 100);
$documentHref = '';
$documentName = '';
if (!empty($project['project_file'])) {
    $relativePath = str_replace('\\', '/', trim($project['project_file']));
    $segments = explode('/', trim($relativePath, '/'));
    if (!in_array('..', $segments, true) && strpos($relativePath, ':') === false) {
        $localPath = dirname(__DIR__) . DIRECTORY_SEPARATOR .
            str_replace('/', DIRECTORY_SEPARATOR, implode('/', $segments));
        if (is_file($localPath)) {
            $documentHref = '../' . implode('/', array_map('rawurlencode', $segments));
            $documentName = basename($relativePath);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <title>THEACUP | Students Project Table</title>
</head>

<body class="bg-success-subtle">

  <!-- Edit Title Modal -->
  <div class="modal fade" id="editTitleModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editTitleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4">
        <div class="modal-header border-bottom-0 pt-4 px-4">
          <div>
            <h5 class="modal-title fw-bold text-dark" id="editTitleModalLabel">Edit Project Title</h5>
            <p class="text-muted small mb-0">Update your capstone or thesis title.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <form id="editTitleForm" action="students.php" method="POST">
            <input type="hidden" name="action" value="update_title">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
            <div class="form-floating">
              <input type="text" class="form-control rounded-3" id="projectTitleInput" name="title" value="<?= htmlspecialchars($project['title'], ENT_QUOTES) ?>" maxlength="255" placeholder="Project Title" required>
              <label for="projectTitleInput" class="text-muted">Project Title</label>
            </div>
          </form>
        </div>
        <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
          <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" form="editTitleForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save Title</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Upload Revision Modal -->
  <div class="modal fade" id="uploadRevisionModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="uploadRevisionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4">
        <div class="modal-header border-bottom-0 pt-4 px-4">
          <div>
            <h5 class="modal-title fw-bold text-dark" id="uploadRevisionModalLabel">Upload PDF Revision</h5>
            <p class="text-muted small mb-0">Submit your latest manuscript in PDF format.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <form id="uploadRevisionForm" action="students.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload_revision">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
            <div class="mb-2">
              <label for="revisionPdfFile" class="form-label small fw-semibold text-dark">Select PDF File</label>
              <input type="file" class="form-control rounded-3" id="revisionPdfFile" name="revision_pdf" accept="application/pdf,.pdf" required>
            </div>
            <div class="form-text">
              <?= $documentName !== '' ? 'Current file: ' . htmlspecialchars($documentName) : 'No revision uploaded yet.' ?>
              Maximum file size: 10 MB.
            </div>
          </form>
        </div>
        <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
          <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" form="uploadRevisionForm" class="btn btn-success fw-semibold px-4 rounded-3 shadow-sm">Upload</button>
        </div>
      </div>
    </div>
  </div>

  <?php include 'nav.php'; ?>
  <!-- Main Content -->
  <div class="container my-4">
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

    <!-- Project Overview Hero Card -->
    <div class="card border-0 shadow-lg rounded-4 mb-4">
      <div class="card-body p-3 p-sm-4 p-md-5">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-stretch align-items-xl-start gap-4">

          <!-- Left / Main Info (Fills available width) -->
          <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <span class="badge <?= $project['isCapstone'] ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-3 py-1">
                <?= $project['isCapstone'] ? 'Capstone' : 'Thesis' ?>
              </span>
              <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1"><?= htmlspecialchars($project['section'] ?? '') ?></span>
              <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                Grade: <?= htmlspecialchars($project['grade'] ?? 'Not graded') ?>
              </span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
              <h1 class="h3 fw-bold text-dark mb-0"><?= htmlspecialchars($project['title']) ?></h1>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#editTitleModal">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Title
              </button>
            </div>

            <div class="row g-3 small">
              <div class="col-12 col-md-6">
                <div class="p-3 bg-light rounded-3 border h-100 w-100">
                  <div class="fw-semibold text-dark mb-1">
                    <i class="fa-solid fa-users text-primary me-1"></i> Group Members
                  </div>
                  <div class="fw-semibold text-dark text-break">
                    <?= htmlspecialchars($project['leader_name'] ?? '') ?>
                    <span class="badge bg-secondary-subtle text-secondary ms-1">Leader</span>
                  </div>
                  <?php if (!empty($project['groupmate1'])): ?>
                    <div class="text-muted text-break"><?= htmlspecialchars($project['groupmate1']) ?></div>
                  <?php endif; ?>
                  <?php if (!empty($project['groupmate2'])): ?>
                    <div class="text-muted text-break"><?= htmlspecialchars($project['groupmate2']) ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-12 col-md-6">
                <div class="p-3 bg-light rounded-3 border h-100 w-100">
                  <div class="fw-semibold text-dark mb-1">
                    <i class="fa-solid fa-user-tie text-info me-1"></i> Committee
                  </div>
                  <div class="fw-semibold text-dark text-break">
                    <?= htmlspecialchars(trim(($project['adviser_first_name'] ?? '') . ' ' . ($project['adviser_last_name'] ?? ''))) ?>
                    <span class="badge bg-info-subtle text-info-emphasis ms-1">Adviser</span>
                  </div>
                  <div class="text-muted text-break">
                    <?= htmlspecialchars(trim(($project['panelist1_first_name'] ?? '') . ' ' . ($project['panelist1_last_name'] ?? ''))) ?>
                    <span class="text-secondary">(Panelist 1)</span>
                  </div>
                  <div class="text-muted text-break">
                    <?= htmlspecialchars(trim(($project['panelist2_first_name'] ?? '') . ' ' . ($project['panelist2_last_name'] ?? ''))) ?>
                    <span class="text-secondary">(Panelist 2)</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick Actions (Full-width on mobile, clean column on desktop) -->
          <div class="d-flex flex-column flex-sm-row flex-xl-column gap-2 flex-shrink-0">
            <?php if ($documentHref !== ''): ?>
              <a href="<?= htmlspecialchars($documentHref, ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary rounded-3 px-3 py-2 fw-semibold text-nowrap flex-fill">
                <i class="fa-solid fa-file-pdf me-1"></i> View Current PDF
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-outline-secondary rounded-3 px-3 py-2 fw-semibold text-nowrap flex-fill" disabled>
                <i class="fa-solid fa-file-pdf me-1"></i> No Current PDF
              </button>
            <?php endif; ?>
            <button type="button" class="btn btn-primary rounded-3 px-3 py-2 fw-semibold shadow-sm text-nowrap flex-fill" data-bs-toggle="modal" data-bs-target="#uploadRevisionModal">
              <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload Revision
            </button>
          </div>

        </div>
      </div>
    </div>

    <!-- Top Summary Strip -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 w-100">
          <div class="card-body p-3 p-sm-4 d-flex align-items-center gap-3">
            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle flex-shrink-0" style="width: 48px; height: 48px;">
              <i class="fa-solid fa-list-check fs-5"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
              <div class="text-muted small">Milestone Progress</div>
              <div class="fw-bold text-dark fs-5"><?= $progressPercent ?>% <span class="small fw-normal text-muted">(<?= $approvedCount ?> / <?= $milestoneCount ?>)</span></div>
              <div class="progress mt-1" style="height: 6px;">
                <div class="progress-bar bg-success" role="progressbar" style="width: <?= $progressPercent ?>%;" aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 w-100">
          <div class="card-body p-3 p-sm-4 d-flex align-items-center gap-3">
            <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle flex-shrink-0" style="width: 48px; height: 48px;">
              <i class="fa-solid fa-file-lines fs-5"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
              <div class="text-muted small">Latest Manuscript</div>
              <div class="fw-bold text-dark text-truncate" title="<?= htmlspecialchars($documentName !== '' ? $documentName : 'No revision uploaded') ?>">
                <?= htmlspecialchars($documentName !== '' ? $documentName : 'No revision uploaded') ?>
              </div>
              <small class="text-muted d-block"><?= $documentName !== '' ? 'Current PDF revision' : 'Upload a PDF revision to get started.' ?></small>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 w-100">
          <div class="card-body p-3 p-sm-4 d-flex align-items-center gap-3">
            <div class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis rounded-circle flex-shrink-0" style="width: 48px; height: 48px;">
              <i class="fa-solid fa-bullhorn fs-5"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
              <div class="text-muted small">Latest Announcement</div>
              <?php if ($latestAnnouncement): ?>
                <div class="fw-bold text-dark text-truncate" title="<?= htmlspecialchars($latestAnnouncement['title'], ENT_QUOTES) ?>">
                  <?= htmlspecialchars($latestAnnouncement['title']) ?>
                </div>
                <small class="text-muted d-block"><?= htmlspecialchars(date('M j, Y', strtotime($latestAnnouncement['date']))) ?></small>
              <?php else: ?>
                <div class="fw-bold text-dark">No announcements</div>
                <small class="text-muted d-block">Check back for updates.</small>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
  <div>
    <!-- Main 2-Column Workspace -->
    <div class="container my-4">
      <div class="row g-3 g-md-4 align-items-stretch">

        <!-- Left Column: Checklist + Announcements -->
        <div class="col-12 col-lg-5 d-flex flex-column gap-3 gap-md-4">

          <!-- Checklist Card -->
          <div class="card border-0 shadow-lg rounded-4 w-100">
            <div class="card-header bg-white border-bottom-0 pt-3 pt-md-4 px-3 px-sm-4 pb-2">
              <h2 class="h5 fw-bold text-dark mb-0">Project Checklist</h2>
              <p class="text-muted small mb-0">Milestones approved by your adviser</p>
            </div>
            <div class="card-body px-3 px-sm-4 pb-3 pb-md-4 pt-2">
              <div class="list-group rounded-3 w-100">
                <?php foreach ($milestones as $databaseMilestone => $label): ?>
                  <?php $isApproved = isset($approvedMilestones[$databaseMilestone]); ?>
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-2 px-3 <?= $isApproved ? 'bg-success-subtle border-success-subtle' : '' ?>">
                    <span class="<?= $isApproved ? 'fw-semibold text-dark' : 'text-muted' ?> small text-break"><?= htmlspecialchars($label) ?></span>
                    <?php if ($isApproved): ?>
                      <span class="badge bg-success rounded-pill flex-shrink-0">Approved</span>
                    <?php else: ?>
                      <span class="badge bg-secondary-subtle text-secondary border rounded-pill flex-shrink-0">Pending</span>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Column: Group Comments & Feedback Thread -->
        <div class="col-12 col-lg-7 d-flex">
          <div class="card border-0 shadow-lg rounded-4 h-100 w-100 d-flex flex-column">
            <div class="card-header bg-white border-bottom-0 pt-3 pt-md-4 px-3 px-sm-4 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="min-w-0">
                <h2 class="h5 fw-bold text-dark mb-0">Group Messages &amp; Feedback</h2>
                <p class="text-muted small mb-0">Conversation with your adviser and panelists</p>
              </div>
              <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 flex-shrink-0">
                <i class="fa-solid fa-comments me-1"></i> Thread
              </span>
            </div>

            <div class="card-body px-3 px-sm-4 py-3 bg-light-subtle mx-2 mx-sm-3 my-2 rounded-4 flex-grow-1" style="max-height: 430px; overflow-y: auto;" id="studentCommentsThread">
              <div class="d-flex flex-column gap-3" id="studentCommentsList">
                <?php if (empty($comments)): ?>
                  <p class="text-muted text-center small mb-0">No messages yet.</p>
                <?php else: ?>
                  <?php foreach ($comments as $comment): ?>
                    <?php
                    $isStudentComment = $comment['commenter'] === 'student';
                    $commenterLabels = [
                        'student' => 'Leader',
                        'adviser' => 'Adviser',
                        'panelist1' => 'Panelist 1',
                        'panelist2' => 'Panelist 2',
                    ];
                    $commenterNames = [
                        'adviser' => trim(($project['adviser_first_name'] ?? '') . ' ' . ($project['adviser_last_name'] ?? '')),
                        'panelist1' => trim(($project['panelist1_first_name'] ?? '') . ' ' . ($project['panelist1_last_name'] ?? '')),
                        'panelist2' => trim(($project['panelist2_first_name'] ?? '') . ' ' . ($project['panelist2_last_name'] ?? '')),
                    ];
                    $commenterName = $isStudentComment
                        ? ($project['leader_name'] ?: 'Student')
                        : ($commenterNames[$comment['commenter']] ?: $commenterLabels[$comment['commenter']]);
                    $avatar = strtoupper(substr($commenterName, 0, 2));
                    ?>
                    <div class="d-flex align-items-start <?= $isStudentComment ? 'justify-content-end' : '' ?> gap-2 w-100">
                      <?php if (!$isStudentComment): ?>
                        <div class="d-inline-flex align-items-center justify-content-center bg-secondary-subtle text-secondary rounded-circle flex-shrink-0 fw-bold small" style="width: 36px; height: 36px;">
                          <?= htmlspecialchars($avatar) ?>
                        </div>
                      <?php endif; ?>
                      <div class="<?= $isStudentComment ? 'bg-primary text-white' : 'bg-white border' ?> rounded-4 rounded-top-0 p-3 shadow-sm flex-grow-1" style="max-width: 85%;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                          <span class="fw-semibold small text-break">
                            <?= htmlspecialchars($commenterName) ?>
                            <span class="badge <?= $isStudentComment ? 'bg-white bg-opacity-25 text-white' : 'bg-secondary-subtle text-secondary' ?> ms-1">
                              <?= htmlspecialchars($commenterLabels[$comment['commenter']]) ?>
                            </span>
                          </span>
                          <span class="<?= $isStudentComment ? 'text-white-50' : 'text-muted' ?> ms-auto" style="font-size: 0.72rem;">
                            <?= htmlspecialchars(date('M j, Y, g:i A', strtotime($comment['date']))) ?>
                          </span>
                        </div>
                        <p class="small <?= $isStudentComment ? 'mb-0' : 'text-body mb-0' ?> text-break"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                      </div>
                      <?php if ($isStudentComment): ?>
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle flex-shrink-0 fw-bold small" style="width: 36px; height: 36px;">
                          <?= htmlspecialchars($avatar) ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>

            <!-- New Comment Composer -->
            <div class="card-footer bg-white border-top-0 pt-2 pb-3 pb-md-4 px-3 px-sm-4">
              <form id="studentCommentForm" class="w-100" action="students.php" method="POST">
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
                <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-end gap-2">
                  <div class="form-floating flex-grow-1">
                    <textarea class="form-control rounded-3" id="studentCommentInput" name="comment" placeholder="Write a message..." style="height: 64px;" required></textarea>
                    <label for="studentCommentInput" class="text-muted">Write a message to your committee...</label>
                  </div>
                  <button type="submit" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm flex-shrink-0" style="min-height: 64px;">
                    <i class="fa-solid fa-paper-plane me-1"></i> Send
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

      </div>
    </div>





    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
</body>

</html>