<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$flash = getFlash();
$editScheme = null;
$editValues = [];
$editScaleId = null;

/*
|--------------------------------------------------------------------------
| Handle POST actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/scoring_schemes.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Add / Update scoring scheme
    |--------------------------------------------------------------------------
    */
    if ($action === 'save_scheme') {

        $schemeId = (int) ($_POST['scoring_scheme_id'] ?? 0);
        $feedbackTypeId = (int) ($_POST['feedback_type_id'] ?? 0);
        $versionNumber = (int) ($_POST['version_number'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $effectiveFrom = trim($_POST['effective_from'] ?? '');
        $effectiveTo = trim($_POST['effective_to'] ?? '');
        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);

        $pointValues = $_POST['point_values'] ?? [];

        $errors = [];

        if ($feedbackTypeId <= 0) {
            $errors[] = 'Please select a feedback type.';
        }

        if ($versionNumber <= 0) {
            $errors[] = 'Version number must be greater than 0.';
        }

        if ($name === '') {
            $errors[] = 'Scheme name is required.';
        } elseif (mb_strlen($name) > 150) {
            $errors[] = 'Scheme name must not exceed 150 characters.';
        }

        if ($ratingScaleId <= 0) {
            $errors[] = 'Please select a rating scale.';
        }

        if ($effectiveFrom !== '' && $effectiveTo !== '' && $effectiveTo < $effectiveFrom) {
            $errors[] = 'Effective To date cannot be earlier than Effective From date.';
        }

        /*
        |--------------------------------------------------------------------------
        | Validate feedback type
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT feedback_type_id
            FROM FEEDBACK_TYPES
            WHERE feedback_type_id = ?
              AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$feedbackTypeId]);

        if (!$stmt->fetch()) {
            $errors[] = 'Selected feedback type is invalid or inactive.';
        }

        /*
        |--------------------------------------------------------------------------
        | Validate rating scale
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT rating_scale_id
            FROM RATING_SCALES
            WHERE rating_scale_id = ?
              AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$ratingScaleId]);

        if (!$stmt->fetch()) {
            $errors[] = 'Selected rating scale is invalid or inactive.';
        }

        /*
        |--------------------------------------------------------------------------
        | Load active options belonging to selected scale
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT option_id, option_label, display_order
            FROM RATING_SCALE_OPTIONS
            WHERE rating_scale_id = ?
              AND is_active = 1
            ORDER BY display_order
        ");
        $stmt->execute([$ratingScaleId]);
        $scaleOptions = $stmt->fetchAll();

        if (!$scaleOptions) {
            $errors[] = 'The selected rating scale has no active options.';
        }

        /*
        |--------------------------------------------------------------------------
        | Validate point values
        |--------------------------------------------------------------------------
        */
        foreach ($scaleOptions as $option) {

            $optionId = (int) $option['option_id'];

            if (!array_key_exists($optionId, $pointValues)) {
                $errors[] = 'Point value is required for "' . $option['option_label'] . '".';
                continue;
            }

            $value = trim((string) $pointValues[$optionId]);

            if ($value === '') {
                $errors[] = 'Point value is required for "' . $option['option_label'] . '".';
                continue;
            }

            if (!is_numeric($value)) {
                $errors[] = 'Point value for "' . $option['option_label'] . '" must be numeric.';
                continue;
            }

            if ((float) $value < 0) {
                $errors[] = 'Point value for "' . $option['option_label'] . '" cannot be negative.';
            }

            /*
             * The database column is DECIMAL(10,2).
             * Limit input to two decimal places.
             */
            if (preg_match('/^-?\d+\.(\d+)$/', $value, $matches)) {
                if (strlen($matches[1]) > 2) {
                    $errors[] = 'Point value for "' . $option['option_label'] . '" can have at most 2 decimal places.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Check duplicate feedback type + version
        |--------------------------------------------------------------------------
        */
        if (!$errors) {

            $stmt = $pdo->prepare("
                SELECT scoring_scheme_id
                FROM SCORING_SCHEMES
                WHERE feedback_type_id = ?
                  AND version_number = ?
                  AND scoring_scheme_id <> ?
                LIMIT 1
            ");
            $stmt->execute([
                $feedbackTypeId,
                $versionNumber,
                $schemeId
            ]);

            if ($stmt->fetch()) {
                $errors[] = 'This feedback type and version number already exist.';
            }
        }

        if ($errors) {
            setFlash('danger', implode(' ', $errors));

            if ($schemeId > 0) {
                redirect(BASE_URL . '/admin/scoring_schemes.php?edit=' . $schemeId);
            }

            redirect(BASE_URL . '/admin/scoring_schemes.php');
        }

        /*
        |--------------------------------------------------------------------------
        | Save inside transaction
        |--------------------------------------------------------------------------
        */
        try {

            $pdo->beginTransaction();

            if ($schemeId > 0) {

                $stmt = $pdo->prepare("
                    UPDATE SCORING_SCHEMES
                    SET
                        feedback_type_id = ?,
                        version_number = ?,
                        name = ?,
                        description = ?,
                        effective_from = ?,
                        effective_to = ?
                    WHERE scoring_scheme_id = ?
                ");

                $stmt->execute([
                    $feedbackTypeId,
                    $versionNumber,
                    $name,
                    $description !== '' ? $description : null,
                    $effectiveFrom !== '' ? $effectiveFrom : null,
                    $effectiveTo !== '' ? $effectiveTo : null,
                    $schemeId
                ]);

                /*
                 * Replace option mappings for this scheme.
                 * The table has a unique (scheme, option) constraint,
                 * so deleting and reinserting inside one transaction
                 * keeps the mapping consistent.
                 */
                $stmt = $pdo->prepare("
                    DELETE FROM SCORING_SCHEME_OPTION_VALUES
                    WHERE scoring_scheme_id = ?
                ");
                $stmt->execute([$schemeId]);

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO SCORING_SCHEMES
                    (
                        feedback_type_id,
                        version_number,
                        name,
                        description,
                        is_active,
                        effective_from,
                        effective_to
                    )
                    VALUES (?, ?, ?, ?, 1, ?, ?)
                ");

                $stmt->execute([
                    $feedbackTypeId,
                    $versionNumber,
                    $name,
                    $description !== '' ? $description : null,
                    $effectiveFrom !== '' ? $effectiveFrom : null,
                    $effectiveTo !== '' ? $effectiveTo : null
                ]);

                $schemeId = (int) $pdo->lastInsertId();
            }

            /*
            |--------------------------------------------------------------------------
            | Insert option values
            |--------------------------------------------------------------------------
            */
            $stmt = $pdo->prepare("
                INSERT INTO SCORING_SCHEME_OPTION_VALUES
                (
                    scoring_scheme_id,
                    option_id,
                    point_value
                )
                VALUES (?, ?, ?)
            ");

            foreach ($scaleOptions as $option) {

                $optionId = (int) $option['option_id'];

                $stmt->execute([
                    $schemeId,
                    $optionId,
                    number_format((float) $pointValues[$optionId], 2, '.', '')
                ]);
            }

            $pdo->commit();

            setFlash(
                'success',
                $schemeId > 0
                    ? 'Scoring scheme saved successfully.'
                    : 'Scoring scheme created successfully.'
            );

            redirect(BASE_URL . '/admin/scoring_schemes.php');

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ((int) $e->errorInfo[1] === 1062) {
                setFlash('danger', 'This feedback type and version combination already exists.');
            } else {
                setFlash('danger', 'Unable to save the scoring scheme.');
            }

            redirect(
                BASE_URL . '/admin/scoring_schemes.php' .
                ($schemeId > 0 ? '?edit=' . $schemeId : '')
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle active status
    |--------------------------------------------------------------------------
    */
    if ($action === 'toggle_status') {

        $schemeId = (int) ($_POST['scoring_scheme_id'] ?? 0);

        if ($schemeId <= 0) {
            setFlash('danger', 'Invalid scoring scheme.');
            redirect(BASE_URL . '/admin/scoring_schemes.php');
        }

        $stmt = $pdo->prepare("
            SELECT is_active
            FROM SCORING_SCHEMES
            WHERE scoring_scheme_id = ?
            LIMIT 1
        ");
        $stmt->execute([$schemeId]);

        $scheme = $stmt->fetch();

        if (!$scheme) {
            setFlash('danger', 'Scoring scheme not found.');
            redirect(BASE_URL . '/admin/scoring_schemes.php');
        }

        $newStatus = ((int) $scheme['is_active'] === 1) ? 0 : 1;

        $stmt = $pdo->prepare("
            UPDATE SCORING_SCHEMES
            SET is_active = ?
            WHERE scoring_scheme_id = ?
        ");
        $stmt->execute([$newStatus, $schemeId]);

        setFlash(
            'success',
            $newStatus
                ? 'Scoring scheme activated.'
                : 'Scoring scheme deactivated.'
        );

        redirect(BASE_URL . '/admin/scoring_schemes.php');
    }
}

/*
|--------------------------------------------------------------------------
| Load edit scheme
|--------------------------------------------------------------------------
*/
if (isset($_GET['edit'])) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $stmt = $pdo->prepare("
            SELECT
                ss.scoring_scheme_id,
                ss.feedback_type_id,
                ss.version_number,
                ss.name,
                ss.description,
                ss.is_active,
                ss.effective_from,
                ss.effective_to
            FROM SCORING_SCHEMES ss
            WHERE ss.scoring_scheme_id = ?
            LIMIT 1
        ");
        $stmt->execute([$editId]);

        $editScheme = $stmt->fetch();

        if ($editScheme) {

            $stmt = $pdo->prepare("
                SELECT
                    sso.option_id,
                    sso.point_value,
                    rso.rating_scale_id
                FROM SCORING_SCHEME_OPTION_VALUES sso
                INNER JOIN RATING_SCALE_OPTIONS rso
                    ON rso.option_id = sso.option_id
                WHERE sso.scoring_scheme_id = ?
                ORDER BY rso.display_order
            ");
            $stmt->execute([$editId]);

            foreach ($stmt->fetchAll() as $row) {
                $editValues[(int) $row['option_id']] = $row['point_value'];
            }

            if ($editValues) {
                $editScaleId = (int) $row['rating_scale_id'];
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load feedback types
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT feedback_type_id, code, name
    FROM FEEDBACK_TYPES
    WHERE is_active = 1
    ORDER BY name
");
$feedbackTypes = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Load rating scales
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT rating_scale_id, name, description
    FROM RATING_SCALES
    WHERE is_active = 1
    ORDER BY name
");
$ratingScales = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Load all rating options for display/edit
|--------------------------------------------------------------------------
*/
$allRatingOptions = [];

$stmt = $pdo->query("
    SELECT
        rso.option_id,
        rso.rating_scale_id,
        rso.option_label,
        rso.display_order,
        rso.is_active
    FROM RATING_SCALE_OPTIONS rso
    ORDER BY rso.rating_scale_id, rso.display_order
");

foreach ($stmt->fetchAll() as $row) {
    $allRatingOptions[(int) $row['rating_scale_id']][] = $row;
}

/*
|--------------------------------------------------------------------------
| If editing, determine scale from mappings
|--------------------------------------------------------------------------
*/
if ($editScheme && $editValues) {

    $stmt = $pdo->prepare("
        SELECT DISTINCT rso.rating_scale_id
        FROM SCORING_SCHEME_OPTION_VALUES sso
        INNER JOIN RATING_SCALE_OPTIONS rso
            ON rso.option_id = sso.option_id
        WHERE sso.scoring_scheme_id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $editScheme['scoring_scheme_id']]);

    $scale = $stmt->fetch();

    if ($scale) {
        $editScaleId = (int) $scale['rating_scale_id'];
    }
}

/*
|--------------------------------------------------------------------------
| Load all scoring schemes
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        ss.scoring_scheme_id,
        ss.feedback_type_id,
        ft.code AS feedback_type_code,
        ft.name AS feedback_type_name,
        ss.version_number,
        ss.name,
        ss.description,
        ss.is_active,
        ss.effective_from,
        ss.effective_to,
        COUNT(sso.scheme_option_value_id) AS option_count
    FROM SCORING_SCHEMES ss
    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = ss.feedback_type_id
    LEFT JOIN SCORING_SCHEME_OPTION_VALUES sso
        ON sso.scoring_scheme_id = ss.scoring_scheme_id
    GROUP BY
        ss.scoring_scheme_id,
        ss.feedback_type_id,
        ft.code,
        ft.name,
        ss.version_number,
        ss.name,
        ss.description,
        ss.is_active,
        ss.effective_from,
        ss.effective_to
    ORDER BY ft.name, ss.version_number
");

$schemes = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Load mappings for all schemes
|--------------------------------------------------------------------------
*/
$schemeValues = [];

$stmt = $pdo->query("
    SELECT
        sso.scoring_scheme_id,
        rso.option_label,
        rso.display_order,
        sso.point_value
    FROM SCORING_SCHEME_OPTION_VALUES sso
    INNER JOIN RATING_SCALE_OPTIONS rso
        ON rso.option_id = sso.option_id
    ORDER BY sso.scoring_scheme_id, rso.display_order
");

foreach ($stmt->fetchAll() as $row) {
    $schemeValues[(int) $row['scoring_scheme_id']][] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Scoring Schemes - <?= e(APP_NAME) ?></title>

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

        <a class="navbar-brand" href="<?= BASE_URL ?>/admin/dashboard.php">
            <?= e(APP_NAME) ?>
        </a>

        <div class="d-flex align-items-center gap-2">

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
            <h2>Scoring Schemes</h2>
            <p class="text-muted mb-0">
                Configure point values for rating options used by feedback forms.
            </p>
        </div>

        <?php if ($editScheme): ?>
            <a
                href="<?= BASE_URL ?>/admin/scoring_schemes.php"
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
         Add / Edit Form
         ================================================================ -->

    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h5 class="mb-0">
                <?= $editScheme ? 'Edit Scoring Scheme' : 'Add Scoring Scheme' ?>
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
                    value="save_scheme"
                >

                <?php if ($editScheme): ?>
                    <input
                        type="hidden"
                        name="scoring_scheme_id"
                        value="<?= (int) $editScheme['scoring_scheme_id'] ?>"
                    >
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label">
                            Feedback Type
                        </label>

                        <select
                            name="feedback_type_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Feedback Type
                            </option>

                            <?php foreach ($feedbackTypes as $type): ?>

                                <option
                                    value="<?= (int) $type['feedback_type_id'] ?>"
                                    <?= (
                                        $editScheme &&
                                        (int) $editScheme['feedback_type_id'] ===
                                        (int) $type['feedback_type_id']
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= e($type['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-2">

                        <label class="form-label">
                            Version
                        </label>

                        <input
                            type="number"
                            name="version_number"
                            class="form-control"
                            min="1"
                            value="<?= $editScheme ? (int) $editScheme['version_number'] : '' ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Scheme Name
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            maxlength="150"
                            value="<?= $editScheme ? e($editScheme['name']) : '' ?>"
                            placeholder="Example: Five Point Standard Scoring"
                            required
                        >

                    </div>

                    <div class="col-12">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="2"
                            placeholder="Describe how this scoring scheme is intended to be used."
                        ><?= $editScheme ? e($editScheme['description']) : '' ?></textarea>

                    </div>

                    <div class="col-md-3">

                        <label class="form-label">
                            Effective From
                        </label>

                        <input
                            type="date"
                            name="effective_from"
                            class="form-control"
                            value="<?= $editScheme ? e($editScheme['effective_from']) : '' ?>"
                        >

                    </div>

                    <div class="col-md-3">

                        <label class="form-label">
                            Effective To
                        </label>

                        <input
                            type="date"
                            name="effective_to"
                            class="form-control"
                            value="<?= $editScheme ? e($editScheme['effective_to']) : '' ?>"
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Rating Scale
                        </label>

                        <select
                            name="rating_scale_id"
                            id="rating_scale_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Rating Scale
                            </option>

                            <?php foreach ($ratingScales as $scale): ?>

                                <option
                                    value="<?= (int) $scale['rating_scale_id'] ?>"
                                    <?= (
                                        $editScaleId !== null &&
                                        $editScaleId === (int) $scale['rating_scale_id']
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= e($scale['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <hr class="my-4">

                <h5 class="mb-3">
                    Rating Option Point Values
                </h5>

                <p class="text-muted">
                    Enter the point value assigned to each option.
                    The system stores these values as configured by the administrator.
                </p>

                <div id="point-values-container">

                    <?php if ($editScaleId !== null && isset($allRatingOptions[$editScaleId])): ?>

                        <div class="row g-3">

                            <?php foreach ($allRatingOptions[$editScaleId] as $option): ?>

                                <?php
                                $optionId = (int) $option['option_id'];

                                if ((int) $option['is_active'] !== 1 && !isset($editValues[$optionId])) {
                                    continue;
                                }

                                $value = $editValues[$optionId] ?? '';
                                ?>

                                <div class="col-md-4">

                                    <label class="form-label">
                                        <?= e($option['option_label']) ?>

                                        <?php if ((int) $option['is_active'] !== 1): ?>
                                            <span class="text-warning">
                                                (Inactive)
                                            </span>
                                        <?php endif; ?>

                                    </label>

                                    <input
                                        type="number"
                                        name="point_values[<?= $optionId ?>]"
                                        class="form-control"
                                        step="0.01"
                                        min="0"
                                        value="<?= e($value) ?>"
                                        required
                                    >

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-secondary mb-0">
                            Select a rating scale to enter point values.
                        </div>

                    <?php endif; ?>

                </div>

                <div class="mt-4">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <?= $editScheme ? 'Update Scoring Scheme' : 'Create Scoring Scheme' ?>
                    </button>

                    <?php if ($editScheme): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/scoring_schemes.php"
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
         Existing Schemes
         ================================================================ -->

    <div class="card shadow-sm">

        <div class="card-header">
            <h5 class="mb-0">
                Existing Scoring Schemes
            </h5>
        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-dark table-hover align-middle mb-0">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Feedback Type</th>
                            <th>Version</th>
                            <th>Name</th>
                            <th>Effective Period</th>
                            <th>Options</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!$schemes): ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No scoring schemes created yet.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($schemes as $scheme): ?>

                            <tr>

                                <td>
                                    <?= (int) $scheme['scoring_scheme_id'] ?>
                                </td>

                                <td>
                                    <?= e($scheme['feedback_type_name']) ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= e($scheme['feedback_type_code']) ?>
                                    </small>
                                </td>

                                <td>
                                    v<?= (int) $scheme['version_number'] ?>
                                </td>

                                <td>

                                    <strong>
                                        <?= e($scheme['name']) ?>
                                    </strong>

                                    <?php if (!empty($scheme['description'])): ?>

                                        <br>

                                        <small class="text-muted">
                                            <?= e($scheme['description']) ?>
                                        </small>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?= $scheme['effective_from']
                                        ? e($scheme['effective_from'])
                                        : '—' ?>

                                    <br>

                                    <span class="text-muted">to</span>

                                    <br>

                                    <?= $scheme['effective_to']
                                        ? e($scheme['effective_to'])
                                        : '—' ?>

                                </td>

                                <td>

                                    <?php if (!empty($schemeValues[(int) $scheme['scoring_scheme_id']])): ?>

                                        <?php foreach ($schemeValues[(int) $scheme['scoring_scheme_id']] as $value): ?>

                                            <div>
                                                <?= e($value['option_label']) ?>:
                                                <strong>
                                                    <?= e($value['point_value']) ?>
                                                </strong>
                                            </div>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No mappings
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if ((int) $scheme['is_active'] === 1): ?>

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

                                    <div class="d-flex gap-2">

                                        <a
                                            href="<?= BASE_URL ?>/admin/scoring_schemes.php?edit=<?= (int) $scheme['scoring_scheme_id'] ?>"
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
                                                value="toggle_status"
                                            >

                                            <input
                                                type="hidden"
                                                name="scoring_scheme_id"
                                                value="<?= (int) $scheme['scoring_scheme_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-sm <?= (int) $scheme['is_active'] === 1 ? 'btn-warning' : 'btn-success' ?>"
                                            >
                                                <?= (int) $scheme['is_active'] === 1
                                                    ? 'Deactivate'
                                                    : 'Activate' ?>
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

<script>
const ratingScaleOptions = <?= json_encode($allRatingOptions, JSON_UNESCAPED_UNICODE) ?>;
const existingValues = <?= json_encode($editValues, JSON_UNESCAPED_UNICODE) ?>;

const scaleSelect = document.getElementById('rating_scale_id');
const container = document.getElementById('point-values-container');

function renderPointValues() {

    const scaleId = parseInt(scaleSelect.value || '0', 10);

    container.innerHTML = '';

    if (!scaleId || !ratingScaleOptions[scaleId]) {

        container.innerHTML = `
            <div class="alert alert-secondary mb-0">
                Select a rating scale to enter point values.
            </div>
        `;

        return;
    }

    const row = document.createElement('div');
    row.className = 'row g-3';

    ratingScaleOptions[scaleId].forEach(function(option) {

        if (parseInt(option.is_active, 10) !== 1) {
            return;
        }

        const col = document.createElement('div');
        col.className = 'col-md-4';

        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = option.option_label;

        const input = document.createElement('input');
        input.type = 'number';
        input.name = 'point_values[' + option.option_id + ']';
        input.className = 'form-control';
        input.step = '0.01';
        input.min = '0';
        input.required = true;

        if (
            Object.prototype.hasOwnProperty.call(existingValues, option.option_id)
        ) {
            input.value = existingValues[option.option_id];
        }

        col.appendChild(label);
        col.appendChild(input);
        row.appendChild(col);
    });

    container.appendChild(row);
}

scaleSelect.addEventListener('change', function() {
    /*
     * When the admin changes the scale, old values must not
     * silently be reused for unrelated rating options.
     */
    for (const key in existingValues) {
        delete existingValues[key];
    }

    renderPointValues();
});
</script>

</body>
</html>


