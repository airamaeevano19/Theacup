<?php
require_once '../database.php';
$errorMessage = '';
$statusMessage = '';

if (isset($_GET['status'])) {
    $statusMessages = [
        'adviser_added' => 'Adviser added successfully.',
        'adviser_updated' => 'Adviser updated successfully.',
        'adviser_deleted' => 'Adviser deleted successfully.',
    ];
    $statusMessage = $statusMessages[$_GET['status']] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_adviser') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $rawPass   = $_POST['password'] ?? '';

    if ($firstName === '' || $lastName === '' || $email === '' || $rawPass === '') {
        $errorMessage = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Invalid email address.';
    } else {
        $hashedPassword = password_hash($rawPass, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            'INSERT INTO Adviser (email, first_name, last_name, password) VALUES (?, ?, ?, ?)'
        );

        if (!$stmt) {
            $errorMessage = 'Prepare failed: ' . $conn->error;
        } else {
            $stmt->bind_param('ssss', $email, $firstName, $lastName, $hashedPassword);

            if ($stmt->execute()) {
                $stmt->close();
                header('Location: advisers.php?status=adviser_added');
                exit;
            } else {
                $errorMessage = 'Insert failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    }
    } elseif ($action === 'edit_adviser') {
        $adviserId = (int) ($_POST['id'] ?? 0);
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rawPass = $_POST['password'] ?? '';

        if ($adviserId <= 0 || $firstName === '' || $lastName === '' || $email === '') {
            $errorMessage = 'A valid adviser ID and all account details are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Invalid email address.';
        } elseif ($rawPass !== '') {
            $hashedPassword = password_hash($rawPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'UPDATE Adviser SET email = ?, first_name = ?, last_name = ?, password = ? WHERE adviser_id = ?'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('ssssi', $email, $firstName, $lastName, $hashedPassword, $adviserId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: advisers.php?status=adviser_updated');
                    exit;
                }
                $errorMessage = 'Update failed: ' . $stmt->error;
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare(
                'UPDATE Adviser SET email = ?, first_name = ?, last_name = ? WHERE adviser_id = ?'
            );
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('sssi', $email, $firstName, $lastName, $adviserId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: advisers.php?status=adviser_updated');
                    exit;
                }
                $errorMessage = 'Update failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    } elseif ($action === 'delete_adviser') {
        $adviserId = (int) ($_POST['id'] ?? 0);
        if ($adviserId <= 0) {
            $errorMessage = 'A valid adviser ID is required.';
        } else {
            $stmt = $conn->prepare('DELETE FROM Adviser WHERE adviser_id = ?');
            if (!$stmt) {
                $errorMessage = 'Prepare failed: ' . $conn->error;
            } else {
                $stmt->bind_param('i', $adviserId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: advisers.php?status=adviser_deleted');
                    exit;
                }
                $errorMessage = 'Delete failed: ' . $stmt->error;
                $stmt->close();
            }
        }
    }
}

$advisers = [];
$result = $conn->query('SELECT adviser_id, first_name, last_name, email FROM Adviser ORDER BY adviser_id ASC');
if ($result) {
    $advisers = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $errorMessage = $errorMessage ?: 'Could not load advisers: ' . $conn->error;
}

// Columns from Adviser table excluding auto-increment primary key (adviser_id)
$adviserFields = [
    [
        'name' => 'first_name',
        'id' => 'firstName',
        'label' => 'First Name',
        'type' => 'text',
        'placeholder' => 'First Name',
        'maxlength' => 100,
        'required' => true,
    ],
    [
        'name' => 'last_name',
        'id' => 'lastName',
        'label' => 'Last Name',
        'type' => 'text',
        'placeholder' => 'Last Name',
        'maxlength' => 100,
        'required' => true,
    ],
    [
        'name' => 'email',
        'id' => 'emailAddress',
        'label' => 'Email Address',
        'type' => 'email',
        'placeholder' => 'name@example.com',
        'maxlength' => 255,
        'required' => true,
    ],
    [
        'name' => 'password',
        'id' => 'password',
        'label' => 'Password',
        'type' => 'password',
        'placeholder' => 'Password',
        'maxlength' => 255,
        'required' => true,
    ],
];

$nameFields = array_slice($adviserFields, 0, 2);
$otherFields = array_slice($adviserFields, 2);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>THEACUP | Advisers Control</title>
</head>

<body class="bg-success-subtle">

    <!-- Add Adviser Modal -->
    <div class="modal fade" id="addModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="addModalLabel">Add New Adviser</h5>
                        <p class="text-muted small mb-0">Fill in the details below to create an adviser account.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="addAdviserForm" action="advisers.php" method="POST">
                        <input type="hidden" name="action" value="add_adviser">

                        <!-- Two-column row for First & Last Name -->
                        <div class="row g-3 mb-3">
                            <?php foreach ($nameFields as $field): ?>
                                <?php $prevVal = ($field['name'] !== 'password') ? ($_POST[$field['name']] ?? '') : ''; ?>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input
                                            type="<?= htmlspecialchars($field['type']) ?>"
                                            name="<?= htmlspecialchars($field['name']) ?>"
                                            value="<?= htmlspecialchars($prevVal) ?>"
                                            class="form-control rounded-3"
                                            id="<?= htmlspecialchars($field['id']) ?>"
                                            placeholder="<?= htmlspecialchars($field['placeholder']) ?>"
                                            maxlength="<?= (int) $field['maxlength'] ?>"
                                            <?= $field['required'] ? 'required' : '' ?>>
                                        <label for="<?= htmlspecialchars($field['id']) ?>" class="text-muted">
                                            <?= htmlspecialchars($field['label']) ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Remaining Adviser columns (email, password) -->
                        <?php foreach ($otherFields as $index => $field): ?>
                            <?php
                            $isLast = ($index === count($otherFields) - 1);
                            $prevVal = ($field['name'] !== 'password') ? ($_POST[$field['name']] ?? '') : '';
                            ?>
                            <div class="form-floating <?= $isLast ? '' : 'mb-3' ?>">
                                <input
                                    type="<?= htmlspecialchars($field['type']) ?>"
                                    name="<?= htmlspecialchars($field['name']) ?>"
                                    value="<?= htmlspecialchars($prevVal) ?>"
                                    class="form-control rounded-3"
                                    id="<?= htmlspecialchars($field['id']) ?>"
                                    placeholder="<?= htmlspecialchars($field['placeholder']) ?>"
                                    maxlength="<?= (int) $field['maxlength'] ?>"
                                    <?= $field['required'] ? 'required' : '' ?>>
                                <label for="<?= htmlspecialchars($field['id']) ?>" class="text-muted">
                                    <?= htmlspecialchars($field['label']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="addAdviserForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save</button>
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
                        <h5 class="modal-title fw-bold text-dark" id="editModalLabel">Edit Adviser</h5>
                        <p class="text-muted small mb-0">Update the adviser's account details below.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="editAdviserForm" action="advisers.php" method="POST">
                        <!-- Hidden ID field for database updates -->
                        <input type="hidden" name="action" value="edit_adviser">
                        <input type="hidden" id="editAdviserId" name="id">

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
                    <button type="submit" form="editAdviserForm" class="btn btn-primary fw-semibold px-4 rounded-3 shadow-sm">Save Changes</button>
                </div>

            </div>
        </div>
    </div>


    <!-- Delete Adviser Confirmation Modal -->
    <div class="modal fade" id="deleteModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4">

                <!-- Modal Header -->
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="deleteModalLabel">Delete Adviser?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body px-4 py-3">
                    <form id="deleteAdviserForm" action="advisers.php" method="POST">
                        <!-- Hidden ID field for database deletion -->
                        <input type="hidden" name="action" value="delete_adviser">
                        <input type="hidden" id="deleteAdviserId" name="id">

                        <p class="text-muted small mb-0">
                            Are you sure you want to remove <strong class="text-dark" id="deleteAdviserName">this adviser</strong>? This action cannot be undone.
                        </p>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer border-top-0 pb-4 px-4 pt-2 d-flex flex-nowrap gap-2">
                    <button type="button" class="btn btn-light text-secondary fw-semibold w-100 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="deleteAdviserForm" class="btn btn-danger fw-semibold w-100 rounded-3 shadow-sm">Delete</button>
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
            <h3>Advisers Control</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Add Adviser</button>
        </div>
        <div class="border rounded-3 overflow-auto">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr class="table-dark">
                        <th scope="col">#</th>
                        <th scope="col">First Name</th>
                        <th scope="col">Last Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($advisers)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No advisers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($advisers as $index => $adviser): ?>
                            <tr>
                                <th scope="row"><?= $index + 1 ?></th>
                                <td><?= htmlspecialchars($adviser['first_name']) ?></td>
                                <td><?= htmlspecialchars($adviser['last_name']) ?></td>
                                <td><?= htmlspecialchars($adviser['email']) ?></td>
                                <td>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary me-2 edit-adviser"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal"
                                        data-id="<?= (int) $adviser['adviser_id'] ?>"
                                        data-first-name="<?= htmlspecialchars($adviser['first_name'], ENT_QUOTES) ?>"
                                        data-last-name="<?= htmlspecialchars($adviser['last_name'], ENT_QUOTES) ?>"
                                        data-email="<?= htmlspecialchars($adviser['email'], ENT_QUOTES) ?>">Edit</button>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger delete-adviser"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-id="<?= (int) $adviser['adviser_id'] ?>"
                                        data-name="<?= htmlspecialchars($adviser['first_name'] . ' ' . $adviser['last_name'], ENT_QUOTES) ?>">Delete</button>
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
    document.querySelectorAll('.edit-adviser').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('editAdviserId').value = button.dataset.id;
            document.getElementById('editFirstName').value = button.dataset.firstName;
            document.getElementById('editLastName').value = button.dataset.lastName;
            document.getElementById('editEmailAddress').value = button.dataset.email;
            document.getElementById('editPassword').value = '';
        });
    });

    document.querySelectorAll('.delete-adviser').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('deleteAdviserId').value = button.dataset.id;
            document.getElementById('deleteAdviserName').textContent = button.dataset.name;
        });
    });
</script>

</html>