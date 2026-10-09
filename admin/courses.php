<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$errors = [];
$editCourse = null;

/*
|--------------------------------------------------------------------------
| Handle Add / Update
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token. Please try again.';
    } else {

        $action = $_POST['action'] ?? '';

        if ($action === 'save') {

            $courseId = (int) ($_POST['course_id'] ?? 0);
            $courseCode = strtoupper(trim($_POST['course_code'] ?? ''));
            $courseName = trim($_POST['course_name'] ?? '');
            $departmentId = (int) ($_POST['department_id'] ?? 0);

            // Basic validation
            if ($courseCode === '') {
                $errors[] = 'Course code is required.';
            } elseif (!preg_match('/^[A-Z0-9_-]+$/', $courseCode)) {
                $errors[] = 'Course code may contain only letters, numbers, hyphen and underscore.';
            }

            if ($courseName === '') {
                $errors[] = 'Course name is required.';
            }

            if ($departmentId <= 0) {
                $errors[] = 'Please select a department.';
            }

            // Verify department
            if (!$errors) {
                $stmt = $pdo->prepare("
                    SELECT department_id
                    FROM DEPARTMENTS
                    WHERE department_id = ?
                      AND is_active = 1
                    LIMIT 1
                ");
                $stmt->execute([$departmentId]);

                if (!$stmt->fetch()) {
                    $errors[] = 'Selected department does not exist or is inactive.';
                }
            }

            // Check duplicate course code
            if (!$errors) {
                $stmt = $pdo->prepare("
                    SELECT course_id
                    FROM COURSES
                    WHERE course_code = ?
                      AND course_id <> ?
                    LIMIT 1
                ");
                $stmt->execute([$courseCode, $courseId]);

                if ($stmt->fetch()) {
                    $errors[] = 'A course with this course code already exists.';
                }
            }

            // Insert / update
            if (!$errors) {

                if ($courseId > 0) {

                    $stmt = $pdo->prepare("
                        UPDATE COURSES
                        SET course_code = ?,
                            course_name = ?,
                            department_id = ?
                        WHERE course_id = ?
                    ");

                    $stmt->execute([
                        $courseCode,
                        $courseName,
                        $departmentId,
                        $courseId
                    ]);

                    setFlash('success', 'Course updated successfully.');

                } else {

                    $stmt = $pdo->prepare("
                        INSERT INTO COURSES
                            (course_code, course_name, department_id, is_active)
                        VALUES
                            (?, ?, ?, 1)
                    ");

                    $stmt->execute([
                        $courseCode,
                        $courseName,
                        $departmentId
                    ]);

                    setFlash('success', 'Course added successfully.');
                }

                redirect(BASE_URL . '/admin/courses.php');
            }

            // Preserve entered values if validation fails
            $editCourse = [
                'course_id' => $courseId,
                'course_code' => $courseCode,
                'course_name' => $courseName,
                'department_id' => $departmentId
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Activate / Deactivate
        |--------------------------------------------------------------------------
        */
        elseif ($action === 'toggle_status') {

            $courseId = (int) ($_POST['course_id'] ?? 0);

            if ($courseId <= 0) {
                $errors[] = 'Invalid course.';
            } else {

                $stmt = $pdo->prepare("
                    SELECT is_active
                    FROM COURSES
                    WHERE course_id = ?
                    LIMIT 1
                ");
                $stmt->execute([$courseId]);

                $course = $stmt->fetch();

                if (!$course) {
                    $errors[] = 'Course not found.';
                } else {

                    $newStatus = $course['is_active'] ? 0 : 1;

                    $stmt = $pdo->prepare("
                        UPDATE COURSES
                        SET is_active = ?
                        WHERE course_id = ?
                    ");

                    $stmt->execute([$newStatus, $courseId]);

                    setFlash(
                        'success',
                        $newStatus
                            ? 'Course activated successfully.'
                            : 'Course deactivated successfully.'
                    );

                    redirect(BASE_URL . '/admin/courses.php');
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Edit Course
|--------------------------------------------------------------------------
*/
if (isset($_GET['edit'])) {

    $courseId = (int) $_GET['edit'];

    if ($courseId > 0) {

        $stmt = $pdo->prepare("
            SELECT
                course_id,
                course_code,
                course_name,
                department_id,
                is_active
            FROM COURSES
            WHERE course_id = ?
            LIMIT 1
        ");

        $stmt->execute([$courseId]);

        $editCourse = $stmt->fetch();


        if (!$editCourse) {
            setFlash('danger', 'Course not found.');
            redirect(BASE_URL . '/admin/courses.php');
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load active departments
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        department_id,
        department_code,
        department_name
    FROM DEPARTMENTS
    WHERE is_active = 1
    ORDER BY department_name
");

$departments = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Load courses
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        c.course_id,
        c.course_code,
        c.course_name,
        c.department_id,
        c.is_active,
        d.department_code,
        d.department_name
    FROM COURSES c
    LEFT JOIN DEPARTMENTS d
        ON d.department_id = c.department_id
    ORDER BY d.department_name, c.course_code
");

$courses = $stmt->fetchAll();

$flash = getFlash();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Courses - <?= e(APP_NAME) ?></title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/campusfeed.css"
    >
</head>

<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">

        <a
            class="navbar-brand"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            CampusFeed Admin
        </a>

        <a
            class="btn btn-outline-light btn-sm"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            Dashboard
        </a>

    </div>
</nav>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Courses</h2>
            <p class="text-muted mb-0">
                Manage courses and their departments.
            </p>
        </div>

        <a
            href="<?= BASE_URL ?>/admin/courses.php"
            class="btn btn-secondary"
        >
            Clear
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>


    <!-- Add / Edit Course -->
    <div class="card mb-4">

        <div class="card-header">
            <?= $editCourse ? 'Edit Course' : 'Add Course' ?>
        </div>

        <div class="card-body">

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="save"
                >

                <input
                    type="hidden"
                    name="course_id"
                    value="<?= e($editCourse['course_id'] ?? 0) ?>"
                >

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label">
                            Course Code
                        </label>

                        <input
                            type="text"
                            name="course_code"
                            class="form-control"
                            maxlength="50"
                            placeholder="Example: CM4504"
                            value="<?= e($editCourse['course_code'] ?? '') ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Course Name
                        </label>

                        <input
                            type="text"
                            name="course_name"
                            class="form-control"
                            maxlength="200"
                            placeholder="Example: Computer Security"
                            value="<?= e($editCourse['course_name'] ?? '') ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Department
                        </label>

                        <select
                            name="department_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Department
                            </option>

                            <?php foreach ($departments as $department): ?>

                                <option
                                    value="<?= e($department['department_id']) ?>"
                                    <?= (
                                        (int) ($editCourse['department_id'] ?? 0)
                                        === (int) $department['department_id']
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= e($department['department_code']) ?>
                                    -
                                    <?= e($department['department_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            <?= $editCourse ? 'Update Course' : 'Add Course' ?>
                        </button>

                        <?php if ($editCourse): ?>

                            <a
                                href="<?= BASE_URL ?>/admin/courses.php"
                                class="btn btn-secondary"
                            >
                                Cancel Edit
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </form>

        </div>
    </div>


    <!-- Course List -->
    <div class="card">

        <div class="card-header">
            Existing Courses
        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-dark table-hover mb-0">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!$courses): ?>

                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No courses found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($courses as $course): ?>

                            <tr>

                                <td>
                                    <?= e($course['course_id']) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= e($course['course_code']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($course['course_name']) ?>
                                </td>

                                <td>
                                    <?= e($course['department_code']) ?>
                                    -
                                    <?= e($course['department_name']) ?>
                                </td>

                                <td>

                                    <?php if ($course['is_active']): ?>

                                        <span class="badge bg-success">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <a
                                        href="<?= BASE_URL ?>/admin/courses.php?edit=<?= e($course['course_id']) ?>"
                                        class="btn btn-sm btn-primary"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        class="d-inline"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="toggle_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="course_id"
                                            value="<?= e($course['course_id']) ?>"
                                        >

                                        <?php if ($course['is_active']): ?>

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-warning"
                                            >
                                                Deactivate
                                            </button>

                                        <?php else: ?>

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-success"
                                            >
                                                Activate
                                            </button>

                                        <?php endif; ?>

                                    </form>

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

</body>
</html>


