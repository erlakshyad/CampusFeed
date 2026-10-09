<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

/*
|--------------------------------------------------------------------------
| Handle form submissions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | Verify CSRF token
    |--------------------------------------------------------------------------
    */
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/sections.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Add / Update section
    |--------------------------------------------------------------------------
    */
    if ($action === 'save') {

        $sectionId = filter_input(
            INPUT_POST,
            'section_id',
            FILTER_VALIDATE_INT
        );

        $departmentId = filter_input(
            INPUT_POST,
            'department_id',
            FILTER_VALIDATE_INT
        );

        $sectionCode = trim($_POST['section_code'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | Required fields
        |--------------------------------------------------------------------------
        */
        if (!$departmentId || $sectionCode === '') {

            setFlash(
                'danger',
                'Department and section code are required.'
            );

            redirect(
                BASE_URL . '/admin/sections.php' .
                ($sectionId ? '?edit=' . $sectionId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Normalize section code
        |--------------------------------------------------------------------------
        */
        $sectionCode = strtoupper($sectionCode);

        /*
        |--------------------------------------------------------------------------
        | Validate section code
        |
        | Examples:
        | A
        | B
        | C
        | A1
        |--------------------------------------------------------------------------
        */
        if (!preg_match('/^[A-Z0-9_-]+$/', $sectionCode)) {

            setFlash(
                'danger',
                'Section code may contain only letters, numbers, hyphens and underscores.'
            );

            redirect(
                BASE_URL . '/admin/sections.php' .
                ($sectionId ? '?edit=' . $sectionId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Verify department exists and is active
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT
                department_id,
                department_name,
                is_active
            FROM DEPARTMENTS
            WHERE department_id = ?
            LIMIT 1
        ");

        $stmt->execute([$departmentId]);

        $department = $stmt->fetch();

        if (!$department) {

            setFlash(
                'danger',
                'Selected department does not exist.'
            );

            redirect(
                BASE_URL . '/admin/sections.php' .
                ($sectionId ? '?edit=' . $sectionId : '')
            );
        }

        if ((int) $department['is_active'] !== 1) {

            setFlash(
                'danger',
                'Sections cannot be assigned to an inactive department.'
            );

            redirect(
                BASE_URL . '/admin/sections.php' .
                ($sectionId ? '?edit=' . $sectionId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Check duplicate section code inside department
        |--------------------------------------------------------------------------
        */
        $duplicateSql = "
            SELECT section_id
            FROM SECTIONS
            WHERE department_id = ?
              AND section_code = ?
        ";

        $duplicateParams = [
            $departmentId,
            $sectionCode
        ];

        if ($sectionId) {

            $duplicateSql .= "
                AND section_id <> ?
            ";

            $duplicateParams[] = $sectionId;
        }

        $stmt = $pdo->prepare($duplicateSql);
        $stmt->execute($duplicateParams);

        if ($stmt->fetch()) {

            setFlash(
                'danger',
                'This section code already exists in the selected department.'
            );

            redirect(
                BASE_URL . '/admin/sections.php' .
                ($sectionId ? '?edit=' . $sectionId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Update existing section
        |--------------------------------------------------------------------------
        */
        if ($sectionId) {

            $stmt = $pdo->prepare("
                UPDATE SECTIONS
                SET
                    department_id = ?,
                    section_code = ?
                WHERE section_id = ?
            ");

            $stmt->execute([
                $departmentId,
                $sectionCode,
                $sectionId
            ]);

            setFlash(
                'success',
                'Section updated successfully.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Insert new section
        |--------------------------------------------------------------------------
        */
        else {

            $stmt = $pdo->prepare("
                INSERT INTO SECTIONS
                (
                    department_id,
                    section_code,
                    is_active
                )
                VALUES
                (
                    ?,
                    ?,
                    1
                )
            ");

            $stmt->execute([
                $departmentId,
                $sectionCode
            ]);

            setFlash(
                'success',
                'Section added successfully.'
            );
        }

        redirect(BASE_URL . '/admin/sections.php');
    }


    /*
    |--------------------------------------------------------------------------
    | Activate / Deactivate section
    |--------------------------------------------------------------------------
    */
    if ($action === 'toggle') {

        $sectionId = filter_input(
            INPUT_POST,
            'section_id',
            FILTER_VALIDATE_INT
        );

        if (!$sectionId) {

            setFlash(
                'danger',
                'Invalid section.'
            );

            redirect(BASE_URL . '/admin/sections.php');
        }

        /*
        |--------------------------------------------------------------------------
        | Get current section
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT
                section_id,
                section_code,
                is_active
            FROM SECTIONS
            WHERE section_id = ?
            LIMIT 1
        ");

        $stmt->execute([$sectionId]);

        $section = $stmt->fetch();

        if (!$section) {

            setFlash(
                'danger',
                'Section not found.'
            );

            redirect(BASE_URL . '/admin/sections.php');
        }

        $newStatus =
            ((int) $section['is_active'] === 1)
            ? 0
            : 1;

        /*
        |--------------------------------------------------------------------------
        | Change status
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            UPDATE SECTIONS
            SET is_active = ?
            WHERE section_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $sectionId
        ]);

        $statusText =
            $newStatus
            ? 'activated'
            : 'deactivated';

        setFlash(
            'success',
            'Section ' . $statusText . ' successfully.'
        );

        redirect(BASE_URL . '/admin/sections.php');
    }
}


/*
|--------------------------------------------------------------------------
| Load section for editing
|--------------------------------------------------------------------------
*/
$editId = filter_input(
    INPUT_GET,
    'edit',
    FILTER_VALIDATE_INT
);

$editing = null;

if ($editId) {

    $stmt = $pdo->prepare("
        SELECT
            section_id,
            department_id,
            section_code,
            is_active
        FROM SECTIONS
        WHERE section_id = ?
        LIMIT 1
    ");

    $stmt->execute([$editId]);

    $editing = $stmt->fetch();

    if (!$editing) {

        setFlash(
            'danger',
            'Section not found.'
        );

        redirect(BASE_URL . '/admin/sections.php');
    }
}


/*
|--------------------------------------------------------------------------
| Fetch active departments for dropdown
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        department_id,
        department_code,
        department_name
    FROM DEPARTMENTS
    WHERE is_active = 1
    ORDER BY department_name ASC
");

$departments = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Fetch all sections
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        s.section_id,
        s.department_id,
        s.section_code,
        s.is_active,
        s.created_at,
        d.department_code,
        d.department_name
    FROM SECTIONS s
    INNER JOIN DEPARTMENTS d
        ON d.department_id = s.department_id
    ORDER BY
        d.department_name ASC,
        s.section_code ASC
");

$sections = $stmt->fetchAll();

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
        Sections - <?= e(APP_NAME) ?>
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

<nav class="navbar navbar-dark bg-dark border-bottom">

    <div class="container">

        <a
            class="navbar-brand fw-bold"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?>
        </a>


        <div class="d-flex align-items-center gap-3">

            <span class="text-light small">
                <?= e(currentUser()['email']) ?>
            </span>

            <a
                href="<?= BASE_URL ?>/logout.php"
                class="btn btn-outline-light btn-sm"
            >
                Logout
            </a>

        </div>

    </div>

</nav>


<main class="container py-4">


    <!--
    |--------------------------------------------------------------------------
    | Page heading
    |--------------------------------------------------------------------------
    -->

    <div class="mb-4">

        <h1 class="h3 mb-1">
            Sections
        </h1>

        <p class="text-muted mb-0">
            Manage sections belonging to departments.
        </p>

    </div>


    <!--
    |--------------------------------------------------------------------------
    | Flash message
    |--------------------------------------------------------------------------
    -->

    <?php if ($flash): ?>

        <div
            class="alert alert-<?= e($flash['type']) ?>"
            role="alert"
        >
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>


    <!--
    |--------------------------------------------------------------------------
    | Add / Edit section
    |--------------------------------------------------------------------------
    -->

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h2 class="h5 mb-3">

                <?= $editing
                    ? 'Edit Section'
                    : 'Add Section'
                ?>

            </h2>


            <?php if (!$departments): ?>

                <div class="alert alert-warning">

                    No active departments are available.

                    Please create or activate a department first.

                </div>

            <?php else: ?>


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


                    <?php if ($editing): ?>

                        <input
                            type="hidden"
                            name="section_id"
                            value="<?= e($editing['section_id']) ?>"
                        >

                    <?php endif; ?>


                    <div class="row g-3">


                        <!-- Department -->

                        <div class="col-md-6">

                            <label
                                for="department_id"
                                class="form-label"
                            >
                                Department
                            </label>

                            <select
                                id="department_id"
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
                                            isset($editing['department_id']) &&
                                            (int) $editing['department_id'] ===
                                            (int) $department['department_id']
                                        )
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >

                                        <?= e($department['department_code']) ?>
                                        -
                                        <?= e($department['department_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- Section code -->

                        <div class="col-md-6">

                            <label
                                for="section_code"
                                class="form-label"
                            >
                                Section Code
                            </label>

                            <input
                                type="text"
                                id="section_code"
                                name="section_code"
                                class="form-control"
                                maxlength="20"
                                placeholder="Example: A"
                                value="<?= e($editing['section_code'] ?? '') ?>"
                                required
                            >

                            <div class="form-text">
                                Example: A, B, C
                            </div>

                        </div>

                    </div>


                    <div class="mt-3 d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            <?= $editing
                                ? 'Update Section'
                                : 'Add Section'
                            ?>
                        </button>


                        <?php if ($editing): ?>

                            <a
                                href="<?= BASE_URL ?>/admin/sections.php"
                                class="btn btn-secondary"
                            >
                                Cancel
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>


    <!--
    |--------------------------------------------------------------------------
    | Existing sections
    |--------------------------------------------------------------------------
    -->

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h2 class="h5 mb-0">
                    Existing Sections
                </h2>

                <span class="badge bg-secondary">
                    <?= count($sections) ?> records
                </span>

            </div>


            <?php if (!$sections): ?>

                <div class="alert alert-info mb-0">
                    No sections have been added yet.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-dark table-hover align-middle mb-0">

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Department</th>

                                <th>Section</th>

                                <th>Status</th>

                                <th>Created</th>

                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php foreach ($sections as $section): ?>

                            <tr>

                                <td>
                                    <?= e($section['section_id']) ?>
                                </td>


                                <td>

                                    <span class="fw-semibold">
                                        <?= e($section['department_code']) ?>
                                    </span>

                                    <br>

                                    <small class="text-muted">
                                        <?= e($section['department_name']) ?>
                                    </small>

                                </td>


                                <td class="fw-semibold">
                                    <?= e($section['section_code']) ?>
                                </td>


                                <td>

                                    <?php if ((int) $section['is_active'] === 1): ?>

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
                                    <?= e($section['created_at']) ?>
                                </td>


                                <td>

                                    <div class="d-flex gap-2">


                                        <!-- Edit -->

                                        <a
                                            href="<?= BASE_URL ?>/admin/sections.php?edit=<?= e($section['section_id']) ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Edit
                                        </a>


                                        <!-- Activate / Deactivate -->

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
                                                value="toggle"
                                            >

                                            <input
                                                type="hidden"
                                                name="section_id"
                                                value="<?= e($section['section_id']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-sm <?= (int) $section['is_active'] === 1
                                                    ? 'btn-outline-warning'
                                                    : 'btn-outline-success'
                                                ?>"
                                            >
                                                <?= (int) $section['is_active'] === 1
                                                    ? 'Deactivate'
                                                    : 'Activate'
                                                ?>
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

</body>

</html>


