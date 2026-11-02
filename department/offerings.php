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

// Handle Form Submission for Adding an Offering
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseId = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
    $semesterId = isset($_POST['semester_id']) ? (int)$_POST['semester_id'] : 0;

    if ($courseId > 0 && $semesterId > 0) {
        try {
            $ins = $pdo->prepare("INSERT INTO COURSE_OFFERINGS (course_id, semester_id, is_active) VALUES (?, ?, 1)");
            $ins->execute([$courseId, $semesterId]);
            $message = "Course offering scheduled successfully!";
        } catch (PDOException $e) {
            $error = "Offering already exists or invalid entry.";
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Fetch active courses for this department
$coursesStmt = $pdo->prepare("SELECT course_id, course_code, course_name FROM COURSES WHERE department_id = ? AND is_active = 1");
$coursesStmt->execute([$departmentId]);
$courses = $coursesStmt->fetchAll();

// Fetch semesters
$semesters = $pdo->query("SELECT * FROM SEMESTERS ORDER BY semester_number ASC")->fetchAll();

// Fetch existing offerings for this department
$offeringsStmt = $pdo->prepare("
    SELECT co.course_offering_id, c.course_code, c.course_name, s.name AS semester_name, co.is_active
    FROM COURSE_OFFERINGS co
    JOIN COURSES c ON co.course_id = c.course_id
    JOIN SEMESTERS s ON co.semester_id = s.semester_id
    WHERE c.department_id = ?
    ORDER BY co.course_offering_id DESC
");
$offeringsStmt->execute([$departmentId]);
$offerings = $offeringsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Offerings - <?= e(APP_NAME) ?></title>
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
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.12) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            border-radius: 10px !important;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.20) !important;
            color: #ffffff !important;
            border-color: #ffc107 !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.20) !important;
        }
        .form-select option { background: #1e293b; color: #ffffff; }
        .table.table-dark {
            --bs-table-bg: transparent !important;
            --bs-table-hover-bg: rgba(255, 193, 7, 0.08) !important;
            --bs-table-color: #ffffff !important;
            color: #ffffff !important;
        }
        .table.table-dark th { color: #ffc107 !important; border-bottom: 1px solid rgba(255, 255, 255, 0.20); background: transparent !important; }
        .table.table-dark td { border-color: rgba(255, 255, 255, 0.10); background: transparent !important; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg admin-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-white fw-bold" href="dashboard.php">
            <?= e(APP_NAME) ?> <span class="text-white-50">| HOD Portal (<?= e($dept['department_code']) ?>)</span>
        </a>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
    </div>
</nav>

<div class="container py-4">
    <h2 class="text-white fw-bold mb-1">Semester Course Offerings</h2>
    <p class="text-white-50 mb-4">Schedule and assign department courses to active academic semesters.</p>

    <?php if ($message): ?>
        <div class="alert alert-success bg-success text-white border-0"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger bg-danger text-white border-0"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Schedule New Offering Form -->
    <div class="card mb-4">
        <div class="card-header">Schedule New Course Offering</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-white fw-semibold">Select Course</label>
                    <select name="course_id" class="form-select" required>
                        <option value="">Choose course...</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['course_id'] ?>"><?= e($c['course_code']) ?> - <?= e($c['course_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white fw-semibold">Academic Semester</label>
                    <select name="semester_id" class="form-select" required>
                        <option value="">Choose semester...</option>
                        <?php foreach ($semesters as $sem): ?>
                            <option value="<?= $sem['semester_id'] ?>"><?= e($sem['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-warning w-100 fw-bold text-dark">Schedule</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Offerings Table -->
    <div class="card">
        <div class="card-header">Scheduled Offerings List</div>
        <div class="card-body p-0">
            <table class="table table-dark table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3">Course Code</th>
                        <th>Course Name</th>
                        <th>Semester</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$offerings): ?>
                        <tr><td colspan="4" class="text-center text-white-50 py-4">No course offerings scheduled yet.</td></tr>
                    <?php else: foreach ($offerings as $off): ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= e($off['course_code']) ?></td>
                            <td><?= e($off['course_name']) ?></td>
                            <td><?= e($off['semester_name']) ?></td>
                            <td class="text-center">
                                <span class="badge bg-success text-white">Active</span>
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