<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing = null;

/*
|--------------------------------------------------------------------------
| Load academic year for editing
|--------------------------------------------------------------------------
*/
if ($editId) {
    $stmt = $pdo->prepare("
        SELECT
            academic_year_id,
            label,
            start_date,
            end_date
        FROM ACADEMIC_YEARS
        WHERE academic_year_id = ?
        LIMIT 1
    ");

    $stmt->execute([$editId]);
    $editing = $stmt->fetch();

    if (!$editing) {
        setFlash('danger', 'Academic year not found.');
        redirect(BASE_URL . '/admin/academic_years.php');
    }
}

/*
|--------------------------------------------------------------------------
| Handle form submission
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | CSRF protection
    |--------------------------------------------------------------------------
    */
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/academic_years.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Save academic year
    |--------------------------------------------------------------------------
    */
    if ($action === 'save') {

        $academicYearId = filter_input(
            INPUT_POST,
            'academic_year_id',
            FILTER_VALIDATE_INT
        );

        $label = trim($_POST['label'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | Required fields
        |--------------------------------------------------------------------------
        */
        if ($label === '' || $startDate === '' || $endDate === '') {

            setFlash(
                'danger',
                'Academic year, start date and end date are required.'
            );

            redirect(
                BASE_URL . '/admin/academic_years.php' .
                ($academicYearId ? '?edit=' . $academicYearId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validate dates
        |--------------------------------------------------------------------------
        */
        $startDateObject = DateTime::createFromFormat('Y-m-d', $startDate);
        $endDateObject = DateTime::createFromFormat('Y-m-d', $endDate);

        $validStartDate =
            $startDateObject &&
            $startDateObject->format('Y-m-d') === $startDate;

        $validEndDate =
            $endDateObject &&
            $endDateObject->format('Y-m-d') === $endDate;

        if (!$validStartDate || !$validEndDate) {

            setFlash(
                'danger',
                'Please enter valid dates.'
            );

            redirect(
                BASE_URL . '/admin/academic_years.php' .
                ($academicYearId ? '?edit=' . $academicYearId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Start date must be before end date
        |--------------------------------------------------------------------------
        */
        if ($startDate >= $endDate) {

            setFlash(
                'danger',
                'End date must be after start date.'
            );

            redirect(
                BASE_URL . '/admin/academic_years.php' .
                ($academicYearId ? '?edit=' . $academicYearId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent duplicate academic-year labels
        |--------------------------------------------------------------------------
        */
        $duplicateSql = "
            SELECT academic_year_id
            FROM ACADEMIC_YEARS
            WHERE label = ?
        ";

        $duplicateParams = [$label];

        if ($academicYearId) {

            $duplicateSql .= "
                AND academic_year_id <> ?
            ";

            $duplicateParams[] = $academicYearId;
        }

        $stmt = $pdo->prepare($duplicateSql);
        $stmt->execute($duplicateParams);

        if ($stmt->fetch()) {

            setFlash(
                'danger',
                'An academic year with this label already exists.'
            );

            redirect(
                BASE_URL . '/admin/academic_years.php' .
                ($academicYearId ? '?edit=' . $academicYearId : '')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Update existing academic year
        |--------------------------------------------------------------------------
        */
        if ($academicYearId) {

            $stmt = $pdo->prepare("
                UPDATE ACADEMIC_YEARS
                SET
                    label = ?,
                    start_date = ?,
                    end_date = ?
                WHERE academic_year_id = ?
            ");

            $stmt->execute([
                $label,
                $startDate,
                $endDate,
                $academicYearId
            ]);

            setFlash(
                'success',
                'Academic year updated successfully.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Insert new academic year
        |--------------------------------------------------------------------------
        */
        else {

            $stmt = $pdo->prepare("
                INSERT INTO ACADEMIC_YEARS
                (
                    label,
                    start_date,
                    end_date
                )
                VALUES
                (
                    ?,
                    ?,
                    ?
                )
            ");

            $stmt->execute([
                $label,
                $startDate,
                $endDate
            ]);

            setFlash(
                'success',
                'Academic year added successfully.'
            );
        }

        redirect(BASE_URL . '/admin/academic_years.php');
    }
}

/*
|--------------------------------------------------------------------------
| Fetch academic years
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        academic_year_id,
        label,
        start_date,
        end_date
    FROM ACADEMIC_YEARS
    ORDER BY start_date DESC
");

$academicYears = $stmt->fetchAll();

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
        Academic Years - <?= e(APP_NAME) ?>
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

    <!-- Page heading -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h1 class="h3 mb-1">
                Academic Years
            </h1>

            <p class="text-muted mb-0">
                Manage academic years used by CampusFeed.
            </p>

        </div>

    </div>


    <!-- Flash message -->

    <?php if ($flash): ?>

        <div
            class="alert alert-<?= e($flash['type']) ?>"
            role="alert"
        >
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>


    <!-- Add / Edit form -->

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h2 class="h5 mb-3">

                <?= $editing
                    ? 'Edit Academic Year'
                    : 'Add Academic Year'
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
                        name="academic_year_id"
                        value="<?= e($editing['academic_year_id']) ?>"
                    >

                <?php endif; ?>


                <div class="row g-3">

                    <!-- Academic year label -->

                    <div class="col-md-4">

                        <label
                            for="label"
                            class="form-label"
                        >
                            Academic Year
                        </label>

                        <input
                            type="text"
                            id="label"
                            name="label"
                            class="form-control"
                            maxlength="50"
                            placeholder="Example: 2027-28"
                            value="<?= e($editing['label'] ?? '') ?>"
                            required
                        >

                    </div>


                    <!-- Start date -->

                    <div class="col-md-4">

                        <label
                            for="start_date"
                            class="form-label"
                        >
                            Start Date
                        </label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            class="form-control"
                            value="<?= e($editing['start_date'] ?? '') ?>"
                            required
                        >

                    </div>


                    <!-- End date -->

                    <div class="col-md-4">

                        <label
                            for="end_date"
                            class="form-label"
                        >
                            End Date
                        </label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            class="form-control"
                            value="<?= e($editing['end_date'] ?? '') ?>"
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
                            ? 'Update Academic Year'
                            : 'Add Academic Year'
                        ?>
                    </button>


                    <?php if ($editing): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/academic_years.php"
                            class="btn btn-secondary"
                        >
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <!-- Existing academic years -->

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h2 class="h5 mb-0">
                    Existing Academic Years
                </h2>

                <span class="badge bg-secondary">
                    <?= count($academicYears) ?> records
                </span>

            </div>


            <?php if (!$academicYears): ?>

                <div class="alert alert-info mb-0">
                    No academic years have been added yet.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-dark table-hover align-middle mb-0">

                        <thead>

                            <tr>

                                <th>ID</th>
                                <th>Academic Year</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php foreach ($academicYears as $year): ?>

                            <tr>

                                <td>
                                    <?= e($year['academic_year_id']) ?>
                                </td>

                                <td class="fw-semibold">
                                    <?= e($year['label']) ?>
                                </td>

                                <td>
                                    <?= e($year['start_date']) ?>
                                </td>

                                <td>
                                    <?= e($year['end_date']) ?>
                                </td>

                                <td>

                                    <a
                                        href="<?= BASE_URL ?>/admin/academic_years.php?edit=<?= e($year['academic_year_id']) ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Edit
                                    </a>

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


