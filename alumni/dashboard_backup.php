<?php

// Load application configuration such as APP_NAME and BASE_URL.
require_once __DIR__ . '/../config/app.php';

// Load the database connection.
require_once __DIR__ . '/../config/database.php';

// Load common helper functions such as e().
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only users with the alumni role can access this page.
requireRole('alumni');

// Get the currently logged-in user's session data.
$user = currentUser();

/*
 * Get the alumni profile information.
 *
 * The database relationship is:
 *
 * USERS
 *   ↓
 * ALUMNI
 *   ↓
 * DEPARTMENTS
 *
 * We use the actual department_name column from DEPARTMENTS.
 */
$stmt = $pdo->prepare(
    'SELECT
        a.alumni_id,
        a.alumni_code,
        a.full_name,
        a.passing_year,
        a.present_qualification,
        a.present_position,
        a.area_of_expertise,
        a.contact_email,
        a.contact_number,
        a.status,
        d.department_code,
        d.department_name
     FROM ALUMNI a
     LEFT JOIN DEPARTMENTS d
        ON d.department_id = a.department_id
     WHERE a.user_id = ?
     LIMIT 1'
);

$stmt->execute([$user['user_id']]);

// Get the alumni profile.
$alumni = $stmt->fetch();

// An alumni login must have a corresponding ALUMNI record.
if (!$alumni) {
    http_response_code(403);
    die('Alumni profile not found.');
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
        Alumni Dashboard - <?= e(APP_NAME) ?>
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
            href="<?= e(BASE_URL) ?>/alumni/dashboard.php"
        >
            <?= e(APP_NAME) ?> - Alumni
        </a>

        <div class="d-flex align-items-center">

            <!-- Display the alumni name in the navigation bar. -->
            <span class="text-white me-3">
                <?= e($alumni['full_name']) ?>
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
            Alumni Dashboard
        </h1>

        <p class="text-muted">
            Welcome to CampusFeed.
        </p>

    </div>


    <div class="row g-3">

        <!-- =================================================
             ALUMNI PROFILE
             ================================================= -->

        <div class="col-12 col-lg-7">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h4 class="mb-4">
                        Alumni Profile
                    </h4>


                    <!-- Alumni code -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Alumni Code</strong>
                        </div>

                        <div class="col-sm-7">
                            <?= e($alumni['alumni_code']) ?>
                        </div>

                    </div>


                    <!-- Alumni name -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Name</strong>
                        </div>

                        <div class="col-sm-7">
                            <?= e($alumni['full_name']) ?>
                        </div>

                    </div>


                    <!-- Department -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Department</strong>
                        </div>

                        <div class="col-sm-7">

                            <?php if ($alumni['department_name']): ?>

                                <?= e($alumni['department_name']) ?>

                                <?php if ($alumni['department_code']): ?>
                                    (<?= e($alumni['department_code']) ?>)
                                <?php endif; ?>

                            <?php else: ?>

                                Not available

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- Passing year -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Passing Year</strong>
                        </div>

                        <div class="col-sm-7">
                            <?= e($alumni['passing_year']) ?>
                        </div>

                    </div>


                    <!-- Present qualification -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Present Qualification</strong>
                        </div>

                        <div class="col-sm-7">

                            <?= e(
                                $alumni['present_qualification']
                                ?: 'Not available'
                            ) ?>

                        </div>

                    </div>


                    <!-- Present position -->
                    <div class="row mb-3">

                        <div class="col-sm-5">
                            <strong>Present Position</strong>
                        </div>

                        <div class="col-sm-7">

                            <?= e(
                                $alumni['present_position']
                                ?: 'Not available'
                            ) ?>

                        </div>

                    </div>


                    <!-- Area of expertise -->
                    <div class="row">

                        <div class="col-sm-5">
                            <strong>Area of Expertise</strong>
                        </div>

                        <div class="col-sm-7">

                            <?= e(
                                $alumni['area_of_expertise']
                                ?: 'Not available'
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             ALUMNI FEEDBACK SECTION
             ================================================= -->

        <div class="col-12 col-lg-5">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h4 class="mb-3">
                        Alumni Feedback
                    </h4>

                    <p class="text-muted">
                        Your alumni feedback form will appear here.
                    </p>

                    <!--
                        This button will be connected to SFB1
                        through the reusable feedback engine.
                    -->
                    <a
                        href="#"
                        class="btn btn-primary w-100"
                    >
                        Give Alumni Feedback
                    </a>

                </div>

            </div>

        </div>

    </div>

</main>

</body>
</html>
