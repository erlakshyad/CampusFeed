<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$editOffering = null;

/*
 * Load an offering when the admin clicks Edit.
 */
if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = $pdo->prepare("
            SELECT
                course_offering_id,
                course_id,
                semester_id,
                is_active
            FROM COURSE_OFFERINGS
            WHERE course_offering_id = ?
            LIMIT 1
        ");

        $stmt->execute([$editId]);
        $editOffering = $stmt->fetch();

        if (!$editOffering) {
            setFlash('danger', 'Course offering not found.');
            redirect(BASE_URL . '/admin/course_offerings.php');
        }
    }
}

/*
 * Handle form submissions.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/course_offerings.php');
    }

    $action = $_POST['action'] ?? '';

    $courseId = filter_var(
        $_POST['course_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $semesterId = filter_var(
        $_POST['semester_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $offeringId = filter_var(
        $_POST['course_offering_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    /*
     * Add / update validation.
     */
    if ($action === 'add' || $action === 'update') {

        if (!$courseId || !$semesterId) {
            setFlash(
                'danger',
                'Please select a course and semester.'
            );

            redirect(BASE_URL . '/admin/course_offerings.php');
        }

        /*
         * Verify course exists.
         */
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
        $course = $stmt->fetch();

        if (!$course) {
            setFlash('danger', 'Selected course does not exist.');
            redirect(BASE_URL . '/admin/course_offerings.php');
        }

        /*
         * Verify semester exists.
         */
        $stmt = $pdo->prepare("
            SELECT
                semester_id,
                academic_year_id,
                semester_number
            FROM SEMESTERS
            WHERE semester_id = ?
            LIMIT 1
        ");

        $stmt->execute([$semesterId]);
        $semester = $stmt->fetch();

        if (!$semester) {
            setFlash('danger', 'Selected semester does not exist.');
            redirect(BASE_URL . '/admin/course_offerings.php');
        }
    }

    /*
     * ADD
     */
    if ($action === 'add') {

        /*
         * The database also enforces this with
         * UNIQUE(course_id, semester_id).
         */
        $stmt = $pdo->prepare("
            SELECT course_offering_id
            FROM COURSE_OFFERINGS
            WHERE course_id = ?
              AND semester_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $courseId,
            $semesterId
        ]);

        if ($stmt->fetch()) {

            setFlash(
                'danger',
                'This course is already assigned to the selected semester.'
            );

            redirect(BASE_URL . '/admin/course_offerings.php');
        }

        try {

            $stmt = $pdo->prepare("
                INSERT INTO COURSE_OFFERINGS
                    (
                        course_id,
                        semester_id,
                        is_active
                    )
                VALUES
                    (?, ?, 1)
            ");

            $stmt->execute([
                $courseId,
                $semesterId
            ]);

            setFlash(
                'success',
                'Course offering added successfully.'
            );

        } catch (PDOException $e) {

            setFlash(
                'danger',
                'Unable to add course offering.'
            );
        }

        redirect(BASE_URL . '/admin/course_offerings.php');
    }

    /*
     * UPDATE
     */
    if ($action === 'update') {

        if (!$offeringId) {

            setFlash(
                'danger',
                'Invalid course offering.'
            );

            redirect(BASE_URL . '/admin/course_offerings.php');
        }

        /*
         * Prevent changing the offering to a
         * course + semester combination that already exists.
         */
        $stmt = $pdo->prepare("
            SELECT course_offering_id
            FROM COURSE_OFFERINGS
            WHERE course_id = ?
              AND semester_id = ?
              AND course_offering_id <> ?
            LIMIT 1
        ");

        $stmt->execute([
            $courseId,
            $semesterId,
            $offeringId
        ]);

        if ($stmt->fetch()) {

            setFlash(
                'danger',
                'This course is already assigned to the selected semester.'
            );

            redirect(
                BASE_URL .
                '/admin/course_offerings.php?edit=' .
                $offeringId
            );
        }

        try {

            $stmt = $pdo->prepare("
                UPDATE COURSE_OFFERINGS
                SET
                    course_id = ?,
                    semester_id = ?
                WHERE course_offering_id = ?
            ");

            $stmt->execute([
                $courseId,
                $semesterId,
                $offeringId
            ]);

            setFlash(
                'success',
                'Course offering updated successfully.'
            );

        } catch (PDOException $e) {

            setFlash(
                'danger',
                'Unable to update course offering.'
            );
        }

        redirect(BASE_URL . '/admin/course_offerings.php');
    }

    /*
     * ACTIVATE / DEACTIVATE
     */
    if ($action === 'toggle_status') {

        if (!$offeringId) {

            setFlash(
                'danger',
                'Invalid course offering.'
            );

            redirect(BASE_URL . '/admin/course_offerings.php');
        }

        $stmt = $pdo->prepare("
            SELECT is_active
            FROM COURSE_OFFERINGS
            WHERE course_offering_id = ?
            LIMIT 1
        ");

        $stmt->execute([$offeringId]);
        $offering = $stmt->fetch();

        if (!$offering) {

            setFlash(
                'danger',
                'Course offering not found.'
            );

            redirect(BASE_URL . '/admin/course_offerings.php');
        }

        $newStatus =
            ((int) $offering['is_active'] === 1)
                ? 0
                : 1;

        $stmt = $pdo->prepare("
            UPDATE COURSE_OFFERINGS
            SET is_active = ?
            WHERE course_offering_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $offeringId
        ]);

        setFlash(
            'success',
            $newStatus
                ? 'Course offering activated.'
                : 'Course offering deactivated.'
        );

        redirect(BASE_URL . '/admin/course_offerings.php');
    }
}

/*
 * Active courses.
 */
$courses = $pdo->query("
    SELECT
        c.course_id,
        c.course_code,
        c.course_name,
        d.department_code
    FROM COURSES c
    INNER JOIN DEPARTMENTS d
        ON d.department_id = c.department_id
    WHERE c.is_active = 1
      AND d.is_active = 1
    ORDER BY
        d.department_code,
        c.course_code
")->fetchAll();

/*
 * Available semesters.
 */
$semesters = $pdo->query("
    SELECT
        s.semester_id,
        s.semester_number,
        ay.label AS academic_year_label
    FROM SEMESTERS s
    INNER JOIN ACADEMIC_YEARS ay
        ON ay.academic_year_id = s.academic_year_id
    ORDER BY
        s.academic_year_id DESC,
        s.semester_number
")->fetchAll();

/*
 * Existing course offerings.
 */
$offerings = $pdo->query("
    SELECT
        co.course_offering_id,
        co.course_id,
        co.semester_id,
        co.is_active,
        co.created_at,

        c.course_code,
        c.course_name,

        d.department_code,
        d.department_name,

        sem.semester_number,

        ay.label AS academic_year_label

    FROM COURSE_OFFERINGS co

    INNER JOIN COURSES c
        ON c.course_id = co.course_id

    INNER JOIN DEPARTMENTS d
        ON d.department_id = c.department_id

    INNER JOIN SEMESTERS sem
        ON sem.semester_id = co.semester_id

    INNER JOIN ACADEMIC_YEARS ay
        ON ay.academic_year_id = sem.academic_year_id

    ORDER BY
        ay.academic_year_id DESC,
        sem.semester_number,
        d.department_code,
        c.course_code
")->fetchAll();

$flash = getFlash();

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
        <?= $editOffering
            ? 'Edit Course Offering'
            : 'Course Offerings'
        ?>
        - <?= e(APP_NAME) ?>
    </title>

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

        <div class="d-flex gap-2">

            <a
                href="<?= BASE_URL ?>/admin/dashboard.php"
                class="btn btn-outline-light btn-sm"
            >
                Dashboard
            </a>

            <a
                href="<?= BASE_URL ?>/logout.php"
                class="btn btn-outline-danger btn-sm"
            >
                Logout
            </a>

        </div>

    </div>

</nav>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                <?= $editOffering
                    ? 'Edit Course Offering'
                    : 'Course Offerings'
                ?>
            </h2>

            <p class="text-muted mb-0">
                Assign courses to semesters for each department.
                Sections automatically follow their department's curriculum.
            </p>

        </div>

        <?php if ($editOffering): ?>

            <a
                href="<?= BASE_URL ?>/admin/course_offerings.php"
                class="btn btn-secondary"
            >
                Cancel Edit
            </a>

        <?php endif; ?>

    </div>

    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>

    <!-- Add / Edit Form -->

    <div class="card mb-4">

        <div class="card-body">

            <h5 class="card-title mb-3">

                <?= $editOffering
                    ? 'Update Course Offering'
                    : 'Add Course Offering'
                ?>

            </h5>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="<?= $editOffering
                        ? 'update'
                        : 'add'
                    ?>"
                >

                <?php if ($editOffering): ?>

                    <input
                        type="hidden"
                        name="course_offering_id"
                        value="<?= e(
                            $editOffering['course_offering_id']
                        ) ?>"
                    >

                <?php endif; ?>

                <div class="row g-3">

                    <!-- Course -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Course
                        </label>

                        <select
                            name="course_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Course
                            </option>

                            <?php foreach ($courses as $course): ?>

                                <option
                                    value="<?= e(
                                        $course['course_id']
                                    ) ?>"
                                    <?= (
                                        $editOffering
                                        && (int)
                                            $editOffering['course_id']
                                            === (int)
                                            $course['course_id']
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >

                                    <?= e(
                                        $course['course_code']
                                    ) ?>

                                    -

                                    <?= e(
                                        $course['course_name']
                                    ) ?>

                                    (
                                    <?= e(
                                        $course['department_code']
                                    ) ?>
                                    )

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Semester -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Semester
                        </label>

                        <select
                            name="semester_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Semester
                            </option>

                            <?php foreach (
                                $semesters
                                as $semester
                            ): ?>

                                <option
                                    value="<?= e(
                                        $semester['semester_id']
                                    ) ?>"
                                    <?= (
                                        $editOffering
                                        && (int)
                                            $editOffering['semester_id']
                                            === (int)
                                            $semester['semester_id']
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >

                                    <?= e(
                                        $semester['academic_year_label']
                                    ) ?>

                                    -

                                    Semester
                                    <?= e(
                                        $semester['semester_number']
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="mt-3">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <?= $editOffering
                            ? 'Update Offering'
                            : 'Add Offering'
                        ?>
                    </button>

                    <?php if ($editOffering): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/course_offerings.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>

    <!-- Existing Offerings -->

    <div class="card">

        <div class="card-body">

            <div
                class="d-flex justify-content-between align-items-center mb-3"
            >

                <h5 class="card-title mb-0">
                    Existing Course Offerings
                </h5>

                <span class="badge bg-secondary">
                    <?= count($offerings) ?> total
                </span>

            </div>

            <div class="table-responsive">

                <table
                    class="table table-dark table-bordered table-hover align-middle"
                >

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Course</th>
                            <th>Department</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$offerings): ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted"
                                >
                                    No course offerings found.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $offerings
                                as $offering
                            ): ?>

                                <tr>

                                    <td>
                                        <?= e(
                                            $offering[
                                                'course_offering_id'
                                            ]
                                        ) ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= e(
                                                $offering['course_code']
                                            ) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= e(
                                                $offering['course_name']
                                            ) ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= e(
                                            $offering['department_code']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e(
                                            $offering[
                                                'academic_year_label'
                                            ]
                                        ) ?>
                                    </td>

                                    <td>
                                        Semester
                                        <?= e(
                                            $offering[
                                                'semester_number'
                                            ]
                                        ) ?>
                                    </td>

                                    <td>

                                        <?php if (
                                            (int)
                                            $offering['is_active']
                                            === 1
                                        ): ?>

                                            <span
                                                class="badge bg-success"
                                            >
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="badge bg-secondary"
                                            >
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="d-flex gap-1">

                                            <a
                                                href="<?= BASE_URL ?>/admin/course_offerings.php?edit=<?= e(
                                                    $offering[
                                                        'course_offering_id'
                                                    ]
                                                ) ?>"
                                                class="btn btn-sm btn-warning"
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
                                                    value="<?= e(
                                                        csrfToken()
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="course_offering_id"
                                                    value="<?= e(
                                                        $offering[
                                                            'course_offering_id'
                                                        ]
                                                    ) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm <?= (
                                                        (int)
                                                        $offering[
                                                            'is_active'
                                                        ] === 1
                                                    )
                                                        ? 'btn-outline-danger'
                                                        : 'btn-outline-success'
                                                    ?>"
                                                >

                                                    <?= (
                                                        (int)
                                                        $offering[
                                                            'is_active'
                                                        ] === 1
                                                    )
                                                        ? 'Deactivate'
                                                        : 'Activate'
                                                    ?>

                                                </button>

                                            </form>

                                        </div>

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


