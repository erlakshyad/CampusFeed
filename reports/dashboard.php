<?php

// Load application configuration.
require_once __DIR__ . '/../config/app.php';

// Load database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions.
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only allow admin or iqac roles
requireRole(['admin', 'iqac']);

$user = currentUser();

try {
    // 1. Fetch system-wide metrics from official tables
    $totalSubmissions = (int)$pdo->query(
        'SELECT COUNT(*) FROM `FEEDBACK_SUBMISSIONS`'
    )->fetchColumn();

    $totalForms = (int)$pdo->query(
        'SELECT COUNT(*) FROM `FEEDBACK_FORMS`'
    )->fetchColumn();

    $activeActivations = (int)$pdo->query(
        'SELECT COUNT(*) FROM `FEEDBACK_FORM_ACTIVATIONS` WHERE is_active = 1'
    )->fetchColumn();

    $totalResponses = (int)$pdo->query(
        'SELECT COUNT(*) FROM `FEEDBACK_RESPONSES`'
    )->fetchColumn();

    // 2. Fetch all forms with feedback types and live submission counts
    $formsStmt =$pdo->query(
        'SELECT 
            ff.feedback_form_id,
            ff.title,
            ff.version_number,
            ff.status,
            ft.name AS feedback_type_name,
            ft.code AS feedback_type_code,
            COUNT(DISTINCT fs.submission_id) AS submission_count
        FROM `FEEDBACK_FORMS` ff
        JOIN `FEEDBACK_TYPES` ft ON ff.feedback_type_id = ft.feedback_type_id
        LEFT JOIN `FEEDBACK_FORM_ACTIVATIONS` ffa ON ffa.feedback_form_id = ff.feedback_form_id
        LEFT JOIN `FEEDBACK_SUBMISSIONS` fs ON fs.activation_id = ffa.activation_id
        GROUP BY ff.feedback_form_id, ff.title, ff.version_number, ff.status, ft.name, ft.code
        ORDER BY ff.feedback_form_id DESC'
    );
    $forms =$formsStmt->fetchAll();

} catch (PDOException $e) {
    http_response_code(500);
    die('Database query error: ' . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports Dashboard - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">
</head>
<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/admin/dashboard.php">
            <?= e(APP_NAME) ?> - Reports & Analytics
        </a>
        <div class="navbar-nav ms-auto d-flex flex-row gap-2">
            <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-outline-light btn-sm">Admin Dashboard</a>
            <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Analytics & Feedback Reports</h2>
            <p class="text-muted mb-0">Institutional aggregation and breakdown of recorded feedback.</p>
        </div>
    </div>

    <!-- METRICS OVERVIEW -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <span class="text-muted small text-uppercase fw-semibold">Total Forms</span>
                    <h3 class="fw-bold mb-0 text-primary mt-1"><?= $totalForms ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <span class="text-muted small text-uppercase fw-semibold">Active Windows</span>
                    <h3 class="fw-bold mb-0 text-success mt-1"><?= $activeActivations ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <span class="text-muted small text-uppercase fw-semibold">Total Submissions</span>
                    <h3 class="fw-bold mb-0 text-info mt-1"><?= $totalSubmissions ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <span class="text-muted small text-uppercase fw-semibold">Recorded Responses</span>
                    <h3 class="fw-bold mb-0 text-warning mt-1"><?= $totalResponses ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- FORMS BREAKDOWN TABLE -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Configured Feedback Surveys</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 8%;">ID</th>
                            <th style="width: 35%;">Form Title</th>
                            <th style="width: 20%;">Type</th>
                            <th style="width: 12%;">Status</th>
                            <th style="width: 12%;" class="text-center">Submissions</th>
                            <th style="width: 13%;" class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($forms)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No feedback forms created yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($forms as$form): ?>
                                <tr>
                                    <td class="fw-semibold">#<?= (int)$form['feedback_form_id'] ?></td>
                                    <td>
                                        <strong><?= e($form['title']) ?></strong>
                                        <span class="badge bg-light text-dark border ms-1">v<?= (int)$form['version_number'] ?></span>
                                    </td>
                                    <td><?= e($form['feedback_type_name']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $form['status'] === 'open' ? 'success' : ($form['status'] === 'published' ? 'info' : 'secondary') ?>">
                                            <?= e(ucfirst($form['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold"><?= (int)$form['submission_count'] ?></td>
                                    <td class="text-end pe-3">
                                        <a href="<?= e(BASE_URL) ?>/reports/form_report.php?form_id=<?= (int)$form['feedback_form_id'] ?>" class="btn btn-sm btn-outline-primary">
                                            View Report
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>