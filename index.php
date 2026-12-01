<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THEACUP | Select Role</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="bg-success-subtle min-vh-100 d-flex flex-column justify-content-center py-4 py-md-5">

  <div class="container" style="max-width: 960px;">

    <!-- Header -->
    <div class="text-center mb-4 mb-md-5">
      <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3 shadow-2xs" style="width: 64px; height: 64px;">
      </div>
      <h1 class="fw-bold text-success display-6 mb-1">THEACUP</h1>
      <p class="text-muted mb-3">Thesis and Capstone Unified Platform</p>
      <span class="badge bg-white text-dark border rounded-pill px-3 py-2 shadow-2xs fw-semibold">
        <i class="fa-solid fa-user-check text-primary me-1"></i> Select your role to login
      </span>
    </div>

    <!-- 3-Role Selection Grid: Student, Adviser, Panelist -->
    <div class="row g-3 g-md-4 align-items-stretch justify-content-center">

      <!-- Student Card -->
      <div class="col-12 col-md-4 d-flex">
        <div class="card border-0 shadow-lg rounded-4 w-100 h-100">
          <div class="card-body p-4 d-flex flex-column justify-content-between text-center">
            <div>
              <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 56px; height: 56px;">
                <i class="fa-solid fa-user-graduate fs-4"></i>
              </div>
              <h2 class="h5 fw-bold text-dark mb-2">Student</h2>
              <p class="text-muted small mb-4">
                Track milestone checklists, upload PDF revisions, view grades, and message your adviser or panelists.
              </p>
            </div>
            <a href="/Students/" class="btn btn-success w-100 py-2.5 rounded-3 fw-semibold shadow-sm">
              Login as Student
            </a>
          </div>
        </div>
      </div>

      <!-- Adviser Card -->
      <div class="col-12 col-md-4 d-flex">
        <div class="card border-0 shadow-lg rounded-4 w-100 h-100">
          <div class="card-body p-4 d-flex flex-column justify-content-between text-center">
            <div>
              <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 56px; height: 56px;">
                <i class="fa-solid fa-chalkboard-user fs-4"></i>
              </div>
              <h2 class="h5 fw-bold text-dark mb-2">Adviser</h2>
              <p class="text-muted small mb-4">
                Monitor advisee groups, update chapter checklists, post announcements, and review submissions.
              </p>
            </div>
            <a href="/Adviser/" class="btn btn-success w-100 py-2.5 rounded-3 fw-semibold shadow-sm">
              Login as Adviser
            </a>
          </div>
        </div>
      </div>

      <!-- Panelist Card -->
      <div class="col-12 col-md-4 d-flex">
        <div class="card border-0 shadow-lg rounded-4 w-100 h-100">
          <div class="card-body p-4 d-flex flex-column justify-content-between text-center">
            <div>
              <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 56px; height: 56px;">
                <i class="fa-solid fa-clipboard-check fs-4"></i>
              </div>
              <h2 class="h5 fw-bold text-dark mb-2">Panelist</h2>
              <p class="text-muted small mb-4">
                Inspect defense manuscripts, assign project grades, leave evaluation notes, and read announcements.
              </p>
            </div>
            <a href="/Panelist/" class="btn btn-success w-100 py-2.5 rounded-3 fw-semibold shadow-sm">
              Login as Panelist
            </a>
          </div>
        </div>
      </div>

    </div>

    <!-- Footer Note -->
    <div class="text-center mt-4 mt-md-5">
      <small class="text-muted">THEACUP &bull; 2026</small>
    </div>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>
</body>

</html>