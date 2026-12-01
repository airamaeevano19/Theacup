<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <title>THEACUP | Admin</title>
</head>
<body class="vh-100 bg-success-subtle">

<div class="position-fixed w-100">

    <?php include 'nav.php'; ?>
</div>
    <div  class="d-flex h-100 align-items-center justify-content-center">
        

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                
                <!-- Main Card -->
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center">
                    <div class="card-body">
                        
                        <!-- Header -->
                        <h1 class="fw-bold text-success mb-1">THEACUP</h1>
                        <h4 class="fw-bold text-success mb-1">Control Panel</h4>
                        <p class="text-muted small mb-4">Select a user group to manage records and permissions</p>

                        <!-- Action Tiles -->
<div class="row g-3">
    <div class="col-12 col-sm-4">
        <a href="/Admin/advisers.php" class="btn btn-outline-success w-100 py-4 rounded-3 d-flex flex-column align-items-center gap-2 shadow-sm">
            <i class="fa-solid fa-chalkboard-user fs-4"></i>
            <span class="fw-semibold">Advisers</span>
        </a>
    </div>

    <div class="col-12 col-sm-4">
        <a href="/Admin/panelists.php" class="btn btn-outline-success w-100 py-4 rounded-3 d-flex flex-column align-items-center gap-2 shadow-sm">
            <i class="fa-solid fa-clipboard-check fs-4"></i>
            <span class="fw-semibold">Panelists</span>
        </a>
    </div>

    <div class="col-12 col-sm-4">
        <a href="/Admin/students.php" class="btn btn-outline-success w-100 py-4 rounded-3 d-flex flex-column align-items-center gap-2 shadow-sm">
            <i class="fa-solid fa-user-graduate fs-4"></i>
            <span class="fw-semibold">Students</span>
        </a>
    </div>
</div>

                    </div>
                </div>

            </div>
        </div>
    </div>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous"></script>

</body>
</html>