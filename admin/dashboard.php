<?php

/*
|--------------------------------------------------------------------------
| CampusFeed - Admin Dashboard
|--------------------------------------------------------------------------
|
| Main control center for administrators.
|
| The dashboard reads existing CampusFeed data and provides access to
| the administration modules.
|
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';


/*
|--------------------------------------------------------------------------
| Admin authentication
|--------------------------------------------------------------------------
*/

requireRole('admin');

$user = currentUser();


/*
|--------------------------------------------------------------------------
| HTML escaping helper
|--------------------------------------------------------------------------
*/

function eAdmin($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| Dashboard statistics
|--------------------------------------------------------------------------
*/

$academicYearCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM ACADEMIC_YEARS")
    ->fetchColumn();

$departmentCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM DEPARTMENTS")
    ->fetchColumn();

$sectionCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM SECTIONS")
    ->fetchColumn();

$courseCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM COURSES")
    ->fetchColumn();

$courseOfferingCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM COURSE_OFFERINGS")
    ->fetchColumn();

$studentCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM USERS WHERE role = 'student'")
    ->fetchColumn();
    
$alumniCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM ALUMNI")
    ->fetchColumn();

$facilityCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM FACILITIES")
    ->fetchColumn();

$formCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM FEEDBACK_FORMS")
    ->fetchColumn();

$cycleCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM FEEDBACK_CYCLES")
    ->fetchColumn();

$submissionCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM FEEDBACK_SUBMISSIONS")
    ->fetchColumn();


/*
|--------------------------------------------------------------------------
| Active feedback cycles
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        c.feedback_cycle_id,
        c.name,
        c.cycle_type,
        c.status,
        c.start_at,
        c.end_at,
        s.semester_number,
        s.name AS semester_name,
        ay.label AS academic_year_label

    FROM FEEDBACK_CYCLES c

    INNER JOIN SEMESTERS s
        ON s.semester_id = c.semester_id

    INNER JOIN ACADEMIC_YEARS ay
        ON ay.academic_year_id = s.academic_year_id

    WHERE c.status = 'open'

    ORDER BY
        c.end_at ASC,
        c.feedback_cycle_id DESC

    LIMIT 5
");

$activeCycles = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| Feedback form status summary
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        f.feedback_form_id,
        f.title,
        f.version_number,
        f.status,
        ft.name AS feedback_type_name

    FROM FEEDBACK_FORMS f

    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = f.feedback_type_id

    ORDER BY
        f.feedback_form_id DESC
");

$feedbackForms = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| Recent submissions
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        fs.submission_id,
        fs.submitted_at,
        fs.submission_status,

        u.email AS submitted_by,

        f.title AS form_title,

        ft.name AS feedback_type_name,

        d.department_name,

        sec.section_code,

        co.course_offering_id,

        c.course_code,
        c.course_name

    FROM FEEDBACK_SUBMISSIONS fs

    INNER JOIN USERS u
        ON u.user_id = fs.submitted_by_user_id

    INNER JOIN FEEDBACK_FORM_ACTIVATIONS a
        ON a.activation_id = fs.activation_id

    INNER JOIN FEEDBACK_FORMS f
        ON f.feedback_form_id = a.feedback_form_id

    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = f.feedback_type_id

    LEFT JOIN DEPARTMENTS d
        ON d.department_id = fs.department_id

    LEFT JOIN SECTIONS sec
        ON sec.section_id = fs.section_id

    LEFT JOIN COURSE_OFFERINGS co
        ON co.course_offering_id = fs.course_offering_id

    LEFT JOIN COURSES c
        ON c.course_id = co.course_id

    ORDER BY fs.submitted_at DESC

    LIMIT 8
");

$recentSubmissions = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| Submission counts by feedback type
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        ft.name AS feedback_type_name,
        COUNT(fs.submission_id) AS submission_count

    FROM FEEDBACK_TYPES ft

    LEFT JOIN FEEDBACK_FORMS f
        ON f.feedback_type_id = ft.feedback_type_id

    LEFT JOIN FEEDBACK_FORM_ACTIVATIONS a
        ON a.feedback_form_id = f.feedback_form_id

    LEFT JOIN FEEDBACK_SUBMISSIONS fs
        ON fs.activation_id = a.activation_id

    GROUP BY
        ft.feedback_type_id,
        ft.name

    ORDER BY
        ft.name ASC
");

$submissionByType = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| Current date/time
|--------------------------------------------------------------------------
*/

$currentDateTime = date('d M Y, h:i A');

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


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- CampusFeed stylesheet -->

    <link
        rel="stylesheet"
        href="<?= eAdmin(BASE_URL) ?>/assets/css/campusfeed.css"
    >


    <style>

        /*
        |--------------------------------------------------------------------------
        | Admin Dashboard Theme
        |--------------------------------------------------------------------------
        */

        body {
            background: #0f172a;
            color: #e5e7eb;
        }


        /*
        |--------------------------------------------------------------------------
        | Navigation
        |--------------------------------------------------------------------------
        */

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
            transition: 0.2s;
        }

        .admin-navbar .nav-link:hover {
            color: #ffffff;
        }


        /*
        |--------------------------------------------------------------------------
        | Main dashboard container
        |--------------------------------------------------------------------------
        */

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 18px 50px;
        }


        /*
        |--------------------------------------------------------------------------
        | Welcome section
        |--------------------------------------------------------------------------
        */

        .welcome-section {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 22px;
        }

        .welcome-section h1 {
            color: #ffffff;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .welcome-section p {
            color: #9ca3af;
        }

        .dashboard-time {
            color: #94a3b8;
            font-size: 14px;
        }


        /*
        |--------------------------------------------------------------------------
        | Statistics cards
        |--------------------------------------------------------------------------
        */

        .stat-card {
            display: block;
            text-decoration: none;
            color: inherit;

            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 16px;

            padding: 20px;

            height: 100%;

            transition:
                transform 0.2s ease,
                border-color 0.2s ease,
                box-shadow 0.2s ease;
        }

        .stat-card:hover {
            color: inherit;
            transform: translateY(-3px);
            border-color: #3b82f6;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        }

        .stat-label {
            color: #9ca3af;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stat-number {
            color: #ffffff;
            font-size: 30px;
            font-weight: 700;
            line-height: 1.2;
        }

        .stat-link {
            color: #60a5fa;
            font-size: 13px;
            margin-top: 8px;
        }


        /*
        |--------------------------------------------------------------------------
        | Dashboard panels
        |--------------------------------------------------------------------------
        */

        .dashboard-panel {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 16px;
            overflow: hidden;
            height: 100%;
        }

        .panel-header {
            padding: 18px 20px;
            border-bottom: 1px solid #1f2937;
        }

        .panel-header h4 {
            color: #ffffff;
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }

        .panel-header p {
            color: #9ca3af;
            margin: 5px 0 0;
            font-size: 13px;
        }

        .panel-body {
            padding: 20px;
        }


        /*
        |--------------------------------------------------------------------------
        | Authority sections
        |--------------------------------------------------------------------------
        */

        .authority-section {
            margin-bottom: 28px;
        }

        .authority-section:last-child {
            margin-bottom: 0;
        }

        .authority-heading {
            display: flex;
            align-items: center;
            gap: 10px;

            color: #ffffff;
            font-size: 17px;
            font-weight: 700;

            margin-bottom: 12px;
        }

        .authority-heading .authority-icon {
            font-size: 20px;
        }

        .authority-description {
            color: #9ca3af;
            font-size: 13px;
            margin-bottom: 14px;
        }


        /*
        |--------------------------------------------------------------------------
        | Module cards
        |--------------------------------------------------------------------------
        */

        .module-card {
            display: block;
            text-decoration: none;

            background: #1f2937;
            border: 1px solid #374151;
            border-radius: 12px;

            padding: 16px;

            height: 100%;

            transition:
                transform 0.2s ease,
                background 0.2s ease,
                border-color 0.2s ease;
        }

        .module-card:hover {
            transform: translateY(-2px);
            background: #26364d;
            border-color: #3b82f6;
        }

        .module-title {
            color: #ffffff;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .module-description {
            color: #9ca3af;
            font-size: 12px;
            line-height: 1.4;
        }


        /*
        |--------------------------------------------------------------------------
        | Planned module cards
        |--------------------------------------------------------------------------
        */

        .module-card-planned {
            background: #172033;
            border: 1px dashed #4b5563;
            border-radius: 12px;

            padding: 16px;

            height: 100%;
        }

        .module-card-planned .module-title {
            color: #d1d5db;
        }

        .module-card-planned .module-description {
            color: #9ca3af;
        }

        .planned-badge {
            display: inline-block;

            margin-top: 10px;

            padding: 4px 8px;

            border-radius: 999px;

            background: #374151;
            color: #9ca3af;

            font-size: 10px;
            font-weight: 700;

            text-transform: uppercase;
        }


        /*
        |--------------------------------------------------------------------------
        | Cycle cards
        |--------------------------------------------------------------------------
        */

        .cycle-item {
            border: 1px solid #374151;
            background: #1f2937;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
        }

        .cycle-item:last-child {
            margin-bottom: 0;
        }

        .cycle-name {
            color: #ffffff;
            font-weight: 600;
        }

        .cycle-meta {
            color: #9ca3af;
            font-size: 13px;
        }


        /*
        |--------------------------------------------------------------------------
        | Status badges
        |--------------------------------------------------------------------------
        */

        .status-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-open {
            background: #123524;
            color: #86efac;
        }

        .status-published {
            background: #172554;
            color: #93c5fd;
        }

        .status-draft {
            background: #3a2d0b;
            color: #fde68a;
        }

        .status-closed,
        .status-archived {
            background: #374151;
            color: #d1d5db;
        }

        .status-submitted {
            background: #123524;
            color: #86efac;
        }


        /*
        |--------------------------------------------------------------------------
        | Recent submissions table
        |--------------------------------------------------------------------------
        */

        .table-wrapper {
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            min-width: 750px;
            margin: 0;
        }

        .admin-table th {
            background: #1f2937;
            color: #9ca3af;
            border-bottom: 1px solid #374151;
            font-size: 12px;
            text-transform: uppercase;
            white-space: nowrap;
            padding: 12px;
        }

        .admin-table td {
            color: #d1d5db;
            border-bottom: 1px solid #1f2937;
            padding: 12px;
            vertical-align: middle;
        }

        .admin-table tbody tr:hover {
            background: #172033;
        }


        /*
        |--------------------------------------------------------------------------
        | Feedback type summary
        |--------------------------------------------------------------------------
        */

        .type-row {
            display: flex;
            justify-content: space-between;
            align-items: center;

            padding: 12px 0;

            border-bottom: 1px solid #1f2937;
        }

        .type-row:last-child {
            border-bottom: 0;
        }

        .type-name {
            color: #d1d5db;
        }

        .type-count {
            color: #ffffff;
            font-weight: 700;
        }


        /*
        |--------------------------------------------------------------------------
        | Empty state
        |--------------------------------------------------------------------------
        */

        .empty-state {
            text-align: center;
            padding: 25px 10px;
            color: #9ca3af;
        }


        /*
        |--------------------------------------------------------------------------
        | Quick actions
        |--------------------------------------------------------------------------
        */

        .quick-action {
            display: block;
            text-align: center;

            text-decoration: none;

            border: 1px solid #374151;
            background: #1f2937;
            color: #dbeafe;

            border-radius: 10px;
            padding: 12px;

            transition: 0.2s;
        }

        .quick-action:hover {
            background: #26364d;
            border-color: #3b82f6;
            color: #ffffff;
        }


        /*
        |--------------------------------------------------------------------------
        | Mobile
        |--------------------------------------------------------------------------
        */

        @media (max-width: 768px) {

            .admin-container {
                padding: 20px 10px 40px;
            }

            .welcome-section {
                padding: 20px;
            }

            .welcome-section h1 {
                font-size: 25px;
            }

            .stat-number {
                font-size: 26px;
            }

            .panel-body {
                padding: 15px;
            }

        }

    </style>

</head>


<body>


<!-- ================================================================
     ADMIN NAVBAR
     ================================================================ -->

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

            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">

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


<!-- ================================================================
     MAIN DASHBOARD
     ================================================================ -->

<main class="admin-container">


    <!-- ============================================================
         WELCOME
         ============================================================ -->

    <section class="welcome-section">

        <div
            class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3"
        >

            <div>

                <h1>
                    Admin Dashboard
                </h1>

                <p class="mb-0">
                    Manage CampusFeed data, feedback configuration,
                    users, monitoring and reports.
                </p>

            </div>


            <div class="dashboard-time">
                <?= eAdmin($currentDateTime) ?>
            </div>

        </div>

    </section>


    <!-- ============================================================
         MAIN STATISTICS
         ============================================================ -->

    <section class="mb-4">

        <div class="row g-3">

            <div class="col-6 col-lg-3">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/academic_years.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Academic Years
                    </div>

                    <div class="stat-number">
                        <?= $academicYearCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>


            <div class="col-6 col-lg-3">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/departments.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Departments
                    </div>

                    <div class="stat-number">
                        <?= $departmentCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>


            <div class="col-6 col-lg-3">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/courses.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Courses
                    </div>

                    <div class="stat-number">
                        <?= $courseCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>


            <div class="col-6 col-lg-3">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/feedback_forms.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Feedback Forms
                    </div>

                    <div class="stat-number">
                        <?= $formCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>

        </div>

    </section>


    <!-- ============================================================
         SECONDARY STATISTICS
         ============================================================ -->

    <section class="mb-4">

        <div class="row g-3">

            <div class="col-6 col-md-4 col-lg-2">

                <div class="stat-card">

                    <div class="stat-label">
                        Students
                    </div>

                    <div class="stat-number">
                        <?= $studentCount ?>
                    </div>

                    <div class="stat-link">
                        User Management
                    </div>

                </div>

            </div>


            <div class="col-6 col-md-4 col-lg-2">

                <div class="stat-card">

                    <div class="stat-label">
                        Alumni
                    </div>

                    <div class="stat-number">
                        <?= $alumniCount ?>
                    </div>

                    <div class="stat-link">
                        User Management
                    </div>

                </div>

            </div>


            <div class="col-6 col-md-4 col-lg-2">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/sections.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Sections
                    </div>

                    <div class="stat-number">
                        <?= $sectionCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>


            <div class="col-6 col-md-4 col-lg-2">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/course_offerings.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Offerings
                    </div>

                    <div class="stat-number">
                        <?= $courseOfferingCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>


            <div class="col-6 col-md-4 col-lg-2">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/facilities.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Facilities
                    </div>

                    <div class="stat-number">
                        <?= $facilityCount ?>
                    </div>

                    <div class="stat-link">
                        Manage →
                    </div>

                </a>

            </div>


            <div class="col-6 col-md-4 col-lg-2">

                <a
                    href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                    class="stat-card"
                >

                    <div class="stat-label">
                        Submissions
                    </div>

                    <div class="stat-number">
                        <?= $submissionCount ?>
                    </div>

                    <div class="stat-link">
                        View →
                    </div>

                </a>

            </div>

        </div>

    </section>


    <!-- ============================================================
         ADMIN AUTHORITY SECTIONS
         ============================================================ -->

    <section class="dashboard-panel mb-4">

        <div class="panel-header">

            <h4>
                Administration
            </h4>

            <p>
                CampusFeed administrative authorities are organized
                according to their responsibilities.
            </p>

        </div>


        <div class="panel-body">


            <!-- ====================================================
                 ACADEMIC SETUP
                 ==================================================== -->

            <div class="authority-section">

                <div class="authority-heading">

                    <span class="authority-icon">
                        📚
                    </span>

                    Academic Setup

                </div>

                <div class="authority-description">
                    Manage the academic structure used throughout
                    CampusFeed.
                </div>


                <div class="row g-3">

                    <div class="col-12 col-sm-6 col-lg-4">

                        <a
                            href="<?= eAdmin(BASE_URL) ?>/admin/academic_years.php"
                            class="module-card"
                        >

                            <div class="module-title">
                                Academic Years
                            </div>

                            <div class="module-description">
                                Create and manage academic years.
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
                                Assign courses to semesters.
                            </div>

                        </a>

                    </div>

                </div>

            </div>


            <!-- ====================================================
                 FEEDBACK CONFIGURATION
                 ==================================================== -->

            <div class="authority-section">

                <div class="authority-heading">

                    <span class="authority-icon">
                        ⚙️
                    </span>

                    Feedback Configuration

                </div>

                <div class="authority-description">
                    Configure feedback forms, ratings, scoring,
                    facilities and feedback periods.
                </div>


                <div class="row g-3">

                    <div class="col-12 col-sm-6 col-lg-4">

                        <a
                            href="<?= eAdmin(BASE_URL) ?>/admin/feedback_forms.php"
                            class="module-card"
                        >

                            <div class="module-title">
                                Feedback Forms
                            </div>

                            <div class="module-description">
                                Create and manage feedback forms
                                and questions.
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
                                Configure feedback scoring rules.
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
                                Open and manage feedback periods.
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
                                Manage institute facilities used
                                in facility feedback.
                            </div>

                        </a>

                    </div>

                </div>

            </div>


            <!-- ====================================================
                 USER MANAGEMENT
                 ==================================================== -->

            <div class="authority-section">

                <div class="authority-heading">

                    <span class="authority-icon">
                        👥
                    </span>

                    User Management

                </div>

                <div class="authority-description">
                    Manage the people and accounts that use
                    CampusFeed.
                </div>


                <div class="row g-3">

                    <div class="col-12 col-sm-6 col-lg-4">

                        <div class="module-card-planned">

                            <div class="module-title">
                                Students
                            </div>

                            <div class="module-description">
                                Manage student profiles, enrollment
                                details and account status.
                            </div>

                            <span class="planned-badge">
                                Module planned
                            </span>

                        </div>

                    </div>


                    <div class="col-12 col-sm-6 col-lg-4">

                        <div class="module-card-planned">

                            <div class="module-title">
                                Alumni
                            </div>

                            <div class="module-description">
                                Manage alumni profiles, passing years
                                and account status.
                            </div>

                            <span class="planned-badge">
                                Module planned
                            </span>

                        </div>

                    </div>


                    <div class="col-12 col-sm-6 col-lg-4">

                        <div class="module-card-planned">

                            <div class="module-title">
                                Import Users
                            </div>

                            <div class="module-description">
                                Import student and alumni records
                                from structured files.
                            </div>

                            <span class="planned-badge">
                                Module planned
                            </span>

                        </div>

                    </div>

                </div>

            </div>


            <!-- ====================================================
                 FEEDBACK MONITORING
                 ==================================================== -->

            <div class="authority-section">

                <div class="authority-heading">

                    <span class="authority-icon">
                        📊
                    </span>

                    Feedback Monitoring

                </div>

                <div class="authority-description">
                    Monitor submitted feedback and access
                    institutional reports.
                </div>


                <div class="row g-3">

                    <div class="col-12 col-sm-6 col-lg-4">

                        <a
                            href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                            class="module-card"
                        >

                            <div class="module-title">
                                Submissions
                            </div>

                            <div class="module-description">
                                View feedback submissions recorded
                                by CampusFeed.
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

            </div>

        </div>

    </section>


    <!-- ============================================================
         ACTIVE CYCLES + FEEDBACK ACTIVITY
         ============================================================ -->

    <section class="mb-4">

        <div class="row g-4">


            <!-- Active Feedback Cycles -->

            <div class="col-12 col-lg-7">

                <div class="dashboard-panel">

                    <div class="panel-header">

                        <h4>
                            Active Feedback Cycles
                        </h4>

                        <p>
                            Feedback cycles currently accepting
                            submissions.
                        </p>

                    </div>


                    <div class="panel-body">

                        <?php if (!$activeCycles): ?>

                            <div class="empty-state">

                                No feedback cycle is currently open.

                                <div class="mt-3">

                                    <a
                                        href="<?= eAdmin(BASE_URL) ?>/admin/feedback_cycles.php"
                                        class="btn btn-outline-primary btn-sm"
                                    >
                                        Manage Feedback Cycles
                                    </a>

                                </div>

                            </div>

                        <?php else: ?>

                            <?php foreach ($activeCycles as $cycle): ?>

                                <div class="cycle-item">

                                    <div
                                        class="d-flex flex-column flex-md-row justify-content-between gap-2"
                                    >

                                        <div>

                                            <div class="cycle-name">

                                                <?= eAdmin(
                                                    $cycle['name']
                                                ) ?>

                                            </div>

                                            <div class="cycle-meta">

                                                <?= eAdmin(
                                                    $cycle['academic_year_label']
                                                ) ?>

                                                ·

                                                <?= eAdmin(
                                                    $cycle['semester_name']
                                                ) ?>

                                            </div>

                                        </div>


                                        <div>

                                            <span
                                                class="status-badge status-open"
                                            >
                                                Open
                                            </span>

                                        </div>

                                    </div>


                                    <div class="cycle-meta mt-2">

                                        Ends:

                                        <?= eAdmin(
                                            date(
                                                'd M Y, h:i A',
                                                strtotime(
                                                    $cycle['end_at']
                                                )
                                            )
                                        ) ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <!-- Feedback Activity -->

            <div class="col-12 col-lg-5">

                <div class="dashboard-panel">

                    <div class="panel-header">

                        <h4>
                            Feedback Activity
                        </h4>

                        <p>
                            Total submissions grouped by feedback type.
                        </p>

                    </div>


                    <div class="panel-body">

                        <?php if (!$submissionByType): ?>

                            <div class="empty-state">
                                No feedback activity yet.
                            </div>

                        <?php else: ?>

                            <?php foreach (
                                $submissionByType as $type
                            ): ?>

                                <div class="type-row">

                                    <span class="type-name">

                                        <?= eAdmin(
                                            $type['feedback_type_name']
                                        ) ?>

                                    </span>

                                    <span class="type-count">

                                        <?= eAdmin(
                                            $type['submission_count']
                                        ) ?>

                                    </span>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- ============================================================
         FEEDBACK FORMS
         ============================================================ -->

    <section class="dashboard-panel mb-4">

        <div class="panel-header">

            <div
                class="d-flex flex-column flex-md-row justify-content-between gap-2"
            >

                <div>

                    <h4>
                        Feedback Forms
                    </h4>

                    <p>
                        Current forms and their publication status.
                    </p>

                </div>

                <div>

                    <a
                        href="<?= eAdmin(BASE_URL) ?>/admin/feedback_forms.php"
                        class="btn btn-outline-primary btn-sm"
                    >
                        Manage Forms
                    </a>

                </div>

            </div>

        </div>


        <div class="panel-body">

            <?php if (!$feedbackForms): ?>

                <div class="empty-state">
                    No feedback forms have been created yet.
                </div>

            <?php else: ?>

                <div class="row g-3">

                    <?php foreach ($feedbackForms as $form): ?>

                        <div class="col-12 col-md-6 col-lg-4">

                            <div class="module-card">

                                <div
                                    class="d-flex justify-content-between gap-2"
                                >

                                    <div class="module-title">

                                        <?= eAdmin(
                                            $form['title']
                                        ) ?>

                                    </div>


                                    <?php

                                    $formStatus =
                                        strtolower(
                                            (string)
                                            $form['status']
                                        );

                                    $statusClass =
                                        match ($formStatus) {

                                            'open' =>
                                                'status-open',

                                            'published' =>
                                                'status-published',

                                            'draft' =>
                                                'status-draft',

                                            'closed' =>
                                                'status-closed',

                                            'archived' =>
                                                'status-archived',

                                            default =>
                                                'status-closed'
                                        };

                                    ?>

                                    <span
                                        class="status-badge <?= eAdmin(
                                            $statusClass
                                        ) ?>"
                                    >
                                        <?= eAdmin(
                                            $form['status']
                                        ) ?>
                                    </span>

                                </div>


                                <div class="module-description mt-2">

                                    <?= eAdmin(
                                        $form['feedback_type_name']
                                    ) ?>

                                    · Version

                                    <?= eAdmin(
                                        $form['version_number']
                                    ) ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- ============================================================
         RECENT SUBMISSIONS
         ============================================================ -->

    <section class="dashboard-panel mb-4">

        <div class="panel-header">

            <div
                class="d-flex flex-column flex-md-row justify-content-between gap-2"
            >

                <div>

                    <h4>
                        Recent Submissions
                    </h4>

                    <p>
                        Latest feedback submitted through CampusFeed.
                    </p>

                </div>

                <div>

                    <a
                        href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                        class="btn btn-outline-primary btn-sm"
                    >
                        View All Submissions
                    </a>

                </div>

            </div>

        </div>


        <div class="table-wrapper">

            <?php if (!$recentSubmissions): ?>

                <div class="empty-state">
                    No feedback submissions have been recorded yet.
                </div>

            <?php else: ?>

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Submitted By</th>

                            <th>Feedback</th>

                            <th>Context</th>

                            <th>Status</th>

                            <th>Submitted At</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach (
                            $recentSubmissions as $submission
                        ): ?>

                            <tr>

                                <td>
                                    #<?= eAdmin(
                                        $submission['submission_id']
                                    ) ?>
                                </td>


                                <td>
                                    <?= eAdmin(
                                        $submission['submitted_by']
                                    ) ?>
                                </td>


                                <td>

                                    <div class="fw-semibold text-light">

                                        <?= eAdmin(
                                            $submission[
                                                'feedback_type_name'
                                            ]
                                        ) ?>

                                    </div>

                                    <small class="text-secondary">

                                        <?= eAdmin(
                                            $submission['form_title']
                                        ) ?>

                                    </small>

                                </td>


                                <td>

                                    <?php if (
                                        !empty(
                                            $submission['course_name']
                                        )
                                    ): ?>

                                        <?= eAdmin(
                                            $submission['course_code']
                                        ) ?>

                                        -

                                        <?= eAdmin(
                                            $submission['course_name']
                                        ) ?>

                                    <?php elseif (
                                        !empty(
                                            $submission['department_name']
                                        )
                                    ): ?>

                                        <?= eAdmin(
                                            $submission['department_name']
                                        ) ?>

                                        <?php if (
                                            !empty(
                                                $submission['section_code']
                                            )
                                        ): ?>

                                            ·

                                            <?= eAdmin(
                                                $submission[
                                                    'section_code'
                                                ]
                                            ) ?>

                                        <?php endif; ?>

                                    <?php else: ?>

                                        General

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <?php

                                    $submissionStatus =
                                        strtolower(
                                            (string)
                                            $submission[
                                                'submission_status'
                                            ]
                                        );

                                    $submissionStatusClass =
                                        $submissionStatus === 'submitted'
                                            ? 'status-submitted'
                                            : 'status-closed';

                                    ?>

                                    <span
                                        class="status-badge <?= eAdmin(
                                            $submissionStatusClass
                                        ) ?>"
                                    >

                                        <?= eAdmin(
                                            $submission[
                                                'submission_status'
                                            ]
                                        ) ?>

                                    </span>

                                </td>


                                <td>

                                    <?= eAdmin(
                                        date(
                                            'd M Y, h:i A',
                                            strtotime(
                                                $submission[
                                                    'submitted_at'
                                                ]
                                            )
                                        )
                                    ) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

    </section>


    <!-- ============================================================
         QUICK ACTIONS
         ============================================================ -->

    <section class="dashboard-panel">

        <div class="panel-header">

            <h4>
                Quick Actions
            </h4>

            <p>
                Frequently used administration functions.
            </p>

        </div>


        <div class="panel-body">

            <div class="row g-2">

                <div class="col-12 col-sm-6 col-lg-3">

                    <a
                        href="<?= eAdmin(BASE_URL) ?>/admin/feedback_forms.php"
                        class="quick-action"
                    >
                        Manage Forms
                    </a>

                </div>


                <div class="col-12 col-sm-6 col-lg-3">

                    <a
                        href="<?= eAdmin(BASE_URL) ?>/admin/feedback_cycles.php"
                        class="quick-action"
                    >
                        Manage Cycles
                    </a>

                </div>


                <div class="col-12 col-sm-6 col-lg-3">

                    <a
                        href="<?= eAdmin(BASE_URL) ?>/admin/submissions.php"
                        class="quick-action"
                    >
                        View Submissions
                    </a>

                </div>


                <div class="col-12 col-sm-6 col-lg-3">

                    <a
                        href="<?= eAdmin(BASE_URL) ?>/admin/reports.php"
                        class="quick-action"
                    >
                        Open Reports
                    </a>

                </div>

            </div>

        </div>

    </section>

</main>


<!-- Bootstrap JavaScript -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>
