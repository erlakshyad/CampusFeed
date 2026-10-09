<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$editFacility = null;

/*
 * Load facility for editing.
 */
if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = $pdo->prepare("
            SELECT
                facility_id,
                facility_code,
                facility_name,
                is_active
            FROM FACILITIES
            WHERE facility_id = ?
            LIMIT 1
        ");

        $stmt->execute([$editId]);
        $editFacility = $stmt->fetch();

        if (!$editFacility) {

            setFlash(
                'danger',
                'Facility not found.'
            );

            redirect(BASE_URL . '/admin/facilities.php');
        }
    }
}

/*
 * Handle form submissions.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        setFlash(
            'danger',
            'Invalid security token. Please try again.'
        );

        redirect(BASE_URL . '/admin/facilities.php');
    }

    $action = $_POST['action'] ?? '';

    /*
     * ADD / UPDATE
     */
    if ($action === 'add' || $action === 'update') {

        $facilityCode = strtoupper(
            trim($_POST['facility_code'] ?? '')
        );

        $facilityName = trim(
            $_POST['facility_name'] ?? ''
        );

        $facilityId = filter_var(
            $_POST['facility_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        /*
         * Basic validation.
         */
        if ($facilityCode === '' || $facilityName === '') {

            setFlash(
                'danger',
                'Facility code and facility name are required.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php' .
                ($action === 'update' && $facilityId
                    ? '?edit=' . $facilityId
                    : '')
            );
        }

        /*
         * Facility code format.
         */
        if (!preg_match('/^[A-Z0-9_-]+$/', $facilityCode)) {

            setFlash(
                'danger',
                'Facility code may contain only letters, numbers, hyphens and underscores.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php' .
                ($action === 'update' && $facilityId
                    ? '?edit=' . $facilityId
                    : '')
            );
        }

        /*
         * Keep facility names reasonably sized.
         */
        if (mb_strlen($facilityName) > 150) {

            setFlash(
                'danger',
                'Facility name must not exceed 150 characters.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php' .
                ($action === 'update' && $facilityId
                    ? '?edit=' . $facilityId
                    : '')
            );
        }

        /*
         * Check duplicate facility code.
         */
        $stmt = $pdo->prepare("
            SELECT facility_id
            FROM FACILITIES
            WHERE facility_code = ?
              AND (
                    ? IS NULL
                    OR facility_id <> ?
                  )
            LIMIT 1
        ");

        $stmt->execute([
            $facilityCode,
            $facilityId ?: null,
            $facilityId ?: null
        ]);

        if ($stmt->fetch()) {

            setFlash(
                'danger',
                'A facility with this code already exists.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php' .
                ($action === 'update' && $facilityId
                    ? '?edit=' . $facilityId
                    : '')
            );
        }

        /*
         * Check duplicate facility name.
         */
        $stmt = $pdo->prepare("
            SELECT facility_id
            FROM FACILITIES
            WHERE facility_name = ?
              AND (
                    ? IS NULL
                    OR facility_id <> ?
                  )
            LIMIT 1
        ");

        $stmt->execute([
            $facilityName,
            $facilityId ?: null,
            $facilityId ?: null
        ]);

        if ($stmt->fetch()) {

            setFlash(
                'danger',
                'A facility with this name already exists.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php' .
                ($action === 'update' && $facilityId
                    ? '?edit=' . $facilityId
                    : '')
            );
        }

        /*
         * ADD
         */
        if ($action === 'add') {

            try {

                $stmt = $pdo->prepare("
                    INSERT INTO FACILITIES
                        (
                            facility_code,
                            facility_name,
                            is_active
                        )
                    VALUES
                        (?, ?, 1)
                ");

                $stmt->execute([
                    $facilityCode,
                    $facilityName
                ]);

                setFlash(
                    'success',
                    'Facility added successfully.'
                );

            } catch (PDOException $e) {

                setFlash(
                    'danger',
                    'Unable to add facility.'
                );
            }

            redirect(
                BASE_URL .
                '/admin/facilities.php'
            );
        }

        /*
         * UPDATE
         */
        if ($action === 'update') {

            if (!$facilityId) {

                setFlash(
                    'danger',
                    'Invalid facility.'
                );

                redirect(
                    BASE_URL .
                    '/admin/facilities.php'
                );
            }

            try {

                $stmt = $pdo->prepare("
                    UPDATE FACILITIES
                    SET
                        facility_code = ?,
                        facility_name = ?
                    WHERE facility_id = ?
                ");

                $stmt->execute([
                    $facilityCode,
                    $facilityName,
                    $facilityId
                ]);

                setFlash(
                    'success',
                    'Facility updated successfully.'
                );

            } catch (PDOException $e) {

                setFlash(
                    'danger',
                    'Unable to update facility.'
                );
            }

            redirect(
                BASE_URL .
                '/admin/facilities.php'
            );
        }
    }

    /*
     * ACTIVATE / DEACTIVATE
     */
    if ($action === 'toggle_status') {

        $facilityId = filter_var(
            $_POST['facility_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$facilityId) {

            setFlash(
                'danger',
                'Invalid facility.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php'
            );
        }

        $stmt = $pdo->prepare("
            SELECT is_active
            FROM FACILITIES
            WHERE facility_id = ?
            LIMIT 1
        ");

        $stmt->execute([$facilityId]);
        $facility = $stmt->fetch();

        if (!$facility) {

            setFlash(
                'danger',
                'Facility not found.'
            );

            redirect(
                BASE_URL .
                '/admin/facilities.php'
            );
        }

        $newStatus =
            ((int) $facility['is_active'] === 1)
                ? 0
                : 1;

        $stmt = $pdo->prepare("
            UPDATE FACILITIES
            SET is_active = ?
            WHERE facility_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $facilityId
        ]);

        setFlash(
            'success',
            $newStatus
                ? 'Facility activated.'
                : 'Facility deactivated.'
        );

        redirect(
            BASE_URL .
            '/admin/facilities.php'
        );
    }
}

/*
 * Load all facilities.
 */
$facilities = $pdo->query("
    SELECT
        facility_id,
        facility_code,
        facility_name,
        is_active
    FROM FACILITIES
    ORDER BY facility_code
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
        <?= $editFacility
            ? 'Edit Facility'
            : 'Facilities'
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
                <?= $editFacility
                    ? 'Edit Facility'
                    : 'Facilities'
                ?>
            </h2>

            <p class="text-muted mb-0">
                Manage institute facilities used in facility feedback.
            </p>

        </div>

        <?php if ($editFacility): ?>

            <a
                href="<?= BASE_URL ?>/admin/facilities.php"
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

                <?= $editFacility
                    ? 'Update Facility'
                    : 'Add Facility'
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
                    value="<?= $editFacility
                        ? 'update'
                        : 'add'
                    ?>"
                >

                <?php if ($editFacility): ?>

                    <input
                        type="hidden"
                        name="facility_id"
                        value="<?= e(
                            $editFacility['facility_id']
                        ) ?>"
                    >

                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label">
                            Facility Code
                        </label>

                        <input
                            type="text"
                            name="facility_code"
                            class="form-control"
                            maxlength="50"
                            required
                            value="<?= e(
                                $editFacility['facility_code']
                                ?? ''
                            ) ?>"
                            placeholder="Example: LIBRARY"
                        >

                    </div>

                    <div class="col-md-8">

                        <label class="form-label">
                            Facility Name
                        </label>

                        <input
                            type="text"
                            name="facility_name"
                            class="form-control"
                            maxlength="150"
                            required
                            value="<?= e(
                                $editFacility['facility_name']
                                ?? ''
                            ) ?>"
                            placeholder="Example: Library"
                        >

                    </div>

                </div>

                <div class="mt-3">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <?= $editFacility
                            ? 'Update Facility'
                            : 'Add Facility'
                        ?>
                    </button>

                    <?php if ($editFacility): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/facilities.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>

    <!-- Existing Facilities -->

    <div class="card">

        <div class="card-body">

            <div
                class="d-flex justify-content-between align-items-center mb-3"
            >

                <h5 class="card-title mb-0">
                    Existing Facilities
                </h5>

                <span class="badge bg-secondary">
                    <?= count($facilities) ?> total
                </span>

            </div>

            <div class="table-responsive">

                <table
                    class="table table-dark table-bordered table-hover align-middle"
                >

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Code</th>
                            <th>Facility Name</th>
                            <th>Status</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$facilities): ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="text-center text-muted"
                                >
                                    No facilities found.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $facilities
                                as $facility
                            ): ?>

                                <tr>

                                    <td>
                                        <?= e(
                                            $facility['facility_id']
                                        ) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= e(
                                                $facility['facility_code']
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e(
                                            $facility['facility_name']
                                        ) ?>
                                    </td>

                                    <td>

                                        <?php if (
                                            (int)
                                            $facility['is_active']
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
                                                href="<?= BASE_URL ?>/admin/facilities.php?edit=<?= e(
                                                    $facility['facility_id']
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
                                                    name="facility_id"
                                                    value="<?= e(
                                                        $facility['facility_id']
                                                    ) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm <?= (
                                                        (int)
                                                        $facility[
                                                            'is_active'
                                                        ] === 1
                                                    )
                                                        ? 'btn-outline-danger'
                                                        : 'btn-outline-success'
                                                    ?>"
                                                >

                                                    <?= (
                                                        (int)
                                                        $facility[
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


