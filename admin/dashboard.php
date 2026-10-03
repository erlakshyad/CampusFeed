<?php

// Load application configuration.
require_once __DIR__ . '/../config/app.php';

// Load database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions.
require_once __DIR__ . '/../includes/functions.php';

// Load authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in administrators can access this page.
requireRole('admin');

// Get the currently logged-in administrator.
$user = currentUser();

// Get the number of records in some important master tables.
// These counts will later be replaced/expanded with real dashboard statistics.
$academicYearCount = (int)$pdo
    ->query('SELECT COUNT(*) FROM `ACADEMIC_YEARS`')
    ->fetchColumn();

$departmentCount = (int)$pdo
    ->query('SELECT COUNT(*) FROM `DEPARTMENTS`')
    ->fetchColumn();

$courseCount = (int)$pdo
    ->query('SELECT COUNT(*) FROM `COURSES`')
    ->fetchColumn();

$formCount = (int)$pdo
    ->query('SELECT COUNT(*) FROM `FEEDBACK_FORMS`')
    ->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <!-- Makes the dashboard responsive on different screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - <?= e(APP_NAME) ?></title>

    <!-- Bootstrap provides the basic dashboard layout and components. -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- CampusFeed's own stylesheet. -->
    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a
            class="navbar-brand"
            href="<?= e(BASE_URL) ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?> - Admin
        </a>

        <div class="d-flex align-items-center">

            <!-- Show the email of the currently logged-in administrator. -->
            <span class="text-white me-3">
                <?= e($user['email']) ?>
            </span>

            <a
                href="<?= e(BASE_URL) ?>/logout.php"
                class="btn btn-outline-light btn-sm"
            >
                Logout
            </a>

        </div>

    </div>

</nav>

<main class="container py-4">

    <div class="mb-4">

        <h1>Admin Dashboard</h1>

        <p class="text-muted mb-0">
            Manage CampusFeed feedback system data and operations.
        </p>

    </div>

    <!-- Basic master-data statistics. -->
    <div class="row g-3 mb-4">

        <div class="col-12 col-md-6 col-lg-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">
                        Academic Years
                    </h6>

                    <h2>
                        <?= $academicYearCount ?>
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-12 col-md-6 col-lg-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">
                        Departments
                    </h6>

                    <h2>
                        <?= $departmentCount ?>
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-12 col-md-6 col-lg-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">
                        Courses
                    </h6>

                    <h2>
                        <?= $courseCount ?>
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-12 col-md-6 col-lg-3">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">
                        Feedback Forms
                    </h6>

                    <h2>
                        <?= $formCount ?>
                    </h2>

                </div>

            </div>

        </div>

    </div>

    <!-- Administration menu. -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h4 class="mb-3">
                Administration
            </h4>

            <div class="row g-2">

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-primary w-100"
                    >
                        Academic Years
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-primary w-100"
                    >
                        Departments
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-primary w-100"
                    >
                        Sections
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-primary w-100"
                    >
                        Courses
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-primary w-100"
                    >
                        Course Offerings
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-primary w-100"
                    >
                        Facilities
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-success w-100"
                    >
                        Feedback Forms
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-success w-100"
                    >
                        Feedback Cycles
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a
                        href="#"
                        class="btn btn-outline-success w-100"
                    >
                        Submissions
                    </a>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
    <a
        href="<?= e(BASE_URL) ?>/admin/reports.php"
        class="btn btn-outline-info w-100"
    >
        Reports & Analytics
    </a>
</div>

            </div>

        </div>

    </div>

</main>

</body>
</html>
