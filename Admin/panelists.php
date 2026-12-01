<?php
require_once '../database.php';
$errorMessage = '';
$statusMessage = '';

if (isset($_GET['status'])) {
    $statusMessages = [
        'panelist_added' => 'Panelist added successfully.',
        'panelist_updated' => 'Panelist updated successfully.',
        'panelist_deleted' => 'Panelist deleted successfully.',
    ];
    $statusMessage = $statusMessages[$_GET['status']] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_panelist') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rawPass = $_POST['password'] ?? '';

        if ($firstName === '' || $lastName === '' || $email === '' || $rawPass === '') {
            $errorMessage = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Invalid email address.';
        } else {
            $hashedPassword = password_hash($rawPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'INSERT INTO Panelist (email, first_name, last_name, password) VALUES (?, ?, ?, ?)'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('ssss', $email, $firstName, $lastName, $hashedPassword);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: panelists.php?status=panelist_added');
                    exit;
                }
                $errorMessage = 'Insert failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    } elseif ($action === 'edit_panelist') {
        $panelistId = (int) ($_POST['id'] ?? 0);
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rawPass = $_POST['password'] ?? '';

        if ($panelistId <= 0 || $firstName === '' || $lastName === '' || $email === '') {
            $errorMessage = 'A valid panelist ID and all account details are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Invalid email address.';
        } elseif ($rawPass !== '') {
            $hashedPassword = password_hash($rawPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'UPDATE Panelist SET email = ?, first_name = ?, last_name = ?, password = ? WHERE panelist_id = ?'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('ssssi', $email, $firstName, $lastName, $hashedPassword, $panelistId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: panelists.php?status=panelist_updated');
                    exit;
                }
                $errorMessage = 'Update failed: ' . $stmt->error;
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare(
                'UPDATE Panelist SET email = ?, first_name = ?, last_name = ? WHERE panelist_id = ?'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('sssi', $email, $firstName, $lastName, $panelistId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: panelists.php?status=panelist_updated');
                    exit;
                }
                $errorMessage = 'Update failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    } elseif ($action === 'delete_panelist') {
        $panelistId = (int) ($_POST['id'] ?? 0);
        if ($panelistId <= 0) {
            $errorMessage = 'A valid panelist ID is required.';
        } else {
            $stmt = $conn->prepare('DELETE FROM Panelist WHERE panelist_id = ?');
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('i', $panelistId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: panelists.php?status=panelist_deleted');
                    exit;
                }
                $errorMessage = 'Delete failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    }
}

$panelists = [];
$result = $conn->query('SELECT panelist_id, first_name, last_name, email FROM Panelist ORDER BY panelist_id ASC');
if ($result) {
    $panelists = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $errorMessage = $errorMessage ?: 'Could not load panelists: ' . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>THEACUP | Panelists Control</title>
</head>

<body class="bg-success-subtle">
    <!-- Add Adviser Modal -->
    <div class="modal fade" id="addModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="addModalLabel">Add New Panelists</h5>
                        <p class="text-muted small mb-0">Fill in the details below to create an panelist account.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="addPanelistForm" action="panelists.php" method="POST">
                        <input type="hidden" name="action" value="add_panelist">
                        <!-- Two-column row for First & Last Name -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="firstName" name="first_name" placeholder="First Name" required>
                                    <label for="firstName" class="text-muted">First Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="lastName" name="last_name" placeholder="Last Name" required>
                                    <label for="lastName" class="text-muted">Last Name</label>
                                </div>
                            </div>
                        </div>

                        <!-- Email Field -->
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control rounded-3" id="emailAddress" name="email" placeholder="name@example.com" required>
                            <label for="emailAddress" class="text-muted">Email Address</label>
                        </div>

                        <!-- Password Field -->
                        <div class="form-floating">
                            <input type="password" class="form-control rounded-3" id="password" name="password" placeholder="Password" required>
                            <label for="password" class="text-muted">Password</label>
                        </div>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="addPanelistForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save</button>
                </div>

            </div>
        </div>
    </div>

    <!-- Edit Adviser Modal -->
    <div class="modal fade" id="editModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="editModalLabel">Edit Panelist</h5>
                        <p class="text-muted small mb-0">Update the panelist's account details below.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="editPanelistForm" action="panelists.php" method="POST">
                        <!-- Hidden ID field for database updates -->
                        <input type="hidden" name="action" value="edit_panelist">
                        <input type="hidden" id="editPanelistId" name="id">

                        <!-- Two-column row for First & Last Name -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editFirstName" name="first_name" placeholder="First Name" required>
                                    <label for="editFirstName" class="text-muted">First Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control rounded-3" id="editLastName" name="last_name" placeholder="Last Name" required>
                                    <label for="editLastName" class="text-muted">Last Name</label>
                                </div>
                            </div>
                        </div>

                        <!-- Email Field -->
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control rounded-3" id="editEmailAddress" name="email" placeholder="name@example.com" required>
                            <label for="editEmailAddress" class="text-muted">Email Address</label>
                        </div>

                        <!-- Password Field (Optional during edit) -->
                        <div class="form-floating">
                            <input type="password" class="form-control rounded-3" id="editPassword" name="password" placeholder="Password">
                            <label for="editPassword" class="text-muted">New Password (leave blank to keep current)</label>
                        </div>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="editPanelistForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save Changes</button>
                </div>

            </div>
        </div>
    </div>


    <!-- Delete Panelist Confirmation Modal -->
    <div class="modal fade" id="deleteModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="deleteModalLabel">Delete Panelist?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="deletePanelistForm" action="panelists.php" method="POST">
                        <!-- Hidden ID field for database deletion -->
                        <input type="hidden" name="action" value="delete_panelist">
                        <input type="hidden" id="deletePanelistId" name="id">

                        <p class="text-muted small mb-0">
                            Are you sure you want to remove <strong class="text-dark" id="deletePanelistName">this panelist</strong>? This action cannot be undone.
                        </p>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 pt-2 d-flex flex-nowrap gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold w-100 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="deletePanelistForm" class="btn btn-danger fw-semibold w-100 rounded-3 shadow-sm">Delete</button>
                </div>

            </div>
        </div>
    </div>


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

    <?php include 'nav.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Panelists Control</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Add Panelists</button>
        </div>
        <div class="border rounded-3 overflow-auto">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr class="table table-dark">
                        <th scope="col">#</th>
                        <th scope="col">First Name</th>
                        <th scope="col">Last Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($panelists)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No panelists found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($panelists as $index => $panelist): ?>
                            <tr>
                                <th scope="row"><?= $index + 1 ?></th>
                                <td><?= htmlspecialchars($panelist['first_name']) ?></td>
                                <td><?= htmlspecialchars($panelist['last_name']) ?></td>
                                <td><?= htmlspecialchars($panelist['email']) ?></td>
                                <td>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary me-2 edit-panelist"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal"
                                        data-id="<?= (int) $panelist['panelist_id'] ?>"
                                        data-first-name="<?= htmlspecialchars($panelist['first_name'], ENT_QUOTES) ?>"
                                        data-last-name="<?= htmlspecialchars($panelist['last_name'], ENT_QUOTES) ?>"
                                        data-email="<?= htmlspecialchars($panelist['email'], ENT_QUOTES) ?>">Edit</button>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger delete-panelist"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-id="<?= (int) $panelist['panelist_id'] ?>"
                                        data-name="<?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name'], ENT_QUOTES) ?>">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
<script>
    document.querySelectorAll('.edit-panelist').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('editPanelistId').value = button.dataset.id;
            document.getElementById('editFirstName').value = button.dataset.firstName;
            document.getElementById('editLastName').value = button.dataset.lastName;
            document.getElementById('editEmailAddress').value = button.dataset.email;
            document.getElementById('editPassword').value = '';
        });
    });

    document.querySelectorAll('.delete-panelist').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('deletePanelistId').value = button.dataset.id;
            document.getElementById('deletePanelistName').textContent = button.dataset.name;
        });
    });
</script>

</html>