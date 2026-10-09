<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/

$feedbackTypeId = isset($_GET['feedback_type_id'])
    ? (int) $_GET['feedback_type_id']
    : 0;

$cycleId = isset($_GET['feedback_cycle_id'])
    ? (int) $_GET['feedback_cycle_id']
    : 0;

$status = trim($_GET['status'] ?? '');

$viewSubmissionId = isset($_GET['view'])
    ? (int) $_GET['view']
    : 0;

$allowedStatuses = [
    'draft',
    'submitted',
    'invalid',
    'withdrawn'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

/*
|--------------------------------------------------------------------------
| FILTER OPTIONS
|--------------------------------------------------------------------------
*/

$feedbackTypesStmt = $pdo->query("
    SELECT
        feedback_type_id,
        code,
        name
    FROM FEEDBACK_TYPES
    WHERE is_active = 1
    ORDER BY name
");

$feedbackTypes = $feedbackTypesStmt->fetchAll();

$cyclesStmt = $pdo->query("
    SELECT
        feedback_cycle_id,
        name,
        status
    FROM FEEDBACK_CYCLES
    ORDER BY start_at DESC, feedback_cycle_id DESC
");

$cycles = $cyclesStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| SINGLE SUBMISSION
|--------------------------------------------------------------------------
*/

$submission = null;
$responses = [];

if ($viewSubmissionId > 0) {

    $submissionStmt = $pdo->prepare("
        SELECT
            fs.submission_id,
            fs.activation_id,
            fs.submitted_by_user_id,
            fs.department_id,
            fs.section_id,
            fs.course_offering_id,
            fs.submission_status,
            fs.is_historical_import,
            fs.submitted_at,

            u.email AS submitter_email,
            u.role AS submitter_role,

            d.department_code,
            d.department_name,

            sec.section_code,

            c.course_code,
            c.course_name,

            fc.feedback_cycle_id,
            fc.name AS cycle_name,
            fc.cycle_type,
            fc.status AS cycle_status,

            ff.feedback_form_id,
            ff.title AS form_title,
            ff.version_number,
            ff.status AS form_status,

            ft.code AS feedback_type_code,
            ft.name AS feedback_type_name

        FROM FEEDBACK_SUBMISSIONS fs

        INNER JOIN USERS u
            ON u.user_id = fs.submitted_by_user_id

        INNER JOIN FEEDBACK_FORM_ACTIVATIONS a
            ON a.activation_id = fs.activation_id

        INNER JOIN FEEDBACK_CYCLES fc
            ON fc.feedback_cycle_id = a.feedback_cycle_id

        INNER JOIN FEEDBACK_FORMS ff
            ON ff.feedback_form_id = a.feedback_form_id

        INNER JOIN FEEDBACK_TYPES ft
            ON ft.feedback_type_id = ff.feedback_type_id

        LEFT JOIN DEPARTMENTS d
            ON d.department_id = fs.department_id

        LEFT JOIN SECTIONS sec
            ON sec.section_id = fs.section_id

        LEFT JOIN COURSE_OFFERINGS co
            ON co.course_offering_id = fs.course_offering_id

        LEFT JOIN COURSES c
            ON c.course_id = co.course_id

        WHERE fs.submission_id = ?

        LIMIT 1
    ");

    $submissionStmt->execute([$viewSubmissionId]);
    $submission = $submissionStmt->fetch();

    if ($submission) {

        $responsesStmt = $pdo->prepare("
            SELECT
                fr.response_id,
                fr.question_id,
                fr.rating_option_id,
                fr.response_text,
                fr.response_label_snapshot,

                fq.display_order,
                fq.question_type,
                fq.question_text,
                fq.is_required,

                rso.option_label

            FROM FEEDBACK_RESPONSES fr

            INNER JOIN FEEDBACK_QUESTIONS fq
                ON fq.question_id = fr.question_id

            LEFT JOIN RATING_SCALE_OPTIONS rso
                ON rso.option_id = fr.rating_option_id

            WHERE fr.submission_id = ?

            ORDER BY
                fq.display_order ASC,
                fr.response_id ASC
        ");

        $responsesStmt->execute([$viewSubmissionId]);
        $responses = $responsesStmt->fetchAll();
    }
}

/*
|--------------------------------------------------------------------------
| SUBMISSION LIST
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

if ($status !== '') {
    $where[] = "fs.submission_status = ?";
    $params[] = $status;
}

$whereSql = '';

if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$listSql = "
    SELECT
        fs.submission_id,
        fs.submission_status,
        fs.is_historical_import,
        fs.submitted_at,

        u.email AS submitter_email,
        u.role AS submitter_role,

        d.department_code,
        d.department_name,

        sec.section_code,

        c.course_code,
        c.course_name,

        fc.name AS cycle_name,

        ff.title AS form_title,

        ft.code AS feedback_type_code,
        ft.name AS feedback_type_name

    FROM FEEDBACK_SUBMISSIONS fs

    INNER JOIN USERS u
        ON u.user_id = fs.submitted_by_user_id

    INNER JOIN FEEDBACK_FORM_ACTIVATIONS a
        ON a.activation_id = fs.activation_id

    INNER JOIN FEEDBACK_CYCLES fc
        ON fc.feedback_cycle_id = a.feedback_cycle_id

    INNER JOIN FEEDBACK_FORMS ff
        ON ff.feedback_form_id = a.feedback_form_id

    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = ff.feedback_type_id

    LEFT JOIN DEPARTMENTS d
        ON d.department_id = fs.department_id

    LEFT JOIN SECTIONS sec
        ON sec.section_id = fs.section_id

    LEFT JOIN COURSE_OFFERINGS co
        ON co.course_offering_id = fs.course_offering_id

    LEFT JOIN COURSES c
        ON c.course_id = co.course_id

    $whereSql

    ORDER BY
        fs.submitted_at DESC,
        fs.submission_id DESC

    LIMIT 200
";

$listStmt = $pdo->prepare($listSql);
$listStmt->execute($params);

$submissions = $listStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| PAGE
|--------------------------------------------------------------------------
*/

$pageTitle = 'Feedback Submissions';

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

    <!-- =========================================================
         SUBMISSIONS PAGE GLASS THEME
         ========================================================= -->

    <style>

        body {
            background:
                linear-gradient(
                    rgba(0, 0, 0, 0.35),
                    rgba(0, 0, 0, 0.35)
                ),
                url("../assets/campus-background.jpg")
                center center / cover fixed no-repeat !important;

            color: #ffffff !important;

            min-height: 100vh;
        }


        /* =====================================================
           NAVBAR
           ===================================================== */

        .navbar {
            background: rgba(15, 15, 15, 0.40) !important;

            backdrop-filter: blur(16px) !important;
            -webkit-backdrop-filter: blur(16px) !important;

            border-bottom:
                1px solid rgba(255, 255, 255, 0.20) !important;
        }

        .navbar-brand {
            color: #ffd43b !important;
            font-weight: 700;
        }

        .navbar-brand:hover {
            color: #ffe477 !important;
        }


        /* =====================================================
           CARDS
           ===================================================== */

        .card {
            background: rgba(255, 255, 255, 0.10) !important;

            border:
                1px solid rgba(255, 255, 255, 0.20) !important;

            border-radius: 16px !important;

            backdrop-filter: blur(16px) !important;
            -webkit-backdrop-filter: blur(16px) !important;

            color: #ffffff !important;

            box-shadow:
                0 8px 30px rgba(0, 0, 0, 0.25) !important;
        }


        .card-header {
            background:
                rgba(255, 212, 59, 0.12) !important;

            border-bottom:
                1px solid rgba(255, 255, 255, 0.18) !important;

            color: #ffd43b !important;

            border-radius:
                16px 16px 0 0 !important;
        }


        .card-body {
            background: transparent !important;
            color: #ffffff !important;
        }


        /* =====================================================
           HEADINGS
           ===================================================== */

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: #ffffff !important;
        }


        /* =====================================================
           FORM
           ===================================================== */

        .form-label {
            color: #ffffff !important;
        }


        .form-control,
        .form-select {

            background:
                rgba(255, 255, 255, 0.10) !important;

            color: #ffffff !important;

            border:
                1px solid rgba(255, 255, 255, 0.25) !important;

            border-radius: 10px !important;

            box-shadow: none !important;
        }


        .form-control::placeholder {
            color:
                rgba(255, 255, 255, 0.65) !important;
        }


        .form-control:focus,
        .form-select:focus {

            background:
                rgba(255, 255, 255, 0.14) !important;

            color: #ffffff !important;

            border-color: #ffd43b !important;

            box-shadow:
                0 0 0 0.2rem
                rgba(255, 212, 59, 0.20) !important;
        }


        .form-select option {
            background: #222222 !important;
            color: #ffffff !important;
        }


        /* =====================================================
           TABLE
           ===================================================== */

        .table {

            --bs-table-bg: transparent !important;

            --bs-table-color: #ffffff !important;

            --bs-table-border-color:
                rgba(255, 255, 255, 0.15) !important;

            color: #ffffff !important;

            background: transparent !important;
        }


        .table-dark {

            --bs-table-bg: transparent !important;

            --bs-table-color: #ffffff !important;

            --bs-table-border-color:
                rgba(255, 255, 255, 0.15) !important;

            background: transparent !important;

            color: #ffffff !important;
        }


        .table thead,
        .table-dark thead {

            background:
                rgba(255, 212, 59, 0.14) !important;

            color: #ffd43b !important;
        }


        .table th,
        .table-dark th {

            background: transparent !important;

            color: #ffd43b !important;

            border-color:
                rgba(255, 255, 255, 0.15) !important;

            white-space: nowrap;
        }


        .table td,
        .table-dark td {

            background: transparent !important;

            color: #ffffff !important;

            border-color:
                rgba(255, 255, 255, 0.15) !important;
        }


        .table-hover > tbody > tr:hover > *,
        .table-dark.table-hover > tbody > tr:hover > * {

            background:
                rgba(255, 255, 255, 0.10) !important;

            color: #ffffff !important;
        }


        /* =====================================================
           TEXT
           ===================================================== */

        .text-muted {
            color:
                rgba(255, 255, 255, 0.68) !important;
        }


        .small {
            color:
                rgba(255, 255, 255, 0.70) !important;
        }


        /* =====================================================
           BUTTONS
           ===================================================== */

        .btn-primary {

            background: #ffd43b !important;

            border-color: #ffd43b !important;

            color: #111111 !important;

            font-weight: 600 !important;

            border-radius: 9px !important;
        }


        .btn-primary:hover {

            background: #ffe477 !important;

            border-color: #ffe477 !important;

            color: #111111 !important;
        }


        .btn-outline-secondary {

            color: #ffffff !important;

            border-color:
                rgba(255, 255, 255, 0.45) !important;

            border-radius: 9px !important;
        }


        .btn-outline-secondary:hover {

            background:
                rgba(255, 255, 255, 0.15) !important;

            color: #ffffff !important;
        }


        .btn-outline-light {

            color: #ffffff !important;

            border-color:
                rgba(255, 255, 255, 0.45) !important;
        }


        .btn-outline-light:hover {

            background: #ffffff !important;

            color: #111111 !important;
        }


        /* =====================================================
           BADGES
           ===================================================== */

        .badge {
            border-radius: 8px !important;
        }


        .badge.bg-primary {

            background: #ffd43b !important;

            color: #111111 !important;
        }


        /* =====================================================
           ALERTS
           ===================================================== */

        .alert {

            background:
                rgba(255, 255, 255, 0.10) !important;

            color: #ffffff !important;

            border:
                1px solid rgba(255, 255, 255, 0.20) !important;

            border-radius: 12px !important;
        }


        /* =====================================================
           TABLE RESPONSIVE
           ===================================================== */

        .table-responsive {

            border-radius: 14px !important;

            overflow-x: auto !important;
        }


        /* =====================================================
           PAGE CONTAINER
           ===================================================== */

        .page-container {

            max-width: 1600px;

            margin: 0 auto;

            color: #ffffff !important;
        }


        /* =====================================================
           LINKS
           ===================================================== */

        a {
            color: #ffd43b;
        }


        a:hover {
            color: #ffe477;
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 768px) {

            .card {
                border-radius: 12px !important;
            }

            .table {
                font-size: 14px;
            }

        }

    </style>

</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container-fluid">

        <a
            class="navbar-brand"
            href="<?= e(BASE_URL) ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?> Admin
        </a>

        <div class="d-flex align-items-center gap-2">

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

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">

        <div>

            <h1 class="h3 mb-1">
                Feedback Submissions
            </h1>

            <p class="text-muted mb-0">
                View submitted feedback and individual responses.
            </p>

        </div>

        <?php if ($viewSubmissionId > 0): ?>

            <a
                href="<?= e(BASE_URL) ?>/admin/submissions.php"
                class="btn btn-outline-light"
            >
                Back to Submissions
            </a>

        <?php endif; ?>

    </div>


    <?php if ($viewSubmissionId > 0 && !$submission): ?>

        <div class="alert alert-danger">
            Submission not found.
        </div>


    <?php elseif ($viewSubmissionId > 0 && $submission): ?>

        <!-- =========================================================
             SINGLE SUBMISSION
        ========================================================== -->

        <div class="card mb-4">

            <div class="card-header">

                <strong>
                    Submission #<?= e($submission['submission_id']) ?>
                </strong>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-6">

                        <div class="small">
                            Feedback Type
                        </div>

                        <div>
                            <?= e($submission['feedback_type_name']) ?>

                            <span class="text-muted">
                                (<?= e($submission['feedback_type_code']) ?>)
                            </span>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <div class="small text-muted">
                            Form
                        </div>

                        <div>

                            <?= e($submission['form_title']) ?>

                            <span class="text-muted">
                                — Version
                                <?= e($submission['version_number']) ?>
                            </span>

                        </div>

                    </div>


                    <div class="col-md-6">

                        <div class="small text-muted">
                            Feedback Cycle
                        </div>

                        <div>
                            <?= e($submission['cycle_name']) ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <div class="small text-muted">
                            Submitted By
                        </div>

                        <div>

                            <?= e($submission['submitter_email']) ?>

                            <span class="text-muted">
                                (<?= e($submission['submitter_role']) ?>)
                            </span>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="small text-muted">
                            Status
                        </div>

                        <div>

                            <?php

                            $statusClass = 'secondary';

                            if ($submission['submission_status'] === 'submitted') {
                                $statusClass = 'success';
                            } elseif ($submission['submission_status'] === 'invalid') {
                                $statusClass = 'danger';
                            } elseif ($submission['submission_status'] === 'withdrawn') {
                                $statusClass = 'warning';
                            }

                            ?>

                            <span class="badge bg-<?= e($statusClass) ?>">
                                <?= e(ucfirst($submission['submission_status'])) ?>
                            </span>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="small text-muted">
                            Submitted At
                        </div>

                        <div>
                            <?= e($submission['submitted_at']) ?>
                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="small text-muted">
                            Historical Import
                        </div>

                        <div>
                            <?= $submission['is_historical_import'] ? 'Yes' : 'No' ?>
                        </div>

                    </div>


                    <?php if (!empty($submission['department_name'])): ?>

                        <div class="col-md-4">

                            <div class="small text-muted">
                                Department
                            </div>

                            <div>

                                <?= e($submission['department_code']) ?>

                                —

                                <?= e($submission['department_name']) ?>

                            </div>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($submission['section_code'])): ?>

                        <div class="col-md-4">

                            <div class="small text-muted">
                                Section
                            </div>

                            <div>
                                <?= e($submission['section_code']) ?>
                            </div>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($submission['course_code'])): ?>

                        <div class="col-md-4">

                            <div class="small text-muted">
                                Course
                            </div>

                            <div>

                                <?= e($submission['course_code']) ?>

                                —

                                <?= e($submission['course_name']) ?>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>


        <!-- =========================================================
             RESPONSES
        ========================================================== -->

        <div class="card">

            <div class="card-header">

                <strong>
                    Responses
                </strong>

                <span class="text-muted">
                    (<?= count($responses) ?>)
                </span>

            </div>


            <div class="card-body p-0">

                <?php if (empty($responses)): ?>

                    <div class="p-4 text-muted">
                        No responses were found for this submission.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-dark table-hover mb-0 align-middle">

                            <thead>

                                <tr>

                                    <th style="width: 80px;">
                                        #
                                    </th>

                                    <th>
                                        Question
                                    </th>

                                    <th style="width: 260px;">
                                        Response
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php foreach ($responses as $response): ?>

                                <tr>

                                    <td>
                                        <?= e($response['display_order']) ?>
                                    </td>


                                    <td>

                                        <?= e($response['question_text']) ?>

                                        <?php if ($response['is_required']): ?>

                                            <span class="text-danger">
                                                *
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?php if ($response['question_type'] === 'rating'): ?>

                                            <?php

                                            $ratingLabel =
                                                $response['option_label']
                                                ?: $response['response_label_snapshot'];

                                            ?>

                                            <?php if ($ratingLabel): ?>

                                                <span class="badge bg-primary">
                                                    <?= e($ratingLabel) ?>
                                                </span>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    No rating selected
                                                </span>

                                            <?php endif; ?>


                                        <?php else: ?>

                                            <?php if (trim((string) $response['response_text']) !== ''): ?>

                                                <?= nl2br(e($response['response_text'])) ?>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    No text response
                                                </span>

                                            <?php endif; ?>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>


    <?php else: ?>

        <!-- =========================================================
             FILTERS
        ========================================================== -->

        <div class="card mb-4">

            <div class="card-header">

                <strong>
                    Filter Submissions
                </strong>

            </div>


            <div class="card-body">

                <form method="get">

                    <div class="row g-3 align-items-end">


                        <div class="col-md-4">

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


                        <div class="col-md-4">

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


                        <div class="col-md-2">

                            <label class="form-label">
                                Status
                            </label>

                            <select
                                name="status"
                                class="form-select"
                            >

                                <option value="">
                                    All
                                </option>

                                <?php foreach ($allowedStatuses as $allowedStatus): ?>

                                    <option
                                        value="<?= e($allowedStatus) ?>"
                                        <?= $status === $allowedStatus ? 'selected' : '' ?>
                                    >
                                        <?= e(ucfirst($allowedStatus)) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-2 d-flex gap-2">

                            <button
                                type="submit"
                                class="btn btn-primary flex-grow-1"
                            >
                                Filter
                            </button>

                            <a
                                href="<?= e(BASE_URL) ?>/admin/submissions.php"
                                class="btn btn-outline-secondary"
                            >
                                Clear
                            </a>

                        </div>

                    </div>

                </form>

            </div>

        </div>


        <!-- =========================================================
             SUBMISSION LIST
        ========================================================== -->

        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">

                <strong>
                    Submissions
                </strong>

                <span class="text-muted">
                    Showing up to 200 records
                </span>

            </div>


            <div class="card-body p-0">

                <?php if (empty($submissions)): ?>

                    <div class="p-4 text-muted">
                        No feedback submissions found.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-dark table-hover mb-0 align-middle">

                            <thead>

                                <tr>

                                    <th>ID</th>
                                    <th>Type</th>
                                    <th>Form</th>
                                    <th>Submitter</th>
                                    <th>Course / Context</th>
                                    <th>Status</th>
                                    <th>Submitted At</th>
                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php foreach ($submissions as $row): ?>

                                <tr>

                                    <td>
                                        #<?= e($row['submission_id']) ?>
                                    </td>


                                    <td>

                                        <div>
                                            <?= e($row['feedback_type_name']) ?>
                                        </div>

                                        <small class="text-muted">
                                            <?= e($row['feedback_type_code']) ?>
                                        </small>

                                    </td>


                                    <td>

                                        <?= e($row['form_title']) ?>

                                        <?php if ($row['is_historical_import']): ?>

                                            <br>

                                            <span class="badge bg-info">
                                                Historical
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?= e($row['submitter_email']) ?>

                                        <br>

                                        <small class="text-muted">
                                            <?= e($row['submitter_role']) ?>
                                        </small>

                                    </td>


                                    <td>

                                        <?php if (!empty($row['course_code'])): ?>

                                            <strong>
                                                <?= e($row['course_code']) ?>
                                            </strong>

                                            <br>

                                            <small>
                                                <?= e($row['course_name']) ?>
                                            </small>


                                        <?php elseif (!empty($row['department_code'])): ?>

                                            <?= e($row['department_code']) ?>

                                            <?php if (!empty($row['section_code'])): ?>

                                                —
                                                <?= e($row['section_code']) ?>

                                            <?php endif; ?>


                                        <?php else: ?>

                                            <span class="text-muted">
                                                General
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?php

                                        $badgeClass = 'secondary';

                                        if ($row['submission_status'] === 'submitted') {
                                            $badgeClass = 'success';
                                        } elseif ($row['submission_status'] === 'invalid') {
                                            $badgeClass = 'danger';
                                        } elseif ($row['submission_status'] === 'withdrawn') {
                                            $badgeClass = 'warning';
                                        }

                                        ?>

                                        <span class="badge bg-<?= e($badgeClass) ?>">
                                            <?= e(ucfirst($row['submission_status'])) ?>
                                        </span>

                                    </td>


                                    <td>
                                        <?= e($row['submitted_at']) ?>
                                    </td>


                                    <td>

                                        <a
                                            href="<?= e(BASE_URL) ?>/admin/submissions.php?view=<?= e($row['submission_id']) ?>"
                                            class="btn btn-sm btn-primary"
                                        >
                                            View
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

    <?php endif; ?>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>

