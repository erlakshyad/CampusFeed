<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$user = currentUser();

function eAdmin($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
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

    <title>
        Admin Dashboard - <?= eAdmin(APP_NAME) ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= eAdmin(BASE_URL) ?>/assets/css/campusfeed.css"
    >

    <style>
        html, body {
            min-height: 100%;
        }

        body {
            background: linear-gradient(rgba(0, 0, 0, 0.48), rgba(0, 0, 0, 0.58)),
                        url("../assets/campus-background.jpg") center center / cover fixed no-repeat !important;
            color: #ffffff !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-navbar {
            background: rgba(15, 23, 42, 0.75) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
        }

        .admin-navbar .navbar-brand {
            font-weight: 700;
            color: #ffffff;
        }

        /* Solid Yellow Round-Edged Rectangular Nav Buttons with Forced Black Text */
        .admin-navbar .navbar-nav .nav-link,
        .admin-navbar .navbar-nav .nav-link:focus,
        .admin-navbar .navbar-nav .nav-link:active {
            background: #ffc107 !important;
            color: #000000 !important;
            font-weight: 700 !important;
            border-radius: 8px;
            padding: 6px 14px !important;
            margin-right: 8px;
            transition: 0.2s ease;
        }

        .admin-navbar .navbar-nav .nav-link:hover {
            background: #e0a800 !important;
            color: #000000 !important;
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 18px 50px;
        }

        .dashboard-header {
            margin-bottom: 30px;
        }

        .dashboard-header h1 {
            color: #ffffff;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .dashboard-header p {
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
        }

        .section-title {
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .module-card {
            display: block;
            height: 100%;
            padding: 20px;
            text-decoration: none;
            color: inherit;
            background: rgba(30, 41, 59, 0.75) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.30) !important;
            transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease;
        }

        .module-card:hover {
            color: inherit;
            transform: translateY(-3px);
            border-color: rgba(255, 193, 7, 0.6) !important;
            background: rgba(30, 41, 59, 0.90) !important;
        }

        .module-card:focus-visible {
            outline: 2px solid #ffc107;
            outline-offset: 3px;
        }

        .module-title {
            color: #ffffff;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .module-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 0;
        }

        .dashboard-section {
            margin-bottom: 30px;
        }

        .admin-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            color: rgba(255, 255, 255, 0.7);
            padding: 18px;
            text-align: center;
            font-size: 13px;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            margin-top: 40px;
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 30px 12px 40px;
            }

            .dashboard-header h1 {
                font-size: 27px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg admin-navbar">
    <div class="container-fluid px-3 px-lg-4">

        <a
            class="navbar-brand"
            href="<?= eAdmin(BASE_URL) ?>/admin/dashboard.php"
        >
            <?= eAdmin(APP_NAME) ?>
            <span class="text-white-50">| Admin</span>
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#adminNavbar"
            aria-controls="adminNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div
            class="collapse navbar-collapse"
            id="adminNavbar"
        >

            <ul class="navbar-nav me-auto ms-lg-3 gap-1">

                <li class="nav-item">
                    <a
                        class="nav-link"
                        href="<?= eAdmin(BASE_URL) ?>/admin/dashboard.php"
                        aria-current="page"
                    >
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        class="nav-link"
                        href="<?= eAdmin(BASE_URL) ?>/admin/users.php"
                    >
                        User Management
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        class="nav-link"
                        href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                    >
                        Submissions
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        class="nav-link"
                        href="<?= eAdmin(BASE_URL) ?>/admin/reports.php"
                    >
                        Reports
                    </a>
                </li>

            </ul>

            <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">

                <span class="text-white-50 small">
                    <?= eAdmin($user['email'] ?? '') ?>
                </span>

                <a
                    href="<?= eAdmin(BASE_URL) ?>/logout.php"
                    class="btn btn-outline-light btn-sm"
                >
                    Logout
                </a>

            </div>

        </div>

    </div>
</nav>

<main class="admin-container">

    <section class="dashboard-header">
        <h1>Admin Dashboard</h1>

        <p>
            Manage users, academic setup, feedback configuration,
            submissions, and reports.
        </p>
    </section>

    <!-- User Management -->

    <section class="dashboard-section">

        <h2 class="section-title">
            User Management
        </h2>

        <div class="row g-3">

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/users.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Manage Users
                    </div>

                    <p class="module-description">
                        View, search, filter, edit, activate or deactivate
                        accounts, and reset user passwords.
                    </p>
                </a>
            </div>

        </div>

    </section>

    <!-- Academic Setup -->

    <section class="dashboard-section">

        <h2 class="section-title">
            Academic Setup
        </h2>

        <div class="row g-3">

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/academic_years.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Academic Years
                    </div>

                    <p class="module-description">
                        Manage academic year records.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/departments.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Departments
                    </div>

                    <p class="module-description">
                        Manage institution departments.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/sections.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Sections
                    </div>

                    <p class="module-description">
                        Manage department sections.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/courses.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Courses
                    </div>

                    <p class="module-description">
                        Manage course master data.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/course_offerings.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Course Offerings
                    </div>

                    <p class="module-description">
                        Manage courses offered in semesters.
                    </p>
                </a>
            </div>

        </div>

    </section>

    <!-- Feedback Configuration -->

    <section class="dashboard-section">

        <h2 class="section-title">
            Feedback Configuration
        </h2>

        <div class="row g-3">

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/feedback_forms.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Feedback Forms
                    </div>

                    <p class="module-description">
                        Manage feedback forms and questions.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/rating_scales.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Rating Scales
                    </div>

                    <p class="module-description">
                        Manage rating scales and their options.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/scoring_schemes.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Scoring Schemes
                    </div>

                    <p class="module-description">
                        Manage feedback scoring rules.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/feedback_cycles.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Feedback Cycles
                    </div>

                    <p class="module-description">
                        Manage feedback periods.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/facilities.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Facilities
                    </div>

                    <p class="module-description">
                        Manage institute facilities.
                    </p>
                </a>
            </div>

        </div>

    </section>

    <!-- Feedback Monitoring -->

    <section class="dashboard-section">

        <h2 class="section-title">
            Feedback Monitoring
        </h2>

        <div class="row g-3">

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Submissions
                    </div>

                    <p class="module-description">
                        View submitted feedback.
                    </p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/reports.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Reports
                    </div>

                    <p class="module-description">
                        View feedback reports and analysis.
                    </p>
                </a>
            </div>

        </div>

    </section>

</main>

<footer class="admin-footer">
    <?= eAdmin(APP_NAME) ?> &copy; <?= date('Y') ?>
</footer>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>