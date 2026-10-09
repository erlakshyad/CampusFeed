<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$editScale = null;
$editOption = null;

/*
|--------------------------------------------------------------------------
| Handle POST actions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Add rating scale
    |--------------------------------------------------------------------------
    */
    if ($action === 'add_scale') {

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {
            setFlash('danger', 'Rating scale name is required.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        if (mb_strlen($name) > 100) {
            setFlash('danger', 'Rating scale name cannot exceed 100 characters.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "SELECT rating_scale_id
             FROM RATING_SCALES
             WHERE name = ?
             LIMIT 1"
        );
        $stmt->execute([$name]);

        if ($stmt->fetch()) {
            setFlash('danger', 'A rating scale with this name already exists.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO RATING_SCALES
                (name, description, is_active)
             VALUES
                (?, ?, 1)"
        );

        $stmt->execute([
            $name,
            $description !== '' ? $description : null
        ]);

        setFlash('success', 'Rating scale added successfully.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Update rating scale
    |--------------------------------------------------------------------------
    */
    if ($action === 'update_scale') {

        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($ratingScaleId <= 0 || $name === '') {
            setFlash('danger', 'Invalid rating scale data.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        if (mb_strlen($name) > 100) {
            setFlash('danger', 'Rating scale name cannot exceed 100 characters.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "SELECT rating_scale_id
             FROM RATING_SCALES
             WHERE name = ?
               AND rating_scale_id <> ?
             LIMIT 1"
        );
        $stmt->execute([$name, $ratingScaleId]);

        if ($stmt->fetch()) {
            setFlash('danger', 'Another rating scale already uses this name.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "UPDATE RATING_SCALES
             SET name = ?, description = ?
             WHERE rating_scale_id = ?"
        );

        $stmt->execute([
            $name,
            $description !== '' ? $description : null,
            $ratingScaleId
        ]);

        setFlash('success', 'Rating scale updated successfully.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle rating scale status
    |--------------------------------------------------------------------------
    */
    if ($action === 'toggle_scale_status') {

        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);

        if ($ratingScaleId <= 0) {
            setFlash('danger', 'Invalid rating scale.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "UPDATE RATING_SCALES
             SET is_active = CASE
                 WHEN is_active = 1 THEN 0
                 ELSE 1
             END
             WHERE rating_scale_id = ?"
        );

        $stmt->execute([$ratingScaleId]);

        setFlash('success', 'Rating scale status updated.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Add rating option
    |--------------------------------------------------------------------------
    */
    if ($action === 'add_option') {

        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);
        $optionLabel = trim($_POST['option_label'] ?? '');
        $displayOrder = (int) ($_POST['display_order'] ?? 0);

        if ($ratingScaleId <= 0 || $optionLabel === '' || $displayOrder <= 0) {
            setFlash('danger', 'Scale, option label and display order are required.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        if (mb_strlen($optionLabel) > 100) {
            setFlash('danger', 'Option label cannot exceed 100 characters.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        /*
        | Check that the parent scale exists.
        */
        $stmt = $pdo->prepare(
            "SELECT rating_scale_id
             FROM RATING_SCALES
             WHERE rating_scale_id = ?
             LIMIT 1"
        );
        $stmt->execute([$ratingScaleId]);

        if (!$stmt->fetch()) {
            setFlash('danger', 'Selected rating scale does not exist.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        /*
        | Check duplicate label.
        */
        $stmt = $pdo->prepare(
            "SELECT option_id
             FROM RATING_SCALE_OPTIONS
             WHERE rating_scale_id = ?
               AND option_label = ?
             LIMIT 1"
        );
        $stmt->execute([$ratingScaleId, $optionLabel]);

        if ($stmt->fetch()) {
            setFlash('danger', 'This option label already exists in the selected scale.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        /*
        | Check duplicate display order.
        */
        $stmt = $pdo->prepare(
            "SELECT option_id
             FROM RATING_SCALE_OPTIONS
             WHERE rating_scale_id = ?
               AND display_order = ?
             LIMIT 1"
        );
        $stmt->execute([$ratingScaleId, $displayOrder]);

        if ($stmt->fetch()) {
            setFlash('danger', 'This display order is already used in the selected scale.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO RATING_SCALE_OPTIONS
                (rating_scale_id, option_label, display_order, is_active)
             VALUES
                (?, ?, ?, 1)"
        );

        $stmt->execute([
            $ratingScaleId,
            $optionLabel,
            $displayOrder
        ]);

        setFlash('success', 'Rating option added successfully.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Update rating option
    |--------------------------------------------------------------------------
    */
    if ($action === 'update_option') {

        $optionId = (int) ($_POST['option_id'] ?? 0);
        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);
        $optionLabel = trim($_POST['option_label'] ?? '');
        $displayOrder = (int) ($_POST['display_order'] ?? 0);

        if (
            $optionId <= 0 ||
            $ratingScaleId <= 0 ||
            $optionLabel === '' ||
            $displayOrder <= 0
        ) {
            setFlash('danger', 'Invalid rating option data.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        if (mb_strlen($optionLabel) > 100) {
            setFlash('danger', 'Option label cannot exceed 100 characters.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        /*
        | Check duplicate label excluding current option.
        */
        $stmt = $pdo->prepare(
            "SELECT option_id
             FROM RATING_SCALE_OPTIONS
             WHERE rating_scale_id = ?
               AND option_label = ?
               AND option_id <> ?
             LIMIT 1"
        );
        $stmt->execute([
            $ratingScaleId,
            $optionLabel,
            $optionId
        ]);

        if ($stmt->fetch()) {
            setFlash('danger', 'Another option already uses this label.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        /*
        | Check duplicate display order excluding current option.
        */
        $stmt = $pdo->prepare(
            "SELECT option_id
             FROM RATING_SCALE_OPTIONS
             WHERE rating_scale_id = ?
               AND display_order = ?
               AND option_id <> ?
             LIMIT 1"
        );
        $stmt->execute([
            $ratingScaleId,
            $displayOrder,
            $optionId
        ]);

        if ($stmt->fetch()) {
            setFlash('danger', 'Another option already uses this display order.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "UPDATE RATING_SCALE_OPTIONS
             SET rating_scale_id = ?,
                 option_label = ?,
                 display_order = ?
             WHERE option_id = ?"
        );

        $stmt->execute([
            $ratingScaleId,
            $optionLabel,
            $displayOrder,
            $optionId
        ]);

        setFlash('success', 'Rating option updated successfully.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle rating option status
    |--------------------------------------------------------------------------
    */
    if ($action === 'toggle_option_status') {

        $optionId = (int) ($_POST['option_id'] ?? 0);

        if ($optionId <= 0) {
            setFlash('danger', 'Invalid rating option.');
            redirect(BASE_URL . '/admin/rating_scales.php');
        }

        $stmt = $pdo->prepare(
            "UPDATE RATING_SCALE_OPTIONS
             SET is_active = CASE
                 WHEN is_active = 1 THEN 0
                 ELSE 1
             END
             WHERE option_id = ?"
        );

        $stmt->execute([$optionId]);

        setFlash('success', 'Rating option status updated.');
        redirect(BASE_URL . '/admin/rating_scales.php');
    }
}

/*
|--------------------------------------------------------------------------
| Edit rating scale
|--------------------------------------------------------------------------
*/

if (isset($_GET['edit'])) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $stmt = $pdo->prepare(
            "SELECT *
             FROM RATING_SCALES
             WHERE rating_scale_id = ?
             LIMIT 1"
        );

        $stmt->execute([$editId]);
        $editScale = $stmt->fetch();
    }
}

/*
|--------------------------------------------------------------------------
| Edit rating option
|--------------------------------------------------------------------------
*/

if (isset($_GET['edit_option'])) {

    $editOptionId = (int) $_GET['edit_option'];

    if ($editOptionId > 0) {

        $stmt = $pdo->prepare(
            "SELECT *
             FROM RATING_SCALE_OPTIONS
             WHERE option_id = ?
             LIMIT 1"
        );

        $stmt->execute([$editOptionId]);
        $editOption = $stmt->fetch();
    }
}

/*
|--------------------------------------------------------------------------
| Fetch scales
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        rating_scale_id,
        name,
        description,
        is_active
     FROM RATING_SCALES
     ORDER BY name"
);

$scales = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Fetch options grouped by scale
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        option_id,
        rating_scale_id,
        option_label,
        display_order,
        is_active
     FROM RATING_SCALE_OPTIONS
     ORDER BY rating_scale_id, display_order"
);

$optionsByScale = [];

foreach ($stmt->fetchAll() as $option) {
    $optionsByScale[$option['rating_scale_id']][] = $option;
}

$flash = getFlash();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rating Scales - <?= e(APP_NAME) ?></title>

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

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">

        <a
            class="navbar-brand"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            <?= e(APP_NAME) ?> Admin
        </a>

        <div>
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

<div class="container pb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Rating Scales</h1>
            <p class="text-muted mb-0">
                Manage rating scales and their selectable options.
            </p>
        </div>
    </div>

    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>


    <!-- ==========================================================
         RATING SCALE FORM
         ========================================================== -->

    <div class="card mb-4">

        <div class="card-header">
            <?= $editScale ? 'Edit Rating Scale' : 'Add Rating Scale' ?>
        </div>

        <div class="card-body">

            <form method="post">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <?php if ($editScale): ?>

                    <input
                        type="hidden"
                        name="action"
                        value="update_scale"
                    >

                    <input
                        type="hidden"
                        name="rating_scale_id"
                        value="<?= (int) $editScale['rating_scale_id'] ?>"
                    >

                <?php else: ?>

                    <input
                        type="hidden"
                        name="action"
                        value="add_scale"
                    >

                <?php endif; ?>


                <div class="row g-3">

                    <div class="col-md-5">

                        <label class="form-label">
                            Scale Name
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            maxlength="100"
                            required
                            value="<?= e($editScale['name'] ?? '') ?>"
                            placeholder="Example: Five Point Feedback Scale"
                        >

                    </div>


                    <div class="col-md-7">

                        <label class="form-label">
                            Description
                        </label>

                        <input
                            type="text"
                            name="description"
                            class="form-control"
                            value="<?= e($editScale['description'] ?? '') ?>"
                            placeholder="Optional description"
                        >

                    </div>

                </div>


                <div class="mt-3">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <?= $editScale ? 'Update Scale' : 'Add Scale' ?>
                    </button>

                    <?php if ($editScale): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/rating_scales.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <!-- ==========================================================
         OPTION EDIT FORM
         ========================================================== -->

    <?php if ($editOption): ?>

        <div class="card mb-4">

            <div class="card-header">
                Edit Rating Option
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
                        value="update_option"
                    >

                    <input
                        type="hidden"
                        name="option_id"
                        value="<?= (int) $editOption['option_id'] ?>"
                    >

                    <div class="row g-3">

                        <div class="col-md-5">

                            <label class="form-label">
                                Rating Scale
                            </label>

                            <select
                                name="rating_scale_id"
                                class="form-select"
                                required
                            >

                                <?php foreach ($scales as $scale): ?>

                                    <option
                                        value="<?= (int) $scale['rating_scale_id'] ?>"
                                        <?= ((int) $scale['rating_scale_id'] === (int) $editOption['rating_scale_id']) ? 'selected' : '' ?>
                                    >
                                        <?= e($scale['name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-4">

                            <label class="form-label">
                                Option Label
                            </label>

                            <input
                                type="text"
                                name="option_label"
                                class="form-control"
                                maxlength="100"
                                required
                                value="<?= e($editOption['option_label']) ?>"
                            >

                        </div>


                        <div class="col-md-3">

                            <label class="form-label">
                                Display Order
                            </label>

                            <input
                                type="number"
                                name="display_order"
                                class="form-control"
                                min="1"
                                required
                                value="<?= (int) $editOption['display_order'] ?>"
                            >

                        </div>

                    </div>


                    <div class="mt-3">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Update Option
                        </button>

                        <a
                            href="<?= BASE_URL ?>/admin/rating_scales.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    </div>

                </form>

            </div>

        </div>

    <?php endif; ?>


    <!-- ==========================================================
         EXISTING RATING SCALES
         ========================================================== -->

    <div class="card">

        <div class="card-header">
            Existing Rating Scales
        </div>

        <div class="card-body">

            <?php if (!$scales): ?>

                <p class="text-muted mb-0">
                    No rating scales found.
                </p>

            <?php else: ?>

                <?php foreach ($scales as $scale): ?>

                    <div class="border rounded p-3 mb-4">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>

                                <h5 class="mb-1">
                                    <?= e($scale['name']) ?>

                                    <?php if ((int) $scale['is_active'] === 1): ?>

                                        <span class="badge bg-success">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </h5>

                                <?php if (!empty($scale['description'])): ?>

                                    <p class="text-muted mb-2">
                                        <?= e($scale['description']) ?>
                                    </p>

                                <?php endif; ?>

                            </div>


                            <div class="d-flex gap-2">

                                <a
                                    href="<?= BASE_URL ?>/admin/rating_scales.php?edit=<?= (int) $scale['rating_scale_id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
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
                                        value="toggle_scale_status"
                                    >

                                    <input
                                        type="hidden"
                                        name="rating_scale_id"
                                        value="<?= (int) $scale['rating_scale_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-warning"
                                    >
                                        <?= (int) $scale['is_active'] === 1
                                            ? 'Deactivate'
                                            : 'Activate'
                                        ?>
                                    </button>

                                </form>

                            </div>

                        </div>


                        <!-- OPTIONS -->

                        <div class="mt-3">

                            <div class="d-flex justify-content-between align-items-center mb-2">

                                <h6 class="mb-0">
                                    Options
                                </h6>

                            </div>


                            <?php if (empty($optionsByScale[$scale['rating_scale_id']])): ?>

                                <p class="text-muted">
                                    No options added yet.
                                </p>

                            <?php else: ?>

                                <div class="table-responsive">

                                    <table class="table table-dark table-bordered table-sm align-middle mb-3">

                                        <thead>

                                            <tr>
                                                <th width="100">
                                                    Order
                                                </th>

                                                <th>
                                                    Option
                                                </th>

                                                <th width="120">
                                                    Status
                                                </th>

                                                <th width="180">
                                                    Action
                                                </th>
                                            </tr>

                                        </thead>

                                        <tbody>

                                            <?php foreach ($optionsByScale[$scale['rating_scale_id']] as $option): ?>

                                                <tr>

                                                    <td>
                                                        <?= (int) $option['display_order'] ?>
                                                    </td>

                                                    <td>
                                                        <?= e($option['option_label']) ?>
                                                    </td>

                                                    <td>

                                                        <?php if ((int) $option['is_active'] === 1): ?>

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

                                                        <div class="d-flex gap-1">

                                                            <a
                                                                href="<?= BASE_URL ?>/admin/rating_scales.php?edit_option=<?= (int) $option['option_id'] ?>"
                                                                class="btn btn-sm btn-outline-primary"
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
                                                                    value="toggle_option_status"
                                                                >

                                                                <input
                                                                    type="hidden"
                                                                    name="option_id"
                                                                    value="<?= (int) $option['option_id'] ?>"
                                                                >

                                                                <button
                                                                    type="submit"
                                                                    class="btn btn-sm btn-outline-warning"
                                                                >
                                                                    <?= (int) $option['is_active'] === 1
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


                            <!-- ADD OPTION -->

                            <form method="post" class="mt-3">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrfToken()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="add_option"
                                >

                                <input
                                    type="hidden"
                                    name="rating_scale_id"
                                    value="<?= (int) $scale['rating_scale_id'] ?>"
                                >


                                <div class="row g-2 align-items-end">

                                    <div class="col-md-5">

                                        <label class="form-label">
                                            New Option
                                        </label>

                                        <input
                                            type="text"
                                            name="option_label"
                                            class="form-control"
                                            maxlength="100"
                                            required
                                            placeholder="Example: Excellent"
                                        >

                                    </div>


                                    <div class="col-md-3">

                                        <label class="form-label">
                                            Display Order
                                        </label>

                                        <input
                                            type="number"
                                            name="display_order"
                                            class="form-control"
                                            min="1"
                                            required
                                            placeholder="1"
                                        >

                                    </div>


                                    <div class="col-md-4">

                                        <button
                                            type="submit"
                                            class="btn btn-success"
                                        >
                                            Add Option
                                        </button>

                                    </div>

                                </div>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>


