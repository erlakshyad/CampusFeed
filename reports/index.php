<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$forms = $pdo->query("
    SELECT 
        ff.feedback_form_id,
        ff.title,
        ff.version_number,
        ff.status,
        ft.name AS feedback_type_name,
        COUNT(DISTINCT fs.submission_id) AS total_submissions
    FROM FEEDBACK_FORMS ff
    JOIN FEEDBACK_TYPES ft ON ff.feedback_type_id = ft.feedback_type_id
    LEFT JOIN FEEDBACK_FORM_ACTIVATIONS ffa ON ffa.feedback_form_id = ff.feedback_form_id
    LEFT JOIN FEEDBACK_SUBMISSIONS fs ON fs.activation_id = ffa.activation_id
    GROUP BY ff.feedback_form_id, ff.title, ff.version_number, ff.status, ft.name
    ORDER BY ff.feedback_form_id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Institutional Feedback Reports - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/campusfeed.css">
    <style>body { background: #0f172a; color: #e5e7eb; }</style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= BASE_URL ?>/admin/dashboard.php"><?= e(APP_NAME) ?> | Root Admin</a>
        <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
    </div>
</nav>

<div class="container py-4">
    <h2>Institutional Feedback Reports</h2>
    <p class="text-muted">Review college-wide survey metrics, analytics, and generate exportable official reports.</p>

    <div class="card bg-dark border-secondary">
        <div class="card-header text-white">Available Survey Forms</div>
        <div class="card-body p-0">
            <table class="table table-dark table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Form Title</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="text-center">Total Submissions</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$forms): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No forms found.</td></tr>
                    <?php else: foreach ($forms as $f): ?>
                        <tr>
                            <td class="ps-3">
                                <strong><?= e($f['title']) ?></strong> 
                                <span class="badge bg-secondary ms-1">v<?= $f['version_number'] ?></span>
                            </td>
                            <td><?= e($f['feedback_type_name']) ?></td>
                            <td>
                                <span class="badge bg-<?= $f['status'] === 'open' ? 'success' : 'info' ?>">
                                    <?= e(ucfirst($f['status'])) ?>
                                </span>
                            </td>
                            <td class="text-center fw-bold text-info"><?= $f['total_submissions'] ?></td>
                            <td class="text-end pe-3">
                                <a href="<?= BASE_URL ?>/reports/form_report.php?form_id=<?= $f['feedback_form_id'] ?>" 
                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                   View Report
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>