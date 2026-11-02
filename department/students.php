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

// Handle status toggle if requested
if (isset($_GET['toggle_id'])) {
    $studentUserId = (int)$_GET['toggle_id'];
    $statusStmt = $pdo->prepare("SELECT status FROM USERS WHERE user_id = ? AND department_id = ? AND role = 'student'");
    $statusStmt->execute([$studentUserId, $departmentId]);
    $currentStatus = $statusStmt->fetchColumn();

    if ($currentStatus) {
        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';
        $upd = $pdo->prepare("UPDATE USERS SET status = ? WHERE user_id = ?");
        $upd->execute([$newStatus, $studentUserId]);
    }
    header('Location: ' . BASE_URL . '/department/students.php');
    exit;
}

// Fetch students for this department
$studentsStmt = $pdo->prepare("
    SELECT u.user_id, u.email, u.status, s.full_name, s.enrollment_no 
    FROM USERS u 
    JOIN STUDENTS s ON u.user_id = s.user_id 
    WHERE u.department_id = ? AND u.role = 'student'
    ORDER BY s.full_name ASC
");
$studentsStmt->execute([$departmentId]);
$students = $studentsStmt->fetchAll();
$totalStudents = count($students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Students Roster - <?= e(APP_NAME) ?></title>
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
        .badge-code {
            background: rgba(0, 0, 0, 0.40);
            border: 1px solid rgba(255, 255, 255, 0.20);
            padding: 4px 8px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 11px;
            color: #ffffff;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg admin-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-white fw-bold" href="dashboard.php">
            <?= e(APP_NAME) ?> <span class="text-white-50">| <?= e($dept['department_code']) ?></span>
        </a>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
    </div>
</nav>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-white fw-bold mb-1">Department Students Roster</h2>
            <p class="text-white-50 mb-0">Manage student accounts enrolled under <?= e($dept['department_name']) ?>.</p>
        </div>
        <div>
            <span class="badge bg-secondary text-white p-2 px-3 fw-bold" style="font-size: 13px; border-radius: 10px;">Total Students: <?= $totalStudents ?></span>
        </div>
    </div>

    <!-- Students Table Card -->
    <div class="card">
        <div class="card-header">Enrolled Students</div>
        <div class="card-body p-0">
            <table class="table table-dark table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 6%;">#</th>
                        <th style="width: 25%;">Student Name</th>
                        <th style="width: 20%;">Student ID Code</th>
                        <th style="width: 30%;">Email Address</th>
                        <th style="width: 10%;">Status</th>
                        <th class="text-end pe-3" style="width: 9%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$students): ?>
                        <tr><td colspan="6" class="text-center text-white-50 py-4">No student records found for this department.</td></tr>
                    <?php else: foreach ($students as $idx => $stu): ?>
                        <tr>
                            <td class="ps-3 text-white-50"><?= $idx + 1 ?></td>
                            <td class="fw-bold"><?= e($stu['full_name']) ?></td>
                            <td><span class="badge-code"><?= e($stu['enrollment_no']) ?></span></td>
                            <td class="text-white-50"><?= e($stu['email']) ?></td>
                            <td>
                                <span class="badge bg-<?= $stu['status'] === 'active' ? 'success' : 'secondary' ?> text-white">
                                    <?= ucfirst($stu['status']) ?>
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                <a href="students.php?toggle_id=<?= $stu['user_id'] ?>" class="btn btn-warning btn-sm fw-bold text-dark px-3" style="font-size: 11px;">
                                    <?= $stu['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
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