<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$flash = getFlash();

$user = currentUser();

/*
|--------------------------------------------------------------------------
| Load Student Profile
|--------------------------------------------------------------------------
|
| USERS
|   ↓
| STUDENTS
|   ↓
| SECTIONS
|   ↓
| DEPARTMENTS
|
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

$student = $stmt->fetch();

if (!$student) {
    http_response_code(403);
    die('Student profile not found.');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="CampusFeed Student Dashboard"
    >

    <title>
        Student Dashboard - <?= e(APP_NAME) ?>
    </title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- CampusFeed Global CSS -->
    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >

    <style>

        /* =====================================================
           STUDENT DASHBOARD
           ===================================================== */

        .student-dashboard {
            min-height: calc(100vh - 64px);
        }

        /* =====================================================
           NAVBAR
           ===================================================== */

        .student-navbar {
            min-height: 64px;
            background-color: #212529;
            border-bottom: 1px solid #303641;
        }

        .student-navbar .navbar-brand {
            font-weight: 600;
            letter-spacing: 0.2px;
        }

        .student-navbar .navbar-toggler {
            border-color: #495057;
        }

        .student-navbar .navbar-toggler:focus {
            box-shadow: 0 0 0 0.15rem rgba(13, 110, 253, 0.25);
        }

        .student-user-name {
            color: #d9dee5;
            font-size: 0.95rem;
        }

        /* =====================================================
           HERO
           ===================================================== */

        .dashboard-hero {
            padding: 32px 0 24px;
        }

        .dashboard-title {
            margin-bottom: 6px;
            font-size: clamp(1.7rem, 4vw, 2.35rem);
            font-weight: 600;
            letter-spacing: -0.4px;
        }

        .dashboard-subtitle {
            margin-bottom: 0;
            color: #8fa1b8;
            font-size: 1rem;
        }

        /* =====================================================
           SECTION TITLE
           ===================================================== */

        .dashboard-section-title {
            margin-bottom: 16px;
            font-size: 1.15rem;
            font-weight: 600;
        }

        /* =====================================================
           PROFILE CARD
           ===================================================== */

        .profile-card {
            height: 100%;
            background-color: #191c22;
            border: 1px solid #303641;
            border-radius: 12px;
            overflow: hidden;
        }

        .profile-card-header {
            padding: 20px 22px;
            border-bottom: 1px solid #303641;
        }

        .profile-card-body {
            padding: 22px;
        }

        .profile-avatar {
            width: 52px;
            height: 52px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            border-radius: 50%;

            background-color: #0d6efd;

            color: #ffffff;

            font-size: 1.2rem;
            font-weight: 700;
        }

        .profile-name {
            margin: 0;

            color: #f1f3f5;

            font-size: 1.1rem;
            font-weight: 600;
        }

        .profile-enrollment {
            margin-top: 3px;

            color: #8fa1b8;

            font-size: 0.88rem;
        }

        .profile-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;

            gap: 20px;

            padding: 13px 0;

            border-bottom: 1px solid #303641;
        }

        .profile-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .profile-label {
            color: #8fa1b8;
            font-size: 0.9rem;
        }

        .profile-value {
            color: #f1f3f5;

            font-size: 0.92rem;
            font-weight: 500;

            text-align: right;
        }

        /* =====================================================
           FEEDBACK CARDS
           ===================================================== */

        .feedback-card {
            height: 100%;

            display: flex;
            flex-direction: column;

            background-color: #191c22;

            border: 1px solid #303641;
            border-radius: 12px;

            transition:
                border-color 0.15s ease,
                transform 0.15s ease;
        }

        .feedback-card:hover {
            border-color: #495057;
            transform: translateY(-2px);
        }

        .feedback-card-body {
            flex: 1;
            padding: 22px;
        }

        .feedback-icon {
            width: 46px;
            height: 46px;

            display: flex;
            align-items: center;
            justify-content: center;

            margin-bottom: 16px;

            border-radius: 10px;

            background-color: #202a3a;

            color: #6ea8fe;

            font-size: 1.2rem;
            font-weight: 700;
        }

        .feedback-title {
            margin-bottom: 7px;

            color: #f1f3f5;

            font-size: 1.05rem;
            font-weight: 600;
        }

        .feedback-description {
            min-height: 48px;

            margin-bottom: 18px;

            color: #8fa1b8;

            font-size: 0.9rem;
            line-height: 1.55;
        }

        .feedback-card-footer {
            padding: 0 22px 22px;
        }

        .feedback-card .btn {
            min-height: 42px;
        }

        /* =====================================================
           QUICK ACTION
           ===================================================== */

        .quick-card {
            padding: 20px;

            background-color: #191c22;

            border: 1px solid #303641;
            border-radius: 12px;
        }

        .quick-card-title {
            margin-bottom: 5px;

            color: #f1f3f5;

            font-size: 1rem;
            font-weight: 600;
        }

        .quick-card-text {
            margin-bottom: 0;

            color: #8fa1b8;

            font-size: 0.88rem;
        }

        /* =====================================================
           STATUS BADGE
           ===================================================== */

        .student-status {
            display: inline-flex;

            align-items: center;

            padding: 4px 9px;

            border-radius: 999px;

            background-color: #13261d;

            color: #75b798;

            font-size: 0.78rem;
            font-weight: 600;
        }

        /* =====================================================
           FOOTER
           ===================================================== */

        .dashboard-footer {
            padding: 30px 0 24px;

            color: #66758a;

            font-size: 0.82rem;

            text-align: center;
        }

        /* =====================================================
           TABLET
           ===================================================== */

        @media (max-width: 991.98px) {

            .dashboard-hero {
                padding-top: 26px;
            }

            .student-navbar .navbar-collapse {
                padding-top: 14px;
                padding-bottom: 8px;
            }

            .student-user-name {
                display: block;

                padding: 10px 0;

                border-bottom: 1px solid #343a40;
            }

            .student-navbar .logout-link {
                margin-top: 10px;
            }

        }

        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 575.98px) {

            .dashboard-hero {
                padding: 22px 0 20px;
            }

            .dashboard-title {
                font-size: 1.65rem;
            }

            .dashboard-subtitle {
                font-size: 0.92rem;
            }

            .profile-card-header,
            .profile-card-body,
            .feedback-card-body {
                padding: 18px;
            }

            .feedback-card-footer {
                padding: 0 18px 18px;
            }

            .profile-row {
                display: block;
            }

            .profile-label {
                display: block;
                margin-bottom: 4px;
            }

            .profile-value {
                display: block;
                text-align: left;
            }

            .feedback-description {
                min-height: auto;
            }

            .quick-card {
                padding: 18px;
            }

        }

        /* =====================================================
           VERY SMALL PHONES
           ===================================================== */

        @media (max-width: 360px) {

            .container {
                padding-left: 14px;
                padding-right: 14px;
            }

            .profile-avatar {
                width: 46px;
                height: 46px;
            }

            .profile-name {
                font-size: 1rem;
            }

            .feedback-card-body {
                padding: 16px;
            }

            .feedback-card-footer {
                padding: 0 16px 16px;
            }

        }

    </style>

</head>


<body>

<!-- =========================================================
     NAVIGATION
     ========================================================= -->

<nav class="navbar navbar-expand-lg navbar-dark student-navbar">

    <div class="container">

        <a
            class="navbar-brand"
            href="<?= e(BASE_URL) ?>/student/dashboard.php"
        >
            <?= e(APP_NAME) ?>
        </a>


        <!-- Mobile menu button -->

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#studentNavigation"
            aria-controls="studentNavigation"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>


        <!-- Navigation links -->

        <div
            class="collapse navbar-collapse"
            id="studentNavigation"
        >

            <div class="ms-auto d-lg-flex align-items-lg-center">

                <span class="student-user-name me-lg-3">
                    <?= e($student['full_name']) ?>
                </span>

                <a
                    href="<?= e(BASE_URL) ?>/logout.php"
                    class="btn btn-outline-light btn-sm logout-link"
                >
                    Logout
                </a>

            </div>

        </div>

    </div>

</nav>


<!-- =========================================================
     MAIN DASHBOARD
     ========================================================= -->

<main class="student-dashboard">

    <div class="container">


        <!-- =================================================
             FLASH MESSAGE
             ================================================= -->

        <?php if ($flash): ?>

            <div class="pt-3">

                <div
                    class="alert alert-<?= e(
                        $flash['type'] === 'success'
                            ? 'success'
                            : 'danger'
                    ) ?> alert-dismissible fade show"
                    role="alert"
                >

                    <?= e($flash['message']) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close"
                    ></button>

                </div>

            </div>

        <?php endif; ?>


        <!-- =================================================
             HERO
             ================================================= -->

        <section class="dashboard-hero">

            <h1 class="dashboard-title">
                Student Dashboard
            </h1>

            <p class="dashboard-subtitle">
                Welcome back, <?= e($student['full_name']) ?>.
                Manage your CampusFeed feedback from here.
            </p>

        </section>


        <!-- =================================================
             PROFILE + QUICK INFO
             ================================================= -->

        <section class="mb-4">

            <div class="row g-4">


                <!-- STUDENT PROFILE -->

                <div class="col-12 col-lg-5">

                    <div class="profile-card">

                        <div class="profile-card-header">

                            <div class="d-flex align-items-center gap-3">

                                <div class="profile-avatar">

                                    <?= e(
                                        strtoupper(
                                            substr(
                                                trim($student['full_name']),
                                                0,
                                                1
                                            )
                                        )
                                    ) ?>

                                </div>

                                <div>

                                    <h2 class="profile-name">
                                        <?= e($student['full_name']) ?>
                                    </h2>

                                    <div class="profile-enrollment">

                                        <?= e($student['enrollment_no']) ?>

                                    </div>

                                </div>

                            </div>

                        </div>


                        <div class="profile-card-body">

                            <!-- Department -->

                            <div class="profile-row">

                                <span class="profile-label">
                                    Department
                                </span>

                                <span class="profile-value">

                                    <?php if ($student['department_name']): ?>

                                        <?= e($student['department_name']) ?>

                                        <?php if ($student['department_code']): ?>

                                            <span class="text-muted">
                                                (<?= e($student['department_code']) ?>)
                                            </span>

                                        <?php endif; ?>

                                    <?php else: ?>

                                        Not available

                                    <?php endif; ?>

                                </span>

                            </div>


                            <!-- Section -->

                            <div class="profile-row">

                                <span class="profile-label">
                                    Section
                                </span>

                                <span class="profile-value">

                                    <?= e(
                                        $student['section_code']
                                            ?: 'Not available'
                                    ) ?>

                                </span>

                            </div>


                            <!-- Enrollment -->

                            <div class="profile-row">

                                <span class="profile-label">
                                    Enrollment Number
                                </span>

                                <span class="profile-value">
                                    <?= e($student['enrollment_no']) ?>
                                </span>

                            </div>


                            <!-- Account Status -->

                            <div class="profile-row">

                                <span class="profile-label">
                                    Account Status
                                </span>

                                <span class="profile-value">

                                    <span class="student-status">

                                        <?= e(
                                            ucfirst(
                                                $student['status']
                                            )
                                        ) ?>

                                    </span>

                                </span>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- QUICK INFORMATION -->

                <div class="col-12 col-lg-7">

                    <div class="row g-3 h-100">


                        <div class="col-12 col-sm-6">

                            <div class="quick-card h-100">

                                <div class="quick-card-title">
                                    Your Feedback
                                </div>

                                <p class="quick-card-text">
                                    Complete the feedback forms assigned
                                    to you during the active feedback cycle.
                                </p>

                            </div>

                        </div>


                        <div class="col-12 col-sm-6">

                            <div class="quick-card h-100">

                                <div class="quick-card-title">
                                    Course Feedback
                                </div>

                                <p class="quick-card-text">
                                    Submit feedback for the courses assigned
                                    to your student account.
                                </p>

                            </div>

                        </div>


                        <div class="col-12 col-sm-6">

                            <div class="quick-card h-100">

                                <div class="quick-card-title">
                                    Facility Feedback
                                </div>

                                <p class="quick-card-text">
                                    Share your experience about institute
                                    facilities and services.
                                </p>

                            </div>

                        </div>


                        <div class="col-12 col-sm-6">

                            <div class="quick-card h-100">

                                <div class="quick-card-title">
                                    Program Feedback
                                </div>

                                <p class="quick-card-text">
                                    Provide feedback about your academic
                                    program and learning experience.
                                </p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             FEEDBACK
             ================================================= -->

        <section>

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h2 class="dashboard-section-title mb-0">
                    Feedback Forms
                </h2>

            </div>


            <div class="row g-4">


                <!-- COURSE OUTCOME -->

                <div class="col-12 col-md-6 col-xl-4">

                    <div class="feedback-card">

                        <div class="feedback-card-body">

                            <div class="feedback-icon">
                                CO
                            </div>

                            <h3 class="feedback-title">
                                Course Outcome Feedback
                            </h3>

                            <p class="feedback-description">
                                Evaluate the courses assigned to you and
                                provide feedback about course outcomes.
                            </p>

                        </div>

                        <div class="feedback-card-footer">

                            <a
                                href="<?= e(BASE_URL) ?>/student/course_feedback.php"
                                class="btn btn-primary w-100"
                            >
                                Give Course Feedback
                            </a>

                        </div>

                    </div>

                </div>


                <!-- FACILITY -->

                <div class="col-12 col-md-6 col-xl-4">

                    <div class="feedback-card">

                        <div class="feedback-card-body">

                            <div class="feedback-icon">
                                IF
                            </div>

                            <h3 class="feedback-title">
                                Institute Facility Feedback
                            </h3>

                            <p class="feedback-description">
                                Share your experience with classrooms,
                                laboratories, library and other institute
                                facilities.
                            </p>

                        </div>

                        <div class="feedback-card-footer">

                            <a
                                href="<?= e(BASE_URL) ?>/student/facility_feedback.php"
                                class="btn btn-primary w-100"
                            >
                                Give Facility Feedback
                            </a>

                        </div>

                    </div>

                </div>


                <!-- PROGRAM -->

                <div class="col-12 col-md-6 col-xl-4">

                    <div class="feedback-card">

                        <div class="feedback-card-body">

                            <div class="feedback-icon">
                                PF
                            </div>

                            <h3 class="feedback-title">
                                Program Feedback
                            </h3>

                            <p class="feedback-description">
                                Provide feedback about your program,
                                curriculum and overall academic experience.
                            </p>

                        </div>

                        <div class="feedback-card-footer">

                            <a
                                href="<?= e(BASE_URL) ?>/student/program_feedback.php"
                                class="btn btn-primary w-100"
                            >
                                Give Program Feedback
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             FOOTER
             ================================================= -->

        <footer class="dashboard-footer">

            <?= e(APP_NAME) ?>

            &middot;

            Student Feedback Management System

        </footer>


    </div>

</main>


<!-- Bootstrap JavaScript -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>
