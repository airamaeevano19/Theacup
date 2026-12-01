<?php
require_once '../database.php';
$errorMessage = '';
$statusMessage = '';

if (isset($_GET['status'])) {
    $statusMessages = [
        'project_added' => 'Project added successfully.',
        'project_updated' => 'Project updated successfully.',
        'project_deleted' => 'Project deleted successfully.',
    ];
    $statusMessage = $statusMessages[$_GET['status']] ?? '';
}

$advisers = [];
$panelists = [];
$adviserResult = $conn->query('SELECT adviser_id, first_name, last_name FROM Adviser ORDER BY first_name, last_name');
if ($adviserResult) {
    $advisers = $adviserResult->fetch_all(MYSQLI_ASSOC);
    $adviserResult->free();
}
$panelistResult = $conn->query('SELECT panelist_id, first_name, last_name FROM Panelist ORDER BY first_name, last_name');
if ($panelistResult) {
    $panelists = $panelistResult->fetch_all(MYSQLI_ASSOC);
    $panelistResult->free();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_project') {
        $title = trim($_POST['title'] ?? '');
        $type = $_POST['type'] ?? '';
        $section = trim($_POST['section'] ?? '');
        $leaderName = trim($_POST['leader_name'] ?? '');
        $groupmate1 = trim($_POST['groupmate_1'] ?? '');
        $groupmate2 = trim($_POST['groupmate_2'] ?? '');
        $adviserId = (int) ($_POST['adviser_id'] ?? 0);
        $panelist1Id = (int) ($_POST['panelist_1_id'] ?? 0);
        $panelist2Id = (int) ($_POST['panelist_2_id'] ?? 0);
        $email = trim($_POST['email'] ?? '');
        $rawPass = $_POST['password'] ?? '';

        if ($title === '' || !in_array($type, ['Thesis', 'Capstone'], true) || $section === '' ||
            $leaderName === '' || $adviserId <= 0 || $panelist1Id <= 0 || $panelist2Id <= 0 ||
            $email === '' || $rawPass === '') {
            $errorMessage = 'Title, type, section, leader, committee, email, and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Invalid email address.';
        } else {
            $hashedPassword = password_hash($rawPass, PASSWORD_DEFAULT);
            $isCapstone = $type === 'Capstone' ? 1 : 0;
            $stmt = $conn->prepare(
                'INSERT INTO Project (title, isCapstone, section, leader_name, groupmate1, groupmate2,
                    adviser_id, panelist1_id, panelist2_id, email, password)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param(
                    'sissssiiiss',
                    $title,
                    $isCapstone,
                    $section,
                    $leaderName,
                    $groupmate1,
                    $groupmate2,
                    $adviserId,
                    $panelist1Id,
                    $panelist2Id,
                    $email,
                    $hashedPassword
                );
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: students.php?status=project_added');
                    exit;
                }
                $errorMessage = 'Insert failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    } elseif ($action === 'edit_project') {
        $projectId = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $type = $_POST['type'] ?? '';
        $section = trim($_POST['section'] ?? '');
        $gradeValue = trim($_POST['grade'] ?? '');
        $leaderName = trim($_POST['leader_name'] ?? '');
        $groupmate1 = trim($_POST['groupmate_1'] ?? '');
        $groupmate2 = trim($_POST['groupmate_2'] ?? '');
        $adviserId = (int) ($_POST['adviser_id'] ?? 0);
        $panelist1Id = (int) ($_POST['panelist_1_id'] ?? 0);
        $panelist2Id = (int) ($_POST['panelist_2_id'] ?? 0);
        $email = trim($_POST['email'] ?? '');
        $rawPass = $_POST['password'] ?? '';
        $grade = $gradeValue === '' ? null : $gradeValue;

        if ($projectId <= 0 || $title === '' || !in_array($type, ['Thesis', 'Capstone'], true) ||
            $section === '' || $leaderName === '' || $adviserId <= 0 || $panelist1Id <= 0 ||
            $panelist2Id <= 0 || $email === '') {
            $errorMessage = 'A valid project ID and all required project details are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Invalid email address.';
        } elseif ($rawPass !== '') {
            $hashedPassword = password_hash($rawPass, PASSWORD_DEFAULT);
            $isCapstone = $type === 'Capstone' ? 1 : 0;
            $stmt = $conn->prepare(
                'UPDATE Project SET title = ?, isCapstone = ?, section = ?, leader_name = ?, groupmate1 = ?,
                    groupmate2 = ?, adviser_id = ?, panelist1_id = ?, panelist2_id = ?, grade = ?, email = ?, password = ?
                 WHERE project_id = ?'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param(
                    'sissssiiisssi',
                    $title, $isCapstone, $section, $leaderName, $groupmate1, $groupmate2,
                    $adviserId, $panelist1Id, $panelist2Id, $grade, $email, $hashedPassword, $projectId
                );
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: students.php?status=project_updated');
                    exit;
                }
                $errorMessage = 'Update failed: ' . $stmt->error;
                $stmt->close();
            }
        } else {
            $isCapstone = $type === 'Capstone' ? 1 : 0;
            $stmt = $conn->prepare(
                'UPDATE Project SET title = ?, isCapstone = ?, section = ?, leader_name = ?, groupmate1 = ?,
                    groupmate2 = ?, adviser_id = ?, panelist1_id = ?, panelist2_id = ?, grade = ?, email = ?
                 WHERE project_id = ?'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param(
                    'sissssiiissi',
                    $title, $isCapstone, $section, $leaderName, $groupmate1, $groupmate2,
                    $adviserId, $panelist1Id, $panelist2Id, $grade, $email, $projectId
                );
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: students.php?status=project_updated');
                    exit;
                }
                $errorMessage = 'Update failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    } elseif ($action === 'delete_project') {
        $projectId = (int) ($_POST['id'] ?? 0);
        if ($projectId <= 0) {
            $errorMessage = 'A valid project ID is required.';
        } else {
            $stmt = $conn->prepare('DELETE FROM Project WHERE project_id = ?');
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('i', $projectId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: students.php?status=project_deleted');
                    exit;
                }
                $errorMessage = 'Delete failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    }
}

$projects = [];
$projectResult = $conn->query(
    'SELECT p.*, a.first_name AS adviser_first_name, a.last_name AS adviser_last_name,
            p1.first_name AS panelist1_first_name, p1.last_name AS panelist1_last_name,
            p2.first_name AS panelist2_first_name, p2.last_name AS panelist2_last_name
     FROM Project p
     LEFT JOIN Adviser a ON a.adviser_id = p.adviser_id
     LEFT JOIN Panelist p1 ON p1.panelist_id = p.panelist1_id
     LEFT JOIN Panelist p2 ON p2.panelist_id = p.panelist2_id
     ORDER BY p.project_id ASC'
);
if ($projectResult) {
    $projects = $projectResult->fetch_all(MYSQLI_ASSOC);
    $projectResult->free();
} else {
    $errorMessage = $errorMessage ?: 'Could not load projects: ' . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>THEACUP | Students Control</title>
</head>

<body class="bg-success-subtle">
    <!-- Add Project Modal -->
    <div class="modal fade" id="addModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="addProjectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="addProjectModalLabel">Add New Project</h5>
                        <p class="text-muted small mb-0">Fill in the project, group members, committee, and account details below.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="addProjectForm" action="students.php" method="POST">
                        <input type="hidden" name="action" value="add_project">

                        <!-- Section 1: Project Details -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Project Information</p>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="projectTitle" name="title" placeholder="Project Title" required>
                                    <label for="projectTitle" class="text-muted">Project Title</label>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="projectType" name="type" required>
                                        <option value="" selected disabled>Select Type</option>
                                        <option value="Thesis">Thesis</option>
                                        <option value="Capstone">Capstone</option>
                                    </select>
                                    <label for="projectType" class="text-muted">Project Type</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="projectSection" name="section" placeholder="Section" required>
                                    <label for="projectSection" class="text-muted">Section</label>
                                </div>
                            </div>

                        </div>

                        <!-- Section 2: Group Members -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Group Members</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="leaderName" name="leader_name" placeholder="Leader Name" required>
                                    <label for="leaderName" class="text-muted">Leader Name</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="groupmate1" name="groupmate_1" placeholder="Groupmate 1">
                                    <label for="groupmate1" class="text-muted">Groupmate 1</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="groupmate2" name="groupmate_2" placeholder="Groupmate 2">
                                    <label for="groupmate2" class="text-muted">Groupmate 2</label>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Adviser & Panelists -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Committee</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="adviserName" name="adviser_id" required>
                                        <option value="" selected disabled>Select Adviser</option>
                                        <?php foreach ($advisers as $adviser): ?>
                                            <option value="<?= (int) $adviser['adviser_id'] ?>">
                                                <?= htmlspecialchars($adviser['first_name'] . ' ' . $adviser['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="adviserName" class="text-muted">Adviser Name</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="panelist1" name="panelist_1_id" required>
                                        <option value="" selected disabled>Select Panelist 1</option>
                                        <?php foreach ($panelists as $panelist): ?>
                                            <option value="<?= (int) $panelist['panelist_id'] ?>">
                                                <?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="panelist1" class="text-muted">Panelist 1</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="panelist2" name="panelist_2_id" required>
                                        <option value="" selected disabled>Select Panelist 2</option>
                                        <?php foreach ($panelists as $panelist): ?>
                                            <option value="<?= (int) $panelist['panelist_id'] ?>">
                                                <?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="panelist2" class="text-muted">Panelist 2</label>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Account Credentials -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Group Account Credentials</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="email" class="form-control rounded-3" id="projectEmail" name="email" placeholder="name@example.com" required>
                                    <label for="projectEmail" class="text-muted">Email Address</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="password" class="form-control rounded-3" id="projectPassword" name="password" placeholder="Password" required>
                                    <label for="projectPassword" class="text-muted">Password</label>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="addProjectForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save Project</button>
                </div>

            </div>
        </div>
    </div>

    <!-- Edit Project Modal -->
    <div class="modal fade" id="editModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editProjectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="editProjectModalLabel">Edit Project</h5>
                        <p class="text-muted small mb-0">Update the project, group members, committee, and account details below.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="editProjectForm" action="students.php" method="POST">
                        <!-- Hidden ID field for database updates -->
                        <input type="hidden" name="action" value="edit_project">
                        <input type="hidden" id="editProjectId" name="id">

                        <!-- Section 1: Project Details -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Project Information</p>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editProjectTitle" name="title" placeholder="Project Title" required>
                                    <label for="editProjectTitle" class="text-muted">Project Title</label>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="editProjectType" name="type" required>
                                        <option value="" selected disabled>Select Type</option>
                                        <option value="Thesis">Thesis</option>
                                        <option value="Capstone">Capstone</option>
                                    </select>
                                    <label for="editProjectType" class="text-muted">Project Type</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editProjectSection" name="section" placeholder="Section" required>
                                    <label for="editProjectSection" class="text-muted">Section</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editProjectGrade" name="grade" placeholder="Grade" maxlength="10">
                                    <label for="editProjectGrade" class="text-muted">Grade</label>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Group Members -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Group Members</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editLeaderName" name="leader_name" placeholder="Leader Name" required>
                                    <label for="editLeaderName" class="text-muted">Leader Name</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editGroupmate1" name="groupmate_1" placeholder="Groupmate 1">
                                    <label for="editGroupmate1" class="text-muted">Groupmate 1</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editGroupmate2" name="groupmate_2" placeholder="Groupmate 2">
                                    <label for="editGroupmate2" class="text-muted">Groupmate 2</label>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Adviser & Panelists -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Committee</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="editAdviserName" name="adviser_id" required>
                                        <option value="" selected disabled>Select Adviser</option>
                                        <?php foreach ($advisers as $adviser): ?>
                                            <option value="<?= (int) $adviser['adviser_id'] ?>">
                                                <?= htmlspecialchars($adviser['first_name'] . ' ' . $adviser['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="editAdviserName" class="text-muted">Adviser Name</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="editPanelist1" name="panelist_1_id" required>
                                        <option value="" selected disabled>Select Panelist 1</option>
                                        <?php foreach ($panelists as $panelist): ?>
                                            <option value="<?= (int) $panelist['panelist_id'] ?>">
                                                <?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="editPanelist1" class="text-muted">Panelist 1</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select rounded-3" id="editPanelist2" name="panelist_2_id" required>
                                        <option value="" selected disabled>Select Panelist 2</option>
                                        <?php foreach ($panelists as $panelist): ?>
                                            <option value="<?= (int) $panelist['panelist_id'] ?>">
                                                <?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="editPanelist2" class="text-muted">Panelist 2</label>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Account Credentials -->
                        <p class="text-uppercase text-muted fw-bold small mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">Group Account Credentials</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="email" class="form-control rounded-3" id="editProjectEmail" name="email" placeholder="name@example.com" required>
                                    <label for="editProjectEmail" class="text-muted">Email Address</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="password" class="form-control rounded-3" id="editProjectPassword" name="password" placeholder="Password">
                                    <label for="editProjectPassword" class="text-muted">New Password (leave blank to keep)</label>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="editProjectForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save Changes</button>
                </div>

            </div>
        </div>
    </div>

    <!-- Delete Student Confirmation Modal -->
    <div class="modal fade" id="deleteModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="deleteModalLabel">Delete Student?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="deleteStudentForm" action="students.php" method="POST">
                        <!-- Hidden ID field for database deletion -->
                        <input type="hidden" name="action" value="delete_project">
                        <input type="hidden" id="deleteStudentId" name="id">

                        <p class="text-muted small mb-0">
                            Are you sure you want to remove <strong class="text-dark" id="deleteStudentName">this student</strong>? This action cannot be undone.
                        </p>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 pt-2 d-flex flex-nowrap gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold w-100 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="deleteStudentForm" class="btn btn-danger fw-semibold w-100 rounded-3 shadow-sm">Delete</button>
                </div>

            </div>
        </div>
    </div>


    <?php if ($statusMessage !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show mx-3 mt-3" role="alert">
            <?= htmlspecialchars($statusMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show mx-3 mt-3" role="alert">
            <?= htmlspecialchars($errorMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php include 'nav.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Students Control</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Add Students</button>
        </div>
        <div class="border rounded-3 overflow-auto">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light text-nowrap small text-uppercase text-muted">
                        <tr class="table table-dark">
                            <th scope="col">#</th>
                            <th scope="col">Title</th>
                            <th scope="col">Section</th>
                            <th scope="col">Members</th>
                            <th scope="col">Committee</th>
                            <th scope="col">Grade</th>
                            <th scope="col">Email</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($projects)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No projects found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($projects as $index => $project): ?>
                                <tr>
                                    <th scope="row" class="text-nowrap fw-semibold"><?= $index + 1 ?></th>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($project['title']) ?></div>
                                        <span class="badge <?= $project['isCapstone'] ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1 mt-1">
                                            <?= $project['isCapstone'] ? 'Capstone' : 'Thesis' ?>
                                        </span>
                                    </td>
                                    <td class="text-nowrap"><?= htmlspecialchars($project['section'] ?? '') ?></td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold text-dark">
                                            <?= htmlspecialchars($project['leader_name'] ?? '') ?>
                                            <span class="badge bg-secondary-subtle text-secondary ms-1">Leader</span>
                                        </div>
                                        <?php if (!empty($project['groupmate1'])): ?>
                                            <div class="text-muted"><?= htmlspecialchars($project['groupmate1']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($project['groupmate2'])): ?>
                                            <div class="text-muted"><?= htmlspecialchars($project['groupmate2']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold text-dark">
                                            <?= htmlspecialchars(trim(($project['adviser_first_name'] ?? '') . ' ' . ($project['adviser_last_name'] ?? ''))) ?>
                                            <span class="badge bg-info-subtle text-info-emphasis ms-1">Adviser</span>
                                        </div>
                                        <div class="text-muted">
                                            <?= htmlspecialchars(trim(($project['panelist1_first_name'] ?? '') . ' ' . ($project['panelist1_last_name'] ?? ''))) ?>
                                            <span class="text-secondary">(Panelist 1)</span>
                                        </div>
                                        <div class="text-muted">
                                            <?= htmlspecialchars(trim(($project['panelist2_first_name'] ?? '') . ' ' . ($project['panelist2_last_name'] ?? ''))) ?>
                                            <span class="text-secondary">(Panelist 2)</span>
                                        </div>
                                    </td>
                                    <td class="text-nowrap fw-semibold"><?= $project['grade'] !== null ? htmlspecialchars($project['grade']) : '-' ?></td>
                                    <td class="text-nowrap"><?= htmlspecialchars($project['email'] ?? '') ?></td>
                                    <td class="text-nowrap text-end">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-3 px-2 fw-semibold me-1 edit-project"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editModal"
                                            data-id="<?= (int) $project['project_id'] ?>"
                                            data-title="<?= htmlspecialchars($project['title'], ENT_QUOTES) ?>"
                                            data-type="<?= $project['isCapstone'] ? 'Capstone' : 'Thesis' ?>"
                                            data-section="<?= htmlspecialchars($project['section'] ?? '', ENT_QUOTES) ?>"
                                            data-grade="<?= htmlspecialchars($project['grade'] ?? '', ENT_QUOTES) ?>"
                                            data-leader="<?= htmlspecialchars($project['leader_name'] ?? '', ENT_QUOTES) ?>"
                                            data-groupmate1="<?= htmlspecialchars($project['groupmate1'] ?? '', ENT_QUOTES) ?>"
                                            data-groupmate2="<?= htmlspecialchars($project['groupmate2'] ?? '', ENT_QUOTES) ?>"
                                            data-adviser="<?= (int) $project['adviser_id'] ?>"
                                            data-panelist1="<?= (int) $project['panelist1_id'] ?>"
                                            data-panelist2="<?= (int) $project['panelist2_id'] ?>"
                                            data-email="<?= htmlspecialchars($project['email'] ?? '', ENT_QUOTES) ?>">Edit</button>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-3 px-2 fw-semibold delete-project"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal"
                                            data-id="<?= (int) $project['project_id'] ?>"
                                            data-name="<?= htmlspecialchars($project['title'], ENT_QUOTES) ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
<script>
    document.querySelectorAll('.edit-project').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('editProjectId').value = button.dataset.id;
            document.getElementById('editProjectTitle').value = button.dataset.title;
            document.getElementById('editProjectType').value = button.dataset.type;
            document.getElementById('editProjectSection').value = button.dataset.section;
            document.getElementById('editProjectGrade').value = button.dataset.grade;
            document.getElementById('editLeaderName').value = button.dataset.leader;
            document.getElementById('editGroupmate1').value = button.dataset.groupmate1;
            document.getElementById('editGroupmate2').value = button.dataset.groupmate2;
            document.getElementById('editAdviserName').value = button.dataset.adviser;
            document.getElementById('editPanelist1').value = button.dataset.panelist1;
            document.getElementById('editPanelist2').value = button.dataset.panelist2;
            document.getElementById('editProjectEmail').value = button.dataset.email;
            document.getElementById('editProjectPassword').value = '';
        });
    });

    document.querySelectorAll('.delete-project').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('deleteStudentId').value = button.dataset.id;
            document.getElementById('deleteStudentName').textContent = button.dataset.name;
        });
    });
</script>

</html>