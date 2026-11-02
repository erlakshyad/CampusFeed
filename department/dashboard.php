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

// Fetch counts for quick stats
$coursesCount = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE department_id = ?");
$coursesCount->execute([$departmentId]);
$totalCourses = $coursesCount->fetchColumn();

$studentsCount = $pdo->prepare("SELECT COUNT(*) FROM USERS WHERE department_id = ? AND role = 'student'");
$studentsCount->execute([$departmentId]);
$totalStudents = $studentsCount->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HOD Portal - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/campusfeed.css">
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
            background: rgba(0, 0, 0, 0.35) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
        }
        .dashboard-hero {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.22) !important;
        }
        .feature-card {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.22) !important;
            transition: transform 0.2s ease, background 0.2s ease;
        }
        .feature-card:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            transform: translateY(-3px);
            border-color: rgba(255, 255, 255, 0.30) !important;
        }
        /* Ensure all card titles and headings are clean white */
        .feature-card h4 {
            color: #ffffff !important;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg admin-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-white fw-bold" href="#">
            <?= e(APP_NAME) ?> <span class="text-white-50">| HOD Portal (<?= e($dept['department_code'] ?? 'CM') ?>)</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50 small">Logged in as: <strong class="text-white"><?= e($user['email']) ?></strong></span>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <!-- Hero Banner -->
    <div class="dashboard-hero p-5 mb-4 shadow-sm">
        <h1 class="text-white fw-bold display-6 mb-2"><?= e($dept['department_name'] ?? 'Department') ?></h1>
        <p class="text-white-50 lead mb-0">Welcome to your administrative control center. Manage your curriculum, semester course assignments, student roster, and official 5-tier audit reports.</p>
    </div>

    <!-- 4 Feature Cards Grid -->
    <div class="row g-4">
        <!-- Courses Card -->
        <div class="col-md-3">
            <div class="card feature-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <h4 class="fw-bold mb-2">Courses</h4>
                    <p class="text-white-50 small mb-3">Manage department course codes, titles, and active statuses.</p>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="badge bg-secondary text-white"><?= $totalCourses ?> Registered</span>
                    <a href="courses.php" class="btn btn-warning btn-sm fw-bold text-dark">Manage</a>
                </div>
            </div>
        </div>

        <!-- Offerings Card -->
        <div class="col-md-3">
            <div class="card feature-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <h4 class="fw-bold mb-2">Offerings</h4>
                    <p class="text-white-50 small mb-3">Assign and schedule department courses to active academic semesters.</p>
                </div>
                <div class="d-flex justify-content-end align-items-center mt-3">
                    <a href="offerings.php" class="btn btn-warning btn-sm fw-bold text-dark">Schedule</a>
                </div>
            </div>
        </div>

        <!-- Students Card -->
        <div class="col-md-3">
            <div class="card feature-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <h4 class="fw-bold mb-2">Students</h4>
                    <p class="text-white-50 small mb-3">View registered student roster and enrollment profiles.</p>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="badge bg-secondary text-white"><?= $totalStudents ?> Enrolled</span>
                    <a href="students.php" class="btn btn-warning btn-sm fw-bold text-dark">View Roster</a>
                </div>
            </div>
        </div>

        <!-- Reports Card -->
        <div class="col-md-3">
            <div class="card feature-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <h4 class="fw-bold mb-2">Reports</h4>
                    <p class="text-white-50 small mb-3">Review survey submissions and generate 5-tier signed PDF reports.</p>
                </div>
                <div class="d-flex justify-content-end align-items-center mt-3">
                    <a href="reports.php" class="btn btn-warning btn-sm fw-bold text-dark">Open Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>