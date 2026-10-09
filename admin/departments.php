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
        redirect(BASE_URL . '/admin/departments.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Add / Update department
    |--------------------------------------------------------------------------
    */
    if ($action === 'save') {

        $departmentId = filter_input(
            INPUT_POST,
            'department_id',
            FILTER_VALIDATE_INT
        );

        $departmentCode = trim($_POST['department_code'] ?? '');
        $departmentName = trim($_POST['department_name'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | Basic validation
        |--------------------------------------------------------------------------
        */
        if ($departmentCode === '' || $departmentName === '') {

            setFlash(
                'danger',
                'Department code and department name are required.'
            );

            redirect(
                BASE_URL . '/admin/departments.php' .
                ($departmentId ? '?edit=' . $departmentId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Normalize department code
        |
        | Example:
        | cm -> CM
        |--------------------------------------------------------------------------
        */
        $departmentCode = strtoupper($departmentCode);

        /*
        |--------------------------------------------------------------------------
        | Validate department code
        |
        | Allows letters, numbers, hyphen and underscore.
        |--------------------------------------------------------------------------
        */
        if (!preg_match('/^[A-Z0-9_-]+$/', $departmentCode)) {

            setFlash(
                'danger',
                'Department code may contain only letters, numbers, hyphens and underscores.'
            );

            redirect(
                BASE_URL . '/admin/departments.php' .
                ($departmentId ? '?edit=' . $departmentId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Check duplicate department code
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT department_id
            FROM DEPARTMENTS
            WHERE department_code = ?
        ");

        $stmt->execute([$departmentCode]);

        $existingCode = $stmt->fetch();

        if (
            $existingCode &&
            (!$departmentId ||
             (int) $existingCode['department_id'] !== (int) $departmentId)
        ) {

            setFlash(
                'danger',
                'A department with this code already exists.'
            );

            redirect(
                BASE_URL . '/admin/departments.php' .
                ($departmentId ? '?edit=' . $departmentId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Check duplicate department name
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT department_id
            FROM DEPARTMENTS
            WHERE department_name = ?
        ");

        $stmt->execute([$departmentName]);

        $existingName = $stmt->fetch();

        if (
            $existingName &&
            (!$departmentId ||
             (int) $existingName['department_id'] !== (int) $departmentId)
        ) {

            setFlash(
                'danger',
                'A department with this name already exists.'
            );

            redirect(
                BASE_URL . '/admin/departments.php' .
                ($departmentId ? '?edit=' . $departmentId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Update existing department
        |--------------------------------------------------------------------------
        */
        if ($departmentId) {

            $stmt = $pdo->prepare("
                UPDATE DEPARTMENTS
                SET
                    department_code = ?,
                    department_name = ?
                WHERE department_id = ?
            ");

            $stmt->execute([
                $departmentCode,
                $departmentName,
                $departmentId
            ]);

            setFlash(
                'success',
                'Department updated successfully.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Insert new department
        |--------------------------------------------------------------------------
        */
        else {

            $stmt = $pdo->prepare("
                INSERT INTO DEPARTMENTS
                (
                    department_code,
                    department_name,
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
                $departmentCode,
                $departmentName
            ]);

            setFlash(
                'success',
                'Department added successfully.'
            );
        }

        redirect(BASE_URL . '/admin/departments.php');
    }


    /*
    |--------------------------------------------------------------------------
    | Activate / Deactivate department
    |--------------------------------------------------------------------------
    */
    if ($action === 'toggle') {

        $departmentId = filter_input(
            INPUT_POST,
            'department_id',
            FILTER_VALIDATE_INT
        );

        if (!$departmentId) {

            setFlash(
                'danger',
                'Invalid department.'
            );

            redirect(BASE_URL . '/admin/departments.php');
        }

        /*
        |--------------------------------------------------------------------------
        | Get current status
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
                'Department not found.'
            );

            redirect(BASE_URL . '/admin/departments.php');
        }

        $newStatus = ((int) $department['is_active'] === 1) ? 0 : 1;

        /*
        |--------------------------------------------------------------------------
        | Change status
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            UPDATE DEPARTMENTS
            SET is_active = ?
            WHERE department_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $departmentId
        ]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        setFlash(
            'success',
            'Department ' . $statusText . ' successfully.'
        );

        redirect(BASE_URL . '/admin/departments.php');
    }
}


/*
|--------------------------------------------------------------------------
| Load department for editing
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
            department_id,
            department_code,
            department_name,
            is_active
        FROM DEPARTMENTS
        WHERE department_id = ?
        LIMIT 1
    ");

    $stmt->execute([$editId]);

    $editing = $stmt->fetch();

    if (!$editing) {

        setFlash(
            'danger',
            'Department not found.'
        );

        redirect(BASE_URL . '/admin/departments.php');
    }
}


/*
|--------------------------------------------------------------------------
| Fetch all departments
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        department_id,
        department_code,
        department_name,
        is_active,
        created_at
    FROM DEPARTMENTS
    ORDER BY department_name ASC
");

$departments = $stmt->fetchAll();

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
        Departments - <?= e(APP_NAME) ?>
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

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h1 class="h3 mb-1">
                Departments
            </h1>

            <p class="text-muted mb-0">
                Manage departments used by CampusFeed.
            </p>

        </div>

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
    | Add / Edit department
    |--------------------------------------------------------------------------
    -->

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h2 class="h5 mb-3">

                <?= $editing
                    ? 'Edit Department'
                    : 'Add Department'
                ?>

            </h2>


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
                        name="department_id"
                        value="<?= e($editing['department_id']) ?>"
                    >

                <?php endif; ?>


                <div class="row g-3">


                    <!-- Department code -->

                    <div class="col-md-4">

                        <label
                            for="department_code"
                            class="form-label"
                        >
                            Department Code
                        </label>

                        <input
                            type="text"
                            id="department_code"
                            name="department_code"
                            class="form-control"
                            maxlength="30"
                            placeholder="Example: CM"
                            value="<?= e($editing['department_code'] ?? '') ?>"
                            required
                        >

                        <div class="form-text">
                            Example: CM, IT, CO
                        </div>

                    </div>


                    <!-- Department name -->

                    <div class="col-md-8">

                        <label
                            for="department_name"
                            class="form-label"
                        >
                            Department Name
                        </label>

                        <input
                            type="text"
                            id="department_name"
                            name="department_name"
                            class="form-control"
                            maxlength="150"
                            placeholder="Example: Computer Engineering"
                            value="<?= e($editing['department_name'] ?? '') ?>"
                            required
                        >

                    </div>

                </div>


                <div class="mt-3 d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <?= $editing
                            ? 'Update Department'
                            : 'Add Department'
                        ?>
                    </button>


                    <?php if ($editing): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/departments.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <!--
    |--------------------------------------------------------------------------
    | Existing departments
    |--------------------------------------------------------------------------
    -->

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h2 class="h5 mb-0">
                    Existing Departments
                </h2>

                <span class="badge bg-secondary">
                    <?= count($departments) ?> records
                </span>

            </div>


            <?php if (!$departments): ?>

                <div class="alert alert-info mb-0">
                    No departments have been added yet.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-dark table-hover align-middle mb-0">

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Code</th>

                                <th>Department Name</th>

                                <th>Status</th>

                                <th>Created</th>

                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php foreach ($departments as $department): ?>

                            <tr>

                                <td>
                                    <?= e($department['department_id']) ?>
                                </td>


                                <td class="fw-semibold">
                                    <?= e($department['department_code']) ?>
                                </td>


                                <td>
                                    <?= e($department['department_name']) ?>
                                </td>


                                <td>

                                    <?php if ((int) $department['is_active'] === 1): ?>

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
                                    <?= e($department['created_at']) ?>
                                </td>


                                <td>

                                    <div class="d-flex gap-2">

                                        <!-- Edit -->

                                        <a
                                            href="<?= BASE_URL ?>/admin/departments.php?edit=<?= e($department['department_id']) ?>"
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
                                                name="department_id"
                                                value="<?= e($department['department_id']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-sm <?= (int) $department['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                            >
                                                <?= (int) $department['is_active'] === 1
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


