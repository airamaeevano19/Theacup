<?php
session_start();
require_once '../database.php';

$loginError = '';
$email = '';

if (isset($_SESSION['project_id'])) {
    header('Location: students.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $loginError = 'Enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginError = 'Enter a valid email address.';
    } else {
        $stmt = $conn->prepare(
            'SELECT project_id, title, leader_name, password FROM Project WHERE email = ? LIMIT 1'
        );

        if (!$stmt) {
            $loginError = 'Unable to process the login right now: ' . $conn->error;
        } else {
            $stmt->bind_param('s', $email);
            if (!$stmt->execute()) {
                $loginError = 'Unable to process the login right now: ' . $stmt->error;
                $stmt->close();
            } else {
                $stmt->bind_result($projectId, $projectTitle, $leaderName, $passwordHash);
                if ($stmt->fetch() && password_verify($password, $passwordHash)) {
                    $stmt->close();
                    session_regenerate_id(true);
                    $_SESSION['project_id'] = $projectId;
                    $_SESSION['student_email'] = $email;
                    $_SESSION['student_project_title'] = $projectTitle;
                    $_SESSION['student_leader_name'] = $leaderName;
                    header('Location: students.php');
                    exit;
                }
                $stmt->close();
                $loginError = 'Invalid email or password.';
            }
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
    <title>THEACUP | Student Login</title>
</head>

<body class="bg-success-subtle vh-100 d-flex align-items-center justify-content-center">

    <div class="container py-5">
        <div class="row justify-content-center align-items-center min-vh-75">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5">

                <!-- Main Card -->
                <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                    <div class="card-body p-0">

                        <!-- Header -->
                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle overflow-hidden" style="width: 56px; height: 56px;">
                                <i class="fa-solid fa-circle-user" style="font-size: 64px; line-height: 1;"></i>
                            </div>
                            <h3 class="fw-bold text-body-emphasis mb-1">Student Login</h3>
                            <p class="text-body-secondary small mb-0">Enter your account details to access the student dashboard</p>
                        </div>

                        <!-- Login Form -->
                        <form method="POST" class="needs-validation" novalidate>
                            <?php if ($loginError !== ''): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= htmlspecialchars($loginError) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Email -->
                            <div class="form-floating mb-3">
                                <input type="email" class="form-control rounded-3" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES) ?>" placeholder="Email" autocomplete="username" required>
                                <label for="email" class="text-body-secondary">Email</label>
                                <div class="invalid-feedback">Please enter your email.</div>
                            </div>

                            <!-- Password + Toggle -->
                            <div class="mb-4">
                                <div class="input-group">
                                    <div class="form-floating flex-grow-1">
                                        <input type="password" class="form-control rounded-start-3" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
                                        <label for="password" class="text-body-secondary">Password</label>
                                    </div>
                                    <button class="btn btn-outline-secondary rounded-end-3 px-3" type="button" id="togglePassword" aria-label="Show or hide password">
                                        <i class="fa-solid fa-eye" id="togglePasswordIcon"></i>
                                    </button>
                                    <div class="invalid-feedback">Please enter your password.</div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" name="login" class="btn btn-success fw-semibold w-100 py-2.5 rounded-3 shadow-sm">
                                Log In
                            </button>
                        </form>
                            <a class="btn btn-secondary fw-semibold w-100 py-2.5 rounded-3 shadow-sm mt-3" href="/index.php">
                                Back to Selection
                            </a>

                    </div>
                </div>

            </div>
        </div>
    </div>

</body>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>


<script>
    (() => {
        'use strict';

        // Bootstrap 5.3 form validation
        const forms = document.querySelectorAll('.needs-validation');
        Array.from(forms).forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });

        // Show / hide password toggle
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passwordInput && toggleIcon) {
            toggleBtn.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                toggleIcon.classList.toggle('fa-eye', !isPassword);
                toggleIcon.classList.toggle('fa-eye-slash', isPassword);
            });
        }
    })();
</script>

</html>