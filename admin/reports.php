<?php

/*
|--------------------------------------------------------------------------
| CampusFeed - Admin Reports
|--------------------------------------------------------------------------
| Purpose:
| This page gives the administrator a basic summary of feedback
| submissions and responses.
|
| Important:
| - This page does NOT calculate final feedback scores.
| - We will handle scoring properly in the Feedback Engine phase.
| - This page only uses data that already exists in the database.
|--------------------------------------------------------------------------
*/

// Load application settings.
require_once __DIR__ . '/../config/app.php';

// Load the PDO database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions such as e().
require_once __DIR__ . '/../includes/functions.php';

// Load login and role protection.
require_once __DIR__ . '/../includes/auth.php';

// Only administrators can access this page.
requireRole('root_admin');


/*
|--------------------------------------------------------------------------
| Read selected filters
|--------------------------------------------------------------------------
*/

// Selected feedback type.
// 0 means "all feedback types".
$feedbackTypeId = isset($_GET['feedback_type_id'])
    ? (int) $_GET['feedback_type_id']
    : 0;

// Selected feedback cycle.
// 0 means "all cycles".
$cycleId = isset($_GET['feedback_cycle_id'])
    ? (int) $_GET['feedback_cycle_id']
    : 0;


/*
|--------------------------------------------------------------------------
| Load feedback types for the filter dropdown
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        feedback_type_id,
        code,
        name
    FROM FEEDBACK_TYPES
    WHERE is_active = 1
    ORDER BY name
");

$feedbackTypes = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Load feedback cycles for the filter dropdown
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        feedback_cycle_id,
        name,
        status
    FROM FEEDBACK_CYCLES
    ORDER BY start_at DESC, feedback_cycle_id DESC
");

$cycles = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Build filter conditions
|--------------------------------------------------------------------------
|
| We use prepared-statement parameters instead of putting user input
| directly into the SQL query.
|--------------------------------------------------------------------------
*/

$where = [];
$params = [];

if ($feedbackTypeId > 0) {

    $where[] = "ft.feedback_type_id = ?";
    $params[] = $feedbackTypeId;
}

if ($cycleId > 0) {

    $where[] = "fc.feedback_cycle_id = ?";
    $params[] = $cycleId;
}

$whereSql = '';

if (!empty($where)) {

    $whereSql = 'WHERE ' . implode(' AND ', $where);
}


/*
|--------------------------------------------------------------------------
| Basic submission statistics
|--------------------------------------------------------------------------
|
| This counts submissions matching the selected filters.
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT

        COUNT(*) AS total_submissions,

        SUM(
            CASE
                WHEN fs.submission_status = 'submitted'
                THEN 1
                ELSE 0
            END
        ) AS submitted_count,

        SUM(
            CASE
                WHEN fs.submission_status = 'draft'
                THEN 1
                ELSE 0
            END
        ) AS draft_count,

        SUM(
            CASE
                WHEN fs.submission_status = 'invalid'
                THEN 1
                ELSE 0
            END
        ) AS invalid_count,

        SUM(
            CASE
                WHEN fs.submission_status = 'withdrawn'
                THEN 1
                ELSE 0
            END
        ) AS withdrawn_count

    FROM FEEDBACK_SUBMISSIONS fs

    INNER JOIN FEEDBACK_FORM_ACTIVATIONS a
        ON a.activation_id = fs.activation_id

    INNER JOIN FEEDBACK_CYCLES fc
        ON fc.feedback_cycle_id = a.feedback_cycle_id

    INNER JOIN FEEDBACK_FORMS ff
        ON ff.feedback_form_id = a.feedback_form_id

    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = ff.feedback_type_id

    $whereSql
");

$stmt->execute($params);

$stats = $stmt->fetch();


/*
|--------------------------------------------------------------------------
| Response statistics
|--------------------------------------------------------------------------
|
| This tells the administrator how many individual answers have been
| stored for the selected submissions.
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        COUNT(fr.response_id) AS total_responses

    FROM FEEDBACK_RESPONSES fr

    INNER JOIN FEEDBACK_SUBMISSIONS fs
        ON fs.submission_id = fr.submission_id

    INNER JOIN FEEDBACK_FORM_ACTIVATIONS a
        ON a.activation_id = fs.activation_id

    INNER JOIN FEEDBACK_CYCLES fc
        ON fc.feedback_cycle_id = a.feedback_cycle_id

    INNER JOIN FEEDBACK_FORMS ff
        ON ff.feedback_form_id = a.feedback_form_id

    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = ff.feedback_type_id

    $whereSql
");

$stmt->execute($params);

$responseStats = $stmt->fetch();


/*
|--------------------------------------------------------------------------
| Submission breakdown by feedback type
|--------------------------------------------------------------------------
|
| This shows how many submissions belong to each feedback type.
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        ft.feedback_type_id,
        ft.code,
        ft.name,
        COUNT(fs.submission_id) AS submission_count

    FROM FEEDBACK_TYPES ft

    LEFT JOIN FEEDBACK_FORMS ff
        ON ff.feedback_type_id = ft.feedback_type_id

    LEFT JOIN FEEDBACK_FORM_ACTIVATIONS a
        ON a.feedback_form_id = ff.feedback_form_id

    LEFT JOIN FEEDBACK_CYCLES fc
        ON fc.feedback_cycle_id = a.feedback_cycle_id

    LEFT JOIN FEEDBACK_SUBMISSIONS fs
        ON fs.activation_id = a.activation_id

    WHERE ft.is_active = 1

    GROUP BY
        ft.feedback_type_id,
        ft.code,
        ft.name

    ORDER BY ft.name
");

$stmt->execute();

$typeBreakdown = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Page
|--------------------------------------------------------------------------
*/

$pageTitle = 'Reports';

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
        <?= e($pageTitle) ?> - <?= e(APP_NAME) ?>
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

        /* ============================================================
           CAMPUSFEED ADMIN REPORTS - GLASS THEME
           Design only - no PHP/database changes
        ============================================================ */

        html,
        body {
            min-height: 100%;
        }

        body {
            background:
                linear-gradient(
                    rgba(0, 0, 0, 0.48),
                    rgba(0, 0, 0, 0.58)
                ),
                url("../assets/campus-background.jpg")
                center center / cover fixed no-repeat !important;

            color: #ffffff !important;
        }


        /* ============================================================
           NAVBAR
        ============================================================ */

        .navbar {
            background: rgba(0, 0, 0, 0.35) !important;

            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);

            border-bottom:
                1px solid rgba(255, 255, 255, 0.18);

            box-shadow:
                0 8px 30px rgba(0, 0, 0, 0.25);
        }

        .navbar-brand {
            color: #ffffff !important;
            font-weight: 700;
        }


        /* ============================================================
           PAGE CONTAINER
        ============================================================ */

        .page-container {
            max-width: 1600px;
            margin: 0 auto;
        }


        /* ============================================================
           GLASS CARDS
        ============================================================ */

        .card {
            background:
                rgba(255, 255, 255, 0.10) !important;

            border:
                1px solid rgba(255, 255, 255, 0.20) !important;

            border-radius: 18px !important;

            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);

            box-shadow:
                0 10px 35px rgba(0, 0, 0, 0.22) !important;

            color: #ffffff !important;

            overflow: hidden;
        }

        .card-header {
            background:
                rgba(255, 255, 255, 0.08) !important;

            border-bottom:
                1px solid rgba(255, 255, 255, 0.16) !important;

            color: #ffffff !important;

            padding: 16px 20px;
        }

        .card-body {
            color: #ffffff !important;
        }


        /* ============================================================
           PAGE TITLE
        ============================================================ */

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: #ffffff !important;
        }

        .text-muted {
            color:
                rgba(255, 255, 255, 0.72) !important;
        }


        /* ============================================================
           FORM CONTROLS
        ============================================================ */

        .form-label {
            color: #ffffff !important;

            font-weight: 600;
        }

        .form-select {
            background:
                rgba(0, 0, 0, 0.25) !important;

            color: #ffffff !important;

            border:
                1px solid rgba(255, 255, 255, 0.25) !important;

            border-radius: 10px !important;

            min-height: 45px;
        }

        .form-select:focus {
            background:
                rgba(0, 0, 0, 0.35) !important;

            color: #ffffff !important;

            border-color:
                #ffc107 !important;

            box-shadow:
                0 0 0 0.2rem
                rgba(255, 193, 7, 0.20) !important;
        }

        .form-select option {
            background: #202020 !important;
            color: #ffffff !important;
        }


        /* ============================================================
           APPLY BUTTON
        ============================================================ */

        .btn-primary {
            background:
                #ffc107 !important;

            border-color:
                #ffc107 !important;

            color:
                #111111 !important;

            font-weight: 700;

            border-radius:
                10px !important;

            min-height:
                45px;
        }

        .btn-primary:hover {
            background:
                #ffca2c !important;

            border-color:
                #ffca2c !important;

            color:
                #111111 !important;

            transform:
                translateY(-1px);
        }


        /* ============================================================
           SUMMARY NUMBERS (FORCED YELLOW)
        ============================================================ */

        .stat-number,
        .stat-number.text-success {
            font-size: 2rem;

            font-weight: 700;

            color:
                #ffc107 !important;
        }


        /* ============================================================
           STATUS BOXES
        ============================================================ */

        .border {
            border-color:
                rgba(255, 255, 255, 0.18) !important;
        }

        .p-3.border.rounded {
            background:
                rgba(255, 255, 255, 0.06) !important;

            border-radius:
                14px !important;

            transition:
                background 0.2s ease,
                transform 0.2s ease;
        }

        .p-3.border.rounded:hover {
            background:
                rgba(255, 255, 255, 0.11) !important;

            transform:
                translateY(-2px);
        }


        /* ============================================================
           STATUS COLORS
        ============================================================ */

        .text-success {
            color:
                #ffc107 !important;
        }

        .text-danger {
            color:
                #ff8787 !important;
        }

        .text-warning {
            color:
                #ffc107 !important;
        }


        /* ============================================================
           TABLE
        ============================================================ */

        .table.table-dark {
            --bs-table-bg:
                transparent !important;

            --bs-table-striped-bg:
                rgba(255, 255, 255, 0.04) !important;

            --bs-table-hover-bg:
                rgba(255, 193, 7, 0.10) !important;

            --bs-table-color:
                #ffffff !important;

            background:
                transparent !important;

            color:
                #ffffff !important;
        }

        .table.table-dark thead {
            background:
                rgba(255, 255, 255, 0.08) !important;
        }

        .table.table-dark th {
            color:
                #ffc107 !important;

            font-weight:
                700;

            border-bottom:
                1px solid
                rgba(255, 255, 255, 0.20) !important;
        }

        .table.table-dark td {
            color:
                #ffffff !important;

            background:
                transparent !important;

            border-color:
                rgba(255, 255, 255, 0.10) !important;
        }

        .table.table-dark tbody tr {
            background:
                transparent !important;

            transition:
                background 0.2s ease;
        }

        .table.table-dark tbody tr:hover {
            background:
                rgba(255, 193, 7, 0.10) !important;
        }


        /* ============================================================
           TABLE RESPONSIVE AREA
        ============================================================ */

        .table-responsive {
            border-radius:
                0 0 18px 18px;
        }


        /* ============================================================
           DASHBOARD BUTTON
        ============================================================ */

        .btn-outline-light {
            border-color:
                rgba(255, 255, 255, 0.45) !important;

            color:
                #ffffff !important;

            border-radius:
                9px !important;
        }

        .btn-outline-light:hover {
            background:
                rgba(255, 255, 255, 0.15) !important;

            border-color:
                #ffffff !important;
        }


        /* ============================================================
           LOGOUT BUTTON
        ============================================================ */

        .btn-outline-danger {
            border-radius:
                9px !important;
        }


        /* ============================================================
           SOLID YELLOW ACTION BUTTONS (VIEW REPORT)
        ============================================================ */

        .btn-view-report {
            background: #ffc107 !important;
            border: 1px solid #ffc107 !important;
            color: #000000 !important;
            font-weight: 700;
            border-radius: 8px !important;
            transition: 0.2s ease;
        }

        .btn-view-report:hover {
            background: #e0a800 !important;
            border-color: #d39e00 !important;
            color: #000000 !important;
        }


        /* ============================================================
           MOBILE
        ============================================================ */

        @media (max-width: 768px) {

            .page-container {
                padding-left:
                    12px;

                padding-right:
                    12px;
            }

            .stat-number {
                font-size:
                    1.7rem;
            }

            .card-header {
                padding:
                    14px 16px;
            }

            .card-body {
                padding:
                    16px;
            }

        }

    </style>

</head>


<body>


<!-- ================================================================
     ADMIN NAVBAR
================================================================ -->

<nav class="navbar navbar-dark">

    <div class="container-fluid">

        <a
            class="navbar-brand"
            href="<?= e(BASE_URL) ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?> Admin
        </a>


        <div class="d-flex gap-2">

            <a
                href="<?= e(BASE_URL) ?>/admin/dashboard.php"
                class="btn btn-outline-light btn-sm"
            >
                Dashboard
            </a>

            <a
                href="<?= e(BASE_URL) ?>/logout.php"
                class="btn btn-outline-danger btn-sm"
            >
                Logout
            </a>

        </div>

    </div>

</nav>


<div class="container-fluid py-4 page-container">


    <!-- ============================================================
         PAGE TITLE
    ============================================================= -->

    <div class="mb-4">

        <h1 class="h3 mb-1">
            Reports
        </h1>

        <p class="text-muted mb-0">
            View basic feedback submission and response statistics.
        </p>

    </div>


    <!-- ============================================================
         FILTERS
    ============================================================= -->

    <div class="card mb-4">

        <div class="card-header">

            <strong>
                Report Filters
            </strong>

        </div>


        <div class="card-body">

            <form method="get">

                <div class="row g-3 align-items-end">


                    <!-- Feedback type filter -->

                    <div class="col-md-5">

                        <label class="form-label">
                            Feedback Type
                        </label>

                        <select
                            name="feedback_type_id"
                            class="form-select"
                        >

                            <option value="0">
                                All feedback types
                            </option>


                            <?php foreach ($feedbackTypes as $type): ?>

                                <option
                                    value="<?= e($type['feedback_type_id']) ?>"
                                    <?= $feedbackTypeId === (int) $type['feedback_type_id'] ? 'selected' : '' ?>
                                >

                                    <?= e($type['name']) ?>

                                    (<?= e($type['code']) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Feedback cycle filter -->

                    <div class="col-md-5">

                        <label class="form-label">
                            Feedback Cycle
                        </label>

                        <select
                            name="feedback_cycle_id"
                            class="form-select"
                        >

                            <option value="0">
                                All cycles
                            </option>


                            <?php foreach ($cycles as $cycle): ?>

                                <option
                                    value="<?= e($cycle['feedback_cycle_id']) ?>"
                                    <?= $cycleId === (int) $cycle['feedback_cycle_id'] ? 'selected' : '' ?>
                                >

                                    <?= e($cycle['name']) ?>

                                    (<?= e($cycle['status']) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Apply filter button -->

                    <div class="col-md-2">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Apply
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <!-- ============================================================
         SUMMARY CARDS
    ============================================================= -->

    <div class="row g-3 mb-4">


        <!-- Total submissions -->

        <div class="col-md-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Total Submissions
                    </div>

                    <div class="stat-number">
                        <?= e($stats['total_submissions'] ?? 0) ?>
                    </div>

                </div>

            </div>

        </div>


        <!-- Submitted -->

        <div class="col-md-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Submitted
                    </div>

                    <div class="stat-number text-success">
                        <?= e($stats['submitted_count'] ?? 0) ?>
                    </div>

                </div>

            </div>

        </div>


        <!-- Draft -->

        <div class="col-md-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Draft
                    </div>

                    <div class="stat-number">
                        <?= e($stats['draft_count'] ?? 0) ?>
                    </div>

                </div>

            </div>

        </div>


        <!-- Responses -->

        <div class="col-md-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="text-muted">
                        Total Responses
                    </div>

                    <div class="stat-number">
                        <?= e($responseStats['total_responses'] ?? 0) ?>
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ============================================================
         SUBMISSION STATUS SUMMARY
    ============================================================= -->

    <div class="card mb-4">

        <div class="card-header">

            <strong>
                Submission Status
            </strong>

        </div>


        <div class="card-body">

            <div class="row g-3">


                <div class="col-md-3">

                    <div class="p-3 border rounded">

                        <div class="text-muted">
                            Submitted
                        </div>

                        <h4 class="mb-0 text-success">
                            <?= e($stats['submitted_count'] ?? 0) ?>
                        </h4>

                    </div>

                </div>


                <div class="col-md-3">

                    <div class="p-3 border rounded">

                        <div class="text-muted">
                            Draft
                        </div>

                        <h4 class="mb-0">
                            <?= e($stats['draft_count'] ?? 0) ?>
                        </h4>

                    </div>

                </div>


                <div class="col-md-3">

                    <div class="p-3 border rounded">

                        <div class="text-muted">
                            Invalid
                        </div>

                        <h4 class="mb-0 text-danger">
                            <?= e($stats['invalid_count'] ?? 0) ?>
                        </h4>

                    </div>

                </div>


                <div class="col-md-3">

                    <div class="p-3 border rounded">

                        <div class="text-muted">
                            Withdrawn
                        </div>

                        <h4 class="mb-0 text-warning">
                            <?= e($stats['withdrawn_count'] ?? 0) ?>
                        </h4>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ============================================================
         FEEDBACK TYPE BREAKDOWN
    ============================================================= -->

    <div class="card">

        <div class="card-header">

            <strong>
                Submission Breakdown by Feedback Type
            </strong>

        </div>


        <div class="card-body p-0">


            <?php if (empty($typeBreakdown)): ?>

                <div class="p-4 text-muted">
                    No feedback types found.
                </div>


            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-dark table-hover mb-0 align-middle">

                        <thead>

                            <tr>

                                <th>
                                    Code
                                </th>

                                <th>
                                    Feedback Type
                                </th>

                                <th>
                                    Submissions
                                </th>

                                <th class="text-end pe-3">
                                    Action
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($typeBreakdown as $row): ?>

                            <tr>

                                <td>
                                    <?= e($row['code']) ?>
                                </td>

                                <td>
                                    <?= e($row['name']) ?>
                                </td>

                                <td>
                                    <?= e($row['submission_count']) ?>
                                </td>

                                <td class="text-end pe-3">
                                    <a href="<?= BASE_URL ?>/reports/form_report.php?feedback_type_id=<?= (int)$row['feedback_type_id'] ?>" class="btn btn-sm btn-view-report px-3">
                                        View Report
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>


                        </tbody>

                    </table>

                </div>

            <?php endif; ?>


        </div>

    </div>


</div>


<!-- Bootstrap JavaScript -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>