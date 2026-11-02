<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$user = requireDepartmentIncharge();
$departmentId = (int) $user['department_id'];

$errors = [];
$editCourse = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $courseCode = strtoupper(trim($_POST['course_code'] ?? ''));
            $courseName = trim($_POST['course_name'] ?? '');

            if ($courseCode === '') $errors[] = 'Course code is required.';
            if ($courseName === '') $errors[] = 'Course name is required.';

            // Verify ownership if editing
            if ($courseId > 0) {
                $stmt = $pdo->prepare("SELECT course_id FROM COURSES WHERE course_id = ? AND department_id = ?");
                $stmt->execute([$courseId, $departmentId]);
                if (!$stmt->fetch()) $errors[] = 'Unauthorized access to this course.';
            }

            // Check duplicate code
            if (!$errors) {
                $stmt = $pdo->prepare("SELECT course_id FROM COURSES WHERE course_code = ? AND course_id <> ?");
                $stmt->execute([$courseCode, $courseId]);
                if ($stmt->fetch()) $errors[] = 'Course code already exists.';
            }

            if (!$errors) {
                if ($courseId > 0) {
                    $stmt = $pdo->prepare("UPDATE COURSES SET course_code = ?, course_name = ? WHERE course_id = ? AND department_id = ?");
                    $stmt->execute([$courseCode, $courseName, $courseId, $departmentId]);
                    setFlash('success', 'Course updated.');
                } else {
                    $stmt = $pdo->prepare("INSERT INTO COURSES (course_code, course_name, department_id, is_active) VALUES (?, ?, ?, 1)");
                    $stmt->execute([$courseCode, $courseName, $departmentId]);
                    setFlash('success', 'Course added to department.');
                }
                redirect(BASE_URL . '/department/courses.php');
            }
        } elseif ($action === 'toggle_status') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT is_active FROM COURSES WHERE course_id = ? AND department_id = ?");
            $stmt->execute([$courseId, $departmentId]);
            $course = $stmt->fetch();

            if ($course) {
                $newStatus = $course['is_active'] ? 0 : 1;
                $stmt = $pdo->prepare("UPDATE COURSES SET is_active = ? WHERE course_id = ? AND department_id = ?");
                $stmt->execute([$newStatus, $courseId, $departmentId]);
                setFlash('success', $newStatus ? 'Course activated.' : 'Course deactivated.');
                redirect(BASE_URL . '/department/courses.php');
            }
        } elseif ($action === 'delete') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT course_id FROM COURSES WHERE course_id = ? AND department_id = ?");
            $stmt->execute([$courseId, $departmentId]);
            
            if ($stmt->fetch()) {
                try {
                    $delStmt = $pdo->prepare("DELETE FROM COURSES WHERE course_id = ? AND department_id = ?");
                    $delStmt->execute([$courseId, $departmentId]);
                    setFlash('success', 'Course deleted permanently.');
                } catch (PDOException $e) {
                    setFlash('danger', 'Cannot delete this course because it is linked to offerings or student records. Use deactivation instead.');
                }
            } else {
                setFlash('danger', 'Unauthorized or course not found.');
            }
            redirect(BASE_URL . '/department/courses.php');
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT course_id, course_code, course_name FROM COURSES WHERE course_id = ? AND department_id = ?");
    $stmt->execute([(int)$_GET['edit'], $departmentId]);
    $editCourse = $stmt->fetch();
}

$stmt = $pdo->prepare("SELECT course_id, course_code, course_name, is_active FROM COURSES WHERE department_id = ? ORDER BY course_code ASC");
$stmt->execute([$departmentId]);
$courses = $stmt->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Courses - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/campusfeed.css">
    <style>body { background: #0f172a; color: #e5e7eb; }</style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= BASE_URL ?>/department/dashboard.php"><?= e(APP_NAME) ?> HOD</a>
        <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/department/dashboard.php">Dashboard</a>
    </div>
</nav>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Department Courses</h2>
        <a href="<?= BASE_URL ?>/department/courses.php" class="btn btn-secondary">Clear</a>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="card bg-dark border-secondary mb-4">
        <div class="card-header text-white"><?= $editCourse ? 'Edit Course' : 'Add Course' ?></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="course_id" value="<?= e($editCourse['course_id'] ?? 0) ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-light">Course Code</label>
                        <input type="text" name="course_code" class="form-control" value="<?= e($editCourse['course_code'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-light">Course Name</label>
                        <input type="text" name="course_name" class="form-control" value="<?= e($editCourse['course_name'] ?? '') ?>" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><?= $editCourse ? 'Update' : 'Add' ?></button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card bg-dark border-secondary">
        <div class="card-header text-white">Existing Courses</div>
        <div class="card-body p-0">
            <table class="table table-dark table-hover mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (!$courses): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No courses registered yet.</td></tr>
                    <?php else: foreach ($courses as $c): ?>
                        <tr>
                            <td><strong><?= e($c['course_code']) ?></strong></td>
                            <td><?= e($c['course_name']) ?></td>
                            <td><span class="badge bg-<?= $c['is_active'] ? 'success' : 'secondary' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="?edit=<?= $c['course_id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="course_id" value="<?= $c['course_id'] ?>">
                                        <button class="btn btn-sm <?= $c['is_active'] ? 'btn-warning' : 'btn-success' ?>"><?= $c['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Permanently delete this course?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="course_id" value="<?= $c['course_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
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