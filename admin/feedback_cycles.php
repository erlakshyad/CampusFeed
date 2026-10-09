<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$flash = getFlash();
$editCycle = null;

$allowedStatuses = [
    'draft',
    'scheduled',
    'open',
    'closed',
    'archived'
];

$allowedCycleTypes = [
    'odd_semester',
    'even_semester',
    'annual',
    'special'
];

/*
|--------------------------------------------------------------------------
| Handle POST actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/feedback_cycles.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Save cycle
    |--------------------------------------------------------------------------
    */
    if ($action === 'save_cycle') {

        $cycleId = (int) ($_POST['feedback_cycle_id'] ?? 0);
        $semesterId = (int) ($_POST['semester_id'] ?? 0);
        $cycleType = trim($_POST['cycle_type'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $status = trim($_POST['status'] ?? 'draft');
        $startAt = trim($_POST['start_at'] ?? '');
        $endAt = trim($_POST['end_at'] ?? '');

        $errors = [];

        /*
        |--------------------------------------------------------------------------
        | Basic validation
        |--------------------------------------------------------------------------
        */
        if ($semesterId <= 0) {
            $errors[] = 'Please select a semester.';
        }

        if (!in_array($cycleType, $allowedCycleTypes, true)) {
            $errors[] = 'Invalid cycle type.';
        }

        if ($name === '') {
            $errors[] = 'Cycle name is required.';
        } elseif (mb_strlen($name) > 150) {
            $errors[] = 'Cycle name must not exceed 150 characters.';
        }

        if (!in_array($status, $allowedStatuses, true)) {
            $errors[] = 'Invalid cycle status.';
        }

        if ($startAt === '') {
            $errors[] = 'Start date and time are required.';
        }

        if ($endAt === '') {
            $errors[] = 'End date and time are required.';
        }

        /*
        |--------------------------------------------------------------------------
        | Validate date/time order
        |--------------------------------------------------------------------------
        */
        if ($startAt !== '' && $endAt !== '') {

            $startTimestamp = strtotime($startAt);
            $endTimestamp = strtotime($endAt);

            if ($startTimestamp === false || $endTimestamp === false) {
                $errors[] = 'Invalid start or end date/time.';
            } elseif ($endTimestamp <= $startTimestamp) {
                $errors[] = 'End date/time must be later than start date/time.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Validate semester
        |--------------------------------------------------------------------------
        */
        if (!$errors || $semesterId > 0) {

            $stmt = $pdo->prepare("
                SELECT
                    s.semester_id,
                    s.semester_number,
                    s.start_date,
                    s.end_date,
                    ay.label AS academic_year_label
                FROM SEMESTERS s
                INNER JOIN ACADEMIC_YEARS ay
                    ON ay.academic_year_id = s.academic_year_id
                WHERE s.semester_id = ?
                LIMIT 1
            ");

            $stmt->execute([$semesterId]);

            if (!$stmt->fetch()) {
                $errors[] = 'Selected semester does not exist.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent duplicate active cycle for same semester/type
        |--------------------------------------------------------------------------
        */
        if (!$errors) {

            $stmt = $pdo->prepare("
                SELECT feedback_cycle_id
                FROM FEEDBACK_CYCLES
                WHERE semester_id = ?
                  AND cycle_type = ?
                  AND feedback_cycle_id <> ?
                LIMIT 1
            ");

            $stmt->execute([
                $semesterId,
                $cycleType,
                $cycleId
            ]);

            if ($stmt->fetch()) {
                $errors[] = 'A feedback cycle with this semester and cycle type already exists.';
            }
        }

        if ($errors) {

            setFlash('danger', implode(' ', $errors));

            if ($cycleId > 0) {
                redirect(
                    BASE_URL .
                    '/admin/feedback_cycles.php?edit=' .
                    $cycleId
                );
            }

            redirect(BASE_URL . '/admin/feedback_cycles.php');
        }

        /*
        |--------------------------------------------------------------------------
        | Save
        |--------------------------------------------------------------------------
        */
        try {

            if ($cycleId > 0) {

                $stmt = $pdo->prepare("
                    UPDATE FEEDBACK_CYCLES
                    SET
                        semester_id = ?,
                        cycle_type = ?,
                        name = ?,
                        status = ?,
                        start_at = ?,
                        end_at = ?
                    WHERE feedback_cycle_id = ?
                ");

                $stmt->execute([
                    $semesterId,
                    $cycleType,
                    $name,
                    $status,
                    $startAt,
                    $endAt,
                    $cycleId
                ]);

                setFlash(
                    'success',
                    'Feedback cycle updated successfully.'
                );

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO FEEDBACK_CYCLES
                    (
                        semester_id,
                        cycle_type,
                        name,
                        status,
                        start_at,
                        end_at,
                        created_by
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $semesterId,
                    $cycleType,
                    $name,
                    $status,
                    $startAt,
                    $endAt,
                    currentUser()['user_id']
                ]);

                setFlash(
                    'success',
                    'Feedback cycle created successfully.'
                );
            }

        } catch (PDOException $e) {

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                setFlash(
                    'danger',
                    'A feedback cycle with these details already exists.'
                );
            } else {
                setFlash(
                    'danger',
                    'Unable to save the feedback cycle.'
                );
            }
        }

        redirect(BASE_URL . '/admin/feedback_cycles.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle status
    |--------------------------------------------------------------------------
    */
    if ($action === 'change_status') {

        $cycleId = (int) ($_POST['feedback_cycle_id'] ?? 0);
        $newStatus = trim($_POST['new_status'] ?? '');

        if ($cycleId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {

            setFlash('danger', 'Invalid feedback cycle status request.');
            redirect(BASE_URL . '/admin/feedback_cycles.php');
        }

        $stmt = $pdo->prepare("
            SELECT feedback_cycle_id
            FROM FEEDBACK_CYCLES
            WHERE feedback_cycle_id = ?
            LIMIT 1
        ");

        $stmt->execute([$cycleId]);

        if (!$stmt->fetch()) {

            setFlash(
                'danger',
                'Feedback cycle not found.'
            );

            redirect(BASE_URL . '/admin/feedback_cycles.php');
        }

        $stmt = $pdo->prepare("
            UPDATE FEEDBACK_CYCLES
            SET status = ?
            WHERE feedback_cycle_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $cycleId
        ]);

        setFlash(
            'success',
            'Feedback cycle status changed to ' .
            $newStatus .
            '.'
        );

        redirect(BASE_URL . '/admin/feedback_cycles.php');
    }
}

/*
|--------------------------------------------------------------------------
| Load edit cycle
|--------------------------------------------------------------------------
*/
if (isset($_GET['edit'])) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $stmt = $pdo->prepare("
            SELECT
                feedback_cycle_id,
                semester_id,
                cycle_type,
                name,
                status,
                start_at,
                end_at
            FROM FEEDBACK_CYCLES
            WHERE feedback_cycle_id = ?
            LIMIT 1
        ");

        $stmt->execute([$editId]);

        $editCycle = $stmt->fetch();

        if (!$editCycle) {
            setFlash(
                'danger',
                'Feedback cycle not found.'
            );

            redirect(BASE_URL . '/admin/feedback_cycles.php');
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load semesters
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        s.semester_id,
        s.semester_number,
        s.start_date,
        s.end_date,
        ay.label AS academic_year_label
    FROM SEMESTERS s
    INNER JOIN ACADEMIC_YEARS ay
        ON ay.academic_year_id = s.academic_year_id
    ORDER BY
        s.start_date,
        s.semester_number
");

$semesters = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Load cycles
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        fc.feedback_cycle_id,
        fc.semester_id,
        fc.cycle_type,
        fc.name,
        fc.status,
        fc.start_at,
        fc.end_at,
        fc.created_at,
        s.semester_number,
        ay.label AS academic_year_label,
        u.email AS created_by_email
    FROM FEEDBACK_CYCLES fc
    INNER JOIN SEMESTERS s
        ON s.semester_id = fc.semester_id
    INNER JOIN ACADEMIC_YEARS ay
        ON ay.academic_year_id = s.academic_year_id
    INNER JOIN USERS u
        ON u.user_id = fc.created_by
    ORDER BY fc.start_at DESC, fc.feedback_cycle_id DESC
");

$cycles = $stmt->fetchAll();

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
        Feedback Cycles - <?= e(APP_NAME) ?>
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

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">

    <div class="container-fluid">

        <a
            class="navbar-brand"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?>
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

<div class="container-fluid px-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                Feedback Cycles
            </h2>

            <p class="text-muted mb-0">
                Manage academic feedback collection periods.
            </p>

        </div>

        <?php if ($editCycle): ?>

            <a
                href="<?= BASE_URL ?>/admin/feedback_cycles.php"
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


    <!-- ================================================================
         Add / Edit Cycle
         ================================================================ -->

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">

                <?= $editCycle
                    ? 'Edit Feedback Cycle'
                    : 'Add Feedback Cycle' ?>

            </h5>

        </div>

        <div class="card-body">

            <form method="post">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="save_cycle"
                >

                <?php if ($editCycle): ?>

                    <input
                        type="hidden"
                        name="feedback_cycle_id"
                        value="<?= (int) $editCycle['feedback_cycle_id'] ?>"
                    >

                <?php endif; ?>


                <div class="row g-3">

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

                            <?php foreach ($semesters as $semester): ?>

                                <option
                                    value="<?= (int) $semester['semester_id'] ?>"
                                    <?= (
                                        $editCycle &&
                                        (int) $editCycle['semester_id'] ===
                                        (int) $semester['semester_id']
                                    ) ? 'selected' : '' ?>
                                >

                                    <?= e($semester['academic_year_label']) ?>
                                    -
                                    Semester
                                    <?= (int) $semester['semester_number'] ?>

                                    (
                                    <?= e($semester['start_date']) ?>
                                    to
                                    <?= e($semester['end_date']) ?>
                                    )

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Cycle Type
                        </label>

                        <select
                            name="cycle_type"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Type
                            </option>

                            <?php foreach ($allowedCycleTypes as $type): ?>

                                <option
                                    value="<?= e($type) ?>"
                                    <?= (
                                        $editCycle &&
                                        $editCycle['cycle_type'] === $type
                                    ) ? 'selected' : '' ?>
                                >

                                    <?= e(
                                        ucwords(
                                            str_replace('_', ' ', $type)
                                        )
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Status
                        </label>

                        <select
                            name="status"
                            class="form-select"
                            required
                        >

                            <?php foreach ($allowedStatuses as $status): ?>

                                <option
                                    value="<?= e($status) ?>"
                                    <?= (
                                        $editCycle &&
                                        $editCycle['status'] === $status
                                    ) ||
                                    (!$editCycle && $status === 'draft')
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e(
                                        ucfirst($status)
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-12">

                        <label class="form-label">
                            Cycle Name
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            maxlength="150"
                            required
                            value="<?= $editCycle
                                ? e($editCycle['name'])
                                : '' ?>"
                            placeholder="Example: 2026-27 Semester 5 Feedback Cycle"
                        >

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Start Date & Time
                        </label>

                        <input
                            type="datetime-local"
                            name="start_at"
                            class="form-control"
                            required
                            value="<?=
                                $editCycle
                                    ? e(
                                        date(
                                            'Y-m-d\TH:i',
                                            strtotime(
                                                $editCycle['start_at']
                                            )
                                        )
                                    )
                                    : ''
                            ?>"
                        >

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            End Date & Time
                        </label>

                        <input
                            type="datetime-local"
                            name="end_at"
                            class="form-control"
                            required
                            value="<?=
                                $editCycle
                                    ? e(
                                        date(
                                            'Y-m-d\TH:i',
                                            strtotime(
                                                $editCycle['end_at']
                                            )
                                        )
                                    )
                                    : ''
                            ?>"
                        >

                    </div>

                </div>


                <div class="mt-4">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        <?= $editCycle
                            ? 'Update Feedback Cycle'
                            : 'Create Feedback Cycle' ?>

                    </button>

                    <?php if ($editCycle): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/feedback_cycles.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <!-- ================================================================
         Existing Cycles
         ================================================================ -->

    <div class="card shadow-sm">

        <div class="card-header">

            <h5 class="mb-0">
                Existing Feedback Cycles
            </h5>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-dark table-hover align-middle mb-0">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Academic Year</th>

                            <th>Semester</th>

                            <th>Type</th>

                            <th>Name</th>

                            <th>Period</th>

                            <th>Status</th>

                            <th>Created By</th>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!$cycles): ?>

                        <tr>

                            <td
                                colspan="9"
                                class="text-center text-muted py-4"
                            >
                                No feedback cycles found.
                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($cycles as $cycle): ?>

                            <tr>

                                <td>
                                    <?= (int) $cycle['feedback_cycle_id'] ?>
                                </td>

                                <td>
                                    <?= e($cycle['academic_year_label']) ?>
                                </td>

                                <td>
                                    Semester
                                    <?= (int) $cycle['semester_number'] ?>
                                </td>

                                <td>

                                    <?= e(
                                        ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $cycle['cycle_type']
                                            )
                                        )
                                    ) ?>

                                </td>

                                <td>

                                    <strong>
                                        <?= e($cycle['name']) ?>
                                    </strong>

                                </td>

                                <td>

                                    <?= e($cycle['start_at']) ?>

                                    <br>

                                    <span class="text-muted">
                                        to
                                    </span>

                                    <br>

                                    <?= e($cycle['end_at']) ?>

                                </td>

                                <td>

                                    <?php

                                    $badgeClass = match ($cycle['status']) {
                                        'draft' => 'bg-secondary',
                                        'scheduled' => 'bg-info text-dark',
                                        'open' => 'bg-success',
                                        'closed' => 'bg-warning text-dark',
                                        'archived' => 'bg-dark',
                                        default => 'bg-secondary'
                                    };

                                    ?>

                                    <span
                                        class="badge <?= $badgeClass ?>"
                                    >
                                        <?= e(
                                            ucfirst(
                                                $cycle['status']
                                            )
                                        ) ?>
                                    </span>

                                </td>

                                <td>
                                    <?= e($cycle['created_by_email']) ?>
                                </td>

                                <td>

                                    <div class="d-flex gap-2 flex-wrap">

                                        <a
                                            href="<?= BASE_URL ?>/admin/feedback_cycles.php?edit=<?= (int) $cycle['feedback_cycle_id'] ?>"
                                            class="btn btn-sm btn-primary"
                                        >
                                            Edit
                                        </a>


                                        <form method="post">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="change_status"
                                            >

                                            <input
                                                type="hidden"
                                                name="feedback_cycle_id"
                                                value="<?= (int) $cycle['feedback_cycle_id'] ?>"
                                            >

                                            <?php if ($cycle['status'] === 'draft'): ?>

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="scheduled"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-info"
                                                >
                                                    Schedule
                                                </button>

                                            <?php elseif ($cycle['status'] === 'scheduled'): ?>

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="open"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-success"
                                                >
                                                    Open
                                                </button>

                                            <?php elseif ($cycle['status'] === 'open'): ?>

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="closed"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-warning"
                                                >
                                                    Close
                                                </button>

                                            <?php elseif ($cycle['status'] === 'closed'): ?>

                                                <input
                                                    type="hidden"
                                                    name="new_status"
                                                    value="archived"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-secondary"
                                                >
                                                    Archive
                                                </button>

                                            <?php endif; ?>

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


