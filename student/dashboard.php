<?php

// Load application configuration such as APP_NAME and BASE_URL.
require_once __DIR__ . '/../config/app.php';

// Load the database connection.
require_once __DIR__ . '/../config/database.php';

// Load common helper functions such as e().
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only users with the student role can access this page.
requireRole('student');

// Get the currently logged-in user's session data.
$user = currentUser();

/*
 * Get the student's actual profile information.
 *
 * The database relationship is:
 *
 * USERS
 *   ↓
 * STUDENTS
 *   ↓
 * SECTIONS
 *   ↓
 * DEPARTMENTS
 *
 * We use only columns that actually exist in the current database.
 */
$stmt = $pdo->prepare(
    'SELECT
        s.student_id,
        s.enrollment_no,
        s.full_name,
        s.status,
        sec.section_code,
        d.department_code,
        d.department_name
     FROM STUDENTS s
     LEFT JOIN SECTIONS sec
        ON sec.section_id = s.section_id
     LEFT JOIN DEPARTMENTS d
        ON d.department_id = sec.department_id
     WHERE s.user_id = ?
     LIMIT 1'
);

$stmt->execute([$user['user_id']]);

// Get the student's profile.
$student = $stmt->fetch();

// A student login must have a corresponding STUDENTS record.
if (!$student) {
    http_response_code(403);
    die('Student profile not found.');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <!-- Makes the dashboard responsive on mobile and desktop. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Student Dashboard - <?= e(APP_NAME) ?>
    </title>

    <!-- Bootstrap provides the basic responsive layout. -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- CampusFeed's own global styling. -->
    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >

</head>

<body>

<!-- =========================================================
     NAVIGATION BAR
     ========================================================= -->

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a
            class="navbar-brand"
            href="<?= e(BASE_URL) ?>/student/dashboard.php"
        >
            <?= e(APP_NAME) ?> - Student
        </a>

        <div class="d-flex align-items-center">

            <!-- Display the student's name in the navigation bar. -->
            <span class="text-white me-3">
                <?= e($student['full_name']) ?>
            </span>

            <!-- End the current session. -->
            <a
                href="<?= e(BASE_URL) ?>/logout.php"
                class="btn btn-outline-light btn-sm"
            >
                Logout
            </a>

        </div>

    </div>

</nav>


<!-- =========================================================
     MAIN DASHBOARD CONTENT
     ========================================================= -->

<main class="container py-4">

    <div class="mb-4">

        <h1>
            Student Dashboard
        </h1>

        <p class="text-muted">
            Welcome to CampusFeed.
        </p>

    </div>


    <div class="row g-3">

        <!-- =================================================
             STUDENT PROFILE
             ================================================= -->

        <div class="col-12 col-lg-7">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h4 class="mb-4">
                        Student Profile
                    </h4>


                    <!-- Enrollment number -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Enrollment Number</strong>
                        </div>

                        <div class="col-sm-7">
                            <?= e($student['enrollment_no']) ?>
                        </div>

                    </div>


                    <!-- Student name -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Name</strong>
                        </div>

                        <div class="col-sm-7">
                            <?= e($student['full_name']) ?>
                        </div>

                    </div>


                    <!-- Department -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Department</strong>
                        </div>

                        <div class="col-sm-7">

                            <?php if ($student['department_name']): ?>

                                <?= e($student['department_name']) ?>

                                <?php if ($student['department_code']): ?>
                                    (<?= e($student['department_code']) ?>)
                                <?php endif; ?>

                            <?php else: ?>

                                Not available

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- Section -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Section</strong>
                        </div>

                        <div class="col-sm-7">

                            <?php if ($student['section_code']): ?>

                                <?= e($student['section_code']) ?>

                            <?php else: ?>

                                Not available

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- Student account status -->
                    <div class="row">

                        <div class="col-sm-5">
                            <strong>Status</strong>
                        </div>

                        <div class="col-sm-7">
                            <?= e(ucfirst($student['status'])) ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FEEDBACK SECTION
             ================================================= -->

        <div class="col-12 col-lg-5">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h4 class="mb-3">
                        Feedback
                    </h4>

                    <p class="text-muted">
                        Available feedback forms will appear here.
                    </p>

                    <!--
                        This button will be connected to the actual
                        feedback engine after the feedback module is built.
                    -->
                    <a
                        href="#"
                        class="btn btn-primary w-100"
                    >
                        Give Feedback
                    </a>

                </div>

            </div>

        </div>

    </div>

</main>

</body>
</html>
