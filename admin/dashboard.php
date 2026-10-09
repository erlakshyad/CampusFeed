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
        body {
            background: #0f172a;
            color: #e5e7eb;
        }

        .admin-navbar {
            background: #111827;
            border-bottom: 1px solid #1f2937;
        }

        .admin-navbar .navbar-brand {
            font-weight: 700;
            color: #ffffff;
        }

        .admin-navbar .nav-link {
            color: #cbd5e1;
        }

        .admin-navbar .nav-link:hover {
            color: #ffffff;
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
            color: #9ca3af;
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
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 14px;
            transition: 0.2s;
        }

        .module-card:hover {
            color: inherit;
            transform: translateY(-2px);
            border-color: #3b82f6;
            background: #172033;
        }

        .module-title {
            color: #ffffff;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .module-description {
            color: #9ca3af;
            font-size: 13px;
            line-height: 1.4;
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 30px 12px 40px;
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
            <span class="text-secondary">| Admin</span>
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

            <ul class="navbar-nav me-auto ms-lg-3">

                <li class="nav-item">
                    <a
                        class="nav-link"
                        href="<?= eAdmin(BASE_URL) ?>/admin/dashboard.php"
                    >
                        Dashboard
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

                <span class="text-secondary small">
                    <?= eAdmin($user['email']) ?>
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
            Manage CampusFeed administration and feedback configuration.
        </p>
    </section>

    <section>

        <div class="section-title">
            Administration
        </div>

        <div class="row g-3">

            <!-- Academic Setup -->

            <div class="col-12">
                <h5 class="text-light mt-2 mb-3">
                    Academic Setup
                </h5>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/academic_years.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Academic Years
                    </div>

                    <div class="module-description">
                        Manage academic years.
                    </div>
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

                    <div class="module-description">
                        Manage institution departments.
                    </div>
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

                    <div class="module-description">
                        Manage department sections.
                    </div>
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

                    <div class="module-description">
                        Manage course master data.
                    </div>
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

                    <div class="module-description">
                        Manage courses offered in semesters.
                    </div>
                </a>
            </div>


            <!-- Feedback Configuration -->

            <div class="col-12 mt-4">
                <h5 class="text-light mb-3">
                    Feedback Configuration
                </h5>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/feedback_forms.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Feedback Forms
                    </div>

                    <div class="module-description">
                        Manage feedback forms and questions.
                    </div>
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

                    <div class="module-description">
                        Manage rating scales and options.
                    </div>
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

                    <div class="module-description">
                        Manage feedback scoring rules.
                    </div>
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

                    <div class="module-description">
                        Manage feedback periods.
                    </div>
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

                    <div class="module-description">
                        Manage institute facilities.
                    </div>
                </a>
            </div>


            <!-- Feedback Monitoring -->

            <div class="col-12 mt-4">
                <h5 class="text-light mb-3">
                    Feedback Monitoring
                </h5>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                    class="module-card"
                >
                    <div class="module-title">
                        Submissions
                    </div>

                    <div class="module-description">
                        View submitted feedback.
                    </div>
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

                    <div class="module-description">
                        View feedback reports and analysis.
                    </div>
                </a>
            </div>

        </div>

    </section>

</main>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>


