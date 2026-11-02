<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$user = requireDepartmentIncharge();
$departmentId = (int) $user['department_id'];

// Fetch department info
$deptStmt = $pdo->prepare("SELECT department_code, department_name FROM DEPARTMENTS WHERE department_id = ?");
$deptStmt->execute([$departmentId]);
$dept = $deptStmt->fetch();

// Fetch feedback forms and department submission counts
$formsStmt = $pdo->prepare("
    SELECT 
        ff.feedback_form_id,
        ff.title,
        ff.version_number,
        ff.status,
        ft.name AS feedback_type_name,
        (
            SELECT COUNT(DISTINCT fs.submission_id)
            FROM FEEDBACK_SUBMISSIONS fs
            JOIN FEEDBACK_FORM_ACTIVATIONS ffa ON fs.activation_id = ffa.activation_id
            WHERE ffa.feedback_form_id = ff.feedback_form_id 
              AND fs.department_id = ? 
              AND fs.submission_status = 'submitted'
        ) AS dept_submissions
    FROM FEEDBACK_FORMS ff
    JOIN FEEDBACK_TYPES ft ON ff.feedback_type_id = ft.feedback_type_id
    ORDER BY ff.feedback_form_id DESC
");
$formsStmt->execute([$departmentId]);
$forms = $formsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Reports - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/campusfeed.css">
    <style>
        html, body { min-height: 100%; }
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.48), rgba(0, 0, 0, 0.58)),
                        url("../assets/campus-background.jpg") center center / cover fixed no-repeat !important;
            color: #ffffff !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-navbar {
            background: rgba(0, 0, 0, 0.35) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
        }
        .card {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.22) !important;
            color: #ffffff !important;
        }
        .card-header {
            background: rgba(255, 255, 255, 0.06) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
            color: #ffc107 !important;
            font-weight: 700;
            border-top-left-radius: 18px !important;
            border-top-right-radius: 18px !important;
        }
        .table.table-dark {
            --bs-table-bg: transparent !important;
            --bs-table-hover-bg: rgba(255, 193, 7, 0.08) !important;
            --bs-table-color: #ffffff !important;
            color: #ffffff !important;
        }
        .table.table-dark th { color: #ffc107 !important; border-bottom: 1px solid rgba(255, 255, 255, 0.20); background: transparent !important; }
        .table.table-dark td { border-color: rgba(255, 255, 255, 0.10); background: transparent !important; }
        .badge-ver {
            background: rgba(0, 0, 0, 0.40);
            border: 1px solid rgba(255, 255, 255, 0.20);
            padding: 3px 6px;
            border-radius: 5px;
            font-size: 10px;
            color: #ffffff;
            margin-left: 6px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg admin-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-white fw-bold" href="dashboard.php">
            <?= e(APP_NAME) ?> <span class="text-white-50">| <?= e($dept['department_code']) ?> HOD</span>
        </a>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
    </div>
</nav>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="text-white fw-bold mb-1"><?= e($dept['department_name']) ?> Feedback Reports</h2>
        <p class="text-white-50 mb-0">Review department survey responses and generate signed institutional reports matching root admin standards.</p>
    </div>

    <!-- Reports Table Card -->
    <div class="card">
        <div class="card-header">Available Survey Reports</div>
        <div class="card-body p-0">
            <table class="table table-dark table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 40%;">Form Title</th>
                        <th style="width: 25%;">Type</th>
                        <th style="width: 15%;">Status</th>
                        <th class="text-center" style="width: 12%;">Department Submissions</th>
                        <th class="text-end pe-3" style="width: 8%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$forms): ?>
                        <tr><td colspan="5" class="text-center text-white-50 py-4">No survey forms available.</td></tr>
                    <?php else: foreach ($forms as $f): ?>
                        <tr>
                            <td class="ps-3 fw-bold">
                                <?= e($f['title']) ?>
                                <span class="badge-ver">v<?= (int)$f['version_number'] ?></span>
                            </td>
                            <td class="text-white-50"><?= e($f['feedback_type_name']) ?></td>
                            <td>
                                <span class="badge bg-<?= strtolower($f['status']) === 'published' ? 'success' : 'secondary' ?> text-white">
                                    <?= ucfirst($f['status']) ?>
                                </span>
                            </td>
                            <td class="text-center fw-bold"><?= (int)$f['dept_submissions'] ?></td>
                            <td class="text-end pe-3">
                                <a href="../reports/form_report.php?form_id=<?= $f['feedback_form_id'] ?>&dept_id=<?= $departmentId ?>" class="btn btn-warning btn-sm fw-bold text-dark px-3" style="font-size: 11px;">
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