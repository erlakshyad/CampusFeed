<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('root_admin');

$editForm = null;
$editQuestion = null;

/*
|--------------------------------------------------------------------------
| POST ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | ADD FORM
    |--------------------------------------------------------------------------
    */

    if ($action === 'add_form') {

        $feedbackTypeId = (int) ($_POST['feedback_type_id'] ?? 0);
        $versionNumber = (int) ($_POST['version_number'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $scoringSchemeId = (int) ($_POST['scoring_scheme_id'] ?? 0);
        $effectiveFrom = trim($_POST['effective_from'] ?? '');
        $effectiveTo = trim($_POST['effective_to'] ?? '');

        if (
            $feedbackTypeId <= 0 ||
            $versionNumber <= 0 ||
            $title === ''
        ) {
            setFlash('danger', 'Feedback type, version and title are required.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if (mb_strlen($title) > 200) {
            setFlash('danger', 'Title cannot exceed 200 characters.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if ($effectiveFrom !== '' && $effectiveTo !== '' && $effectiveTo < $effectiveFrom) {
            setFlash('danger', 'Effective To date cannot be before Effective From date.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify feedback type.
        */
        $stmt = $pdo->prepare(
            "SELECT feedback_type_id
             FROM FEEDBACK_TYPES
             WHERE feedback_type_id = ?
               AND is_active = 1
             LIMIT 1"
        );

        $stmt->execute([$feedbackTypeId]);

        if (!$stmt->fetch()) {
            setFlash('danger', 'Selected feedback type is invalid or inactive.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Check duplicate type + version.
        */
        $stmt = $pdo->prepare(
            "SELECT feedback_form_id
             FROM FEEDBACK_FORMS
             WHERE feedback_type_id = ?
               AND version_number = ?
             LIMIT 1"
        );

        $stmt->execute([
            $feedbackTypeId,
            $versionNumber
        ]);

        if ($stmt->fetch()) {
            setFlash('danger', 'This feedback type already has that version number.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify scoring scheme if selected.
        */
        $scoringSchemeValue = null;

        if ($scoringSchemeId > 0) {

            $stmt = $pdo->prepare(
                "SELECT scoring_scheme_id
                 FROM SCORING_SCHEMES
                 WHERE scoring_scheme_id = ?
                   AND is_active = 1
                 LIMIT 1"
            );

            $stmt->execute([$scoringSchemeId]);

            if (!$stmt->fetch()) {
                setFlash('danger', 'Selected scoring scheme is invalid or inactive.');
                redirect(BASE_URL . '/admin/feedback_forms.php');
            }

            $scoringSchemeValue = $scoringSchemeId;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO FEEDBACK_FORMS
                (
                    feedback_type_id,
                    version_number,
                    title,
                    description,
                    scoring_scheme_id,
                    created_by,
                    status,
                    effective_from,
                    effective_to
                )
             VALUES
                (?, ?, ?, ?, ?, ?, 'draft', ?, ?)"
        );

        $stmt->execute([
            $feedbackTypeId,
            $versionNumber,
            $title,
            $description !== '' ? $description : null,
            $scoringSchemeValue,
            currentUser()['user_id'],
            $effectiveFrom !== '' ? $effectiveFrom : null,
            $effectiveTo !== '' ? $effectiveTo : null
        ]);

        setFlash('success', 'Feedback form added successfully.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE FORM
    |--------------------------------------------------------------------------
    */

    if ($action === 'update_form') {

        $formId = (int) ($_POST['feedback_form_id'] ?? 0);
        $feedbackTypeId = (int) ($_POST['feedback_type_id'] ?? 0);
        $versionNumber = (int) ($_POST['version_number'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $scoringSchemeId = (int) ($_POST['scoring_scheme_id'] ?? 0);
        $effectiveFrom = trim($_POST['effective_from'] ?? '');
        $effectiveTo = trim($_POST['effective_to'] ?? '');

        if (
            $formId <= 0 ||
            $feedbackTypeId <= 0 ||
            $versionNumber <= 0 ||
            $title === ''
        ) {
            setFlash('danger', 'Invalid feedback form data.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if (mb_strlen($title) > 200) {
            setFlash('danger', 'Title cannot exceed 200 characters.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if ($effectiveFrom !== '' && $effectiveTo !== '' && $effectiveTo < $effectiveFrom) {
            setFlash('danger', 'Effective To date cannot be before Effective From date.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Get current form.
        */
        $stmt = $pdo->prepare(
            "SELECT *
             FROM FEEDBACK_FORMS
             WHERE feedback_form_id = ?
             LIMIT 1"
        );

        $stmt->execute([$formId]);
        $currentForm = $stmt->fetch();

        if (!$currentForm) {
            setFlash('danger', 'Feedback form not found.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Check duplicate type + version.
        */
        $stmt = $pdo->prepare(
            "SELECT feedback_form_id
             FROM FEEDBACK_FORMS
             WHERE feedback_type_id = ?
               AND version_number = ?
               AND feedback_form_id <> ?
             LIMIT 1"
        );

        $stmt->execute([
            $feedbackTypeId,
            $versionNumber,
            $formId
        ]);

        if ($stmt->fetch()) {
            setFlash('danger', 'Another form already uses this feedback type and version.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify scoring scheme.
        */
        $scoringSchemeValue = null;

        if ($scoringSchemeId > 0) {

            $stmt = $pdo->prepare(
                "SELECT scoring_scheme_id
                 FROM SCORING_SCHEMES
                 WHERE scoring_scheme_id = ?
                   AND is_active = 1
                 LIMIT 1"
            );

            $stmt->execute([$scoringSchemeId]);

            if (!$stmt->fetch()) {
                setFlash('danger', 'Selected scoring scheme is invalid or inactive.');
                redirect(BASE_URL . '/admin/feedback_forms.php');
            }

            $scoringSchemeValue = $scoringSchemeId;
        }

        $stmt = $pdo->prepare(
            "UPDATE FEEDBACK_FORMS
             SET
                feedback_type_id = ?,
                version_number = ?,
                title = ?,
                description = ?,
                scoring_scheme_id = ?,
                effective_from = ?,
                effective_to = ?
             WHERE feedback_form_id = ?"
        );

        $stmt->execute([
            $feedbackTypeId,
            $versionNumber,
            $title,
            $description !== '' ? $description : null,
            $scoringSchemeValue,
            $effectiveFrom !== '' ? $effectiveFrom : null,
            $effectiveTo !== '' ? $effectiveTo : null,
            $formId
        ]);

        setFlash('success', 'Feedback form updated successfully.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }

    /*
    |--------------------------------------------------------------------------
    | CHANGE FORM STATUS
    |--------------------------------------------------------------------------
    */

    if ($action === 'change_form_status') {

        $formId = (int) ($_POST['feedback_form_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';

        $allowedStatuses = [
            'draft',
            'published',
            'open',
            'closed',
            'archived'
        ];

        if (
            $formId <= 0 ||
            !in_array($newStatus, $allowedStatuses, true)
        ) {
            setFlash('danger', 'Invalid form status.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        $stmt = $pdo->prepare(
            "UPDATE FEEDBACK_FORMS
             SET status = ?
             WHERE feedback_form_id = ?"
        );

        $stmt->execute([
            $newStatus,
            $formId
        ]);

        setFlash('success', 'Feedback form status updated.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }

    /*
    |--------------------------------------------------------------------------
    | ADD QUESTION
    |--------------------------------------------------------------------------
    */

    if ($action === 'add_question') {

        $formId = (int) ($_POST['feedback_form_id'] ?? 0);
        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);
        $facilityId = (int) ($_POST['facility_id'] ?? 0);
        $displayOrder = (int) ($_POST['display_order'] ?? 0);
        $weight = trim($_POST['weight'] ?? '1');
        $questionType = $_POST['question_type'] ?? '';
        $questionText = trim($_POST['question_text'] ?? '');
        $isRequired = isset($_POST['is_required']) ? 1 : 0;

        if (
            $formId <= 0 ||
            $displayOrder <= 0 ||
            $questionText === '' ||
            !in_array($questionType, ['rating', 'text'], true)
        ) {
            setFlash('danger', 'Form, order, question type and question text are required.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if (!is_numeric($weight) || (float) $weight < 0) {
            setFlash('danger', 'Weight must be a number greater than or equal to 0.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify form.
        */
        $stmt = $pdo->prepare(
            "SELECT feedback_form_id
             FROM FEEDBACK_FORMS
             WHERE feedback_form_id = ?
             LIMIT 1"
        );

        $stmt->execute([$formId]);

        if (!$stmt->fetch()) {
            setFlash('danger', 'Selected feedback form does not exist.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Rating questions need a rating scale.
        | Text questions should not use a rating scale.
        */
        if ($questionType === 'rating' && $ratingScaleId <= 0) {
            setFlash('danger', 'A rating question must have a rating scale.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if ($questionType === 'text') {
            $ratingScaleId = 0;
        }

        /*
        | Facility is optional.
        */
        if ($facilityId < 0) {
            $facilityId = 0;
        }

        /*
        | Check duplicate display order.
        */
        $stmt = $pdo->prepare(
            "SELECT question_id
             FROM FEEDBACK_QUESTIONS
             WHERE feedback_form_id = ?
               AND display_order = ?
             LIMIT 1"
        );

        $stmt->execute([
            $formId,
            $displayOrder
        ]);

        if ($stmt->fetch()) {
            setFlash('danger', 'This display order is already used by another question in this form.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify rating scale.
        */
        $ratingScaleValue = null;

        if ($ratingScaleId > 0) {

            $stmt = $pdo->prepare(
                "SELECT rating_scale_id
                 FROM RATING_SCALES
                 WHERE rating_scale_id = ?
                   AND is_active = 1
                 LIMIT 1"
            );

            $stmt->execute([$ratingScaleId]);

            if (!$stmt->fetch()) {
                setFlash('danger', 'Selected rating scale is invalid or inactive.');
                redirect(BASE_URL . '/admin/feedback_forms.php');
            }

            $ratingScaleValue = $ratingScaleId;
        }

        /*
        | Verify facility.
        */
        $facilityValue = null;

        if ($facilityId > 0) {

            $stmt = $pdo->prepare(
                "SELECT facility_id
                 FROM FACILITIES
                 WHERE facility_id = ?
                   AND is_active = 1
                 LIMIT 1"
            );

            $stmt->execute([$facilityId]);

            if (!$stmt->fetch()) {
                setFlash('danger', 'Selected facility is invalid or inactive.');
                redirect(BASE_URL . '/admin/feedback_forms.php');
            }

            $facilityValue = $facilityId;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO FEEDBACK_QUESTIONS
                (
                    feedback_form_id,
                    rating_scale_id,
                    facility_id,
                    display_order,
                    weight,
                    question_type,
                    question_text,
                    is_required,
                    status
                )
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
        );

        $stmt->execute([
            $formId,
            $ratingScaleValue,
            $facilityValue,
            $displayOrder,
            $weight,
            $questionType,
            $questionText,
            $isRequired
        ]);

        setFlash('success', 'Question added successfully.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE QUESTION
    |--------------------------------------------------------------------------
    */

    if ($action === 'update_question') {

        $questionId = (int) ($_POST['question_id'] ?? 0);
        $formId = (int) ($_POST['feedback_form_id'] ?? 0);
        $ratingScaleId = (int) ($_POST['rating_scale_id'] ?? 0);
        $facilityId = (int) ($_POST['facility_id'] ?? 0);
        $displayOrder = (int) ($_POST['display_order'] ?? 0);
        $weight = trim($_POST['weight'] ?? '1');
        $questionType = $_POST['question_type'] ?? '';
        $questionText = trim($_POST['question_text'] ?? '');
        $isRequired = isset($_POST['is_required']) ? 1 : 0;

        if (
            $questionId <= 0 ||
            $formId <= 0 ||
            $displayOrder <= 0 ||
            $questionText === '' ||
            !in_array($questionType, ['rating', 'text'], true)
        ) {
            setFlash('danger', 'Invalid question data.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        if (!is_numeric($weight) || (float) $weight < 0) {
            setFlash('danger', 'Weight must be a number greater than or equal to 0.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify duplicate display order.
        */
        $stmt = $pdo->prepare(
            "SELECT question_id
             FROM FEEDBACK_QUESTIONS
             WHERE feedback_form_id = ?
               AND display_order = ?
               AND question_id <> ?
             LIMIT 1"
        );

        $stmt->execute([
            $formId,
            $displayOrder,
            $questionId
        ]);

        if ($stmt->fetch()) {
            setFlash('danger', 'This display order is already used by another question.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Text question cannot use rating scale.
        */
        if ($questionType === 'text') {
            $ratingScaleId = 0;
        }

        /*
        | Rating question must use rating scale.
        */
        if ($questionType === 'rating' && $ratingScaleId <= 0) {
            setFlash('danger', 'A rating question must have a rating scale.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        /*
        | Verify rating scale.
        */
        $ratingScaleValue = null;

        if ($ratingScaleId > 0) {

            $stmt = $pdo->prepare(
                "SELECT rating_scale_id
                 FROM RATING_SCALES
                 WHERE rating_scale_id = ?
                   AND is_active = 1
                 LIMIT 1"
            );

            $stmt->execute([$ratingScaleId]);

            if (!$stmt->fetch()) {
                setFlash('danger', 'Selected rating scale is invalid or inactive.');
                redirect(BASE_URL . '/admin/feedback_forms.php');
            }

            $ratingScaleValue = $ratingScaleId;
        }

        /*
        | Verify facility.
        */
        $facilityValue = null;

        if ($facilityId > 0) {

            $stmt = $pdo->prepare(
                "SELECT facility_id
                 FROM FACILITIES
                 WHERE facility_id = ?
                   AND is_active = 1
                 LIMIT 1"
            );

            $stmt->execute([$facilityId]);

            if (!$stmt->fetch()) {
                setFlash('danger', 'Selected facility is invalid or inactive.');
                redirect(BASE_URL . '/admin/feedback_forms.php');
            }

            $facilityValue = $facilityId;
        }

        $stmt = $pdo->prepare(
            "UPDATE FEEDBACK_QUESTIONS
             SET
                feedback_form_id = ?,
                rating_scale_id = ?,
                facility_id = ?,
                display_order = ?,
                weight = ?,
                question_type = ?,
                question_text = ?,
                is_required = ?
             WHERE question_id = ?"
        );

        $stmt->execute([
            $formId,
            $ratingScaleValue,
            $facilityValue,
            $displayOrder,
            $weight,
            $questionType,
            $questionText,
            $isRequired,
            $questionId
        ]);

        setFlash('success', 'Question updated successfully.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }

    /*
    |--------------------------------------------------------------------------
    | TOGGLE QUESTION STATUS
    |--------------------------------------------------------------------------
    */

    if ($action === 'toggle_question_status') {

        $questionId = (int) ($_POST['question_id'] ?? 0);

        if ($questionId <= 0) {
            setFlash('danger', 'Invalid question.');
            redirect(BASE_URL . '/admin/feedback_forms.php');
        }

        $stmt = $pdo->prepare(
            "UPDATE FEEDBACK_QUESTIONS
             SET status = CASE
                 WHEN status = 'active' THEN 'inactive'
                 ELSE 'active'
             END
             WHERE question_id = ?"
        );

        $stmt->execute([$questionId]);

        setFlash('success', 'Question status updated.');
        redirect(BASE_URL . '/admin/feedback_forms.php');
    }
}

/*
|--------------------------------------------------------------------------
| EDIT FORM
|--------------------------------------------------------------------------
*/

if (isset($_GET['edit'])) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $stmt = $pdo->prepare(
            "SELECT *
             FROM FEEDBACK_FORMS
             WHERE feedback_form_id = ?
             LIMIT 1"
        );

        $stmt->execute([$editId]);
        $editForm = $stmt->fetch();
    }
}

/*
|--------------------------------------------------------------------------
| EDIT QUESTION
|--------------------------------------------------------------------------
*/

if (isset($_GET['edit_question'])) {

    $editQuestionId = (int) $_GET['edit_question'];

    if ($editQuestionId > 0) {

        $stmt = $pdo->prepare(
            "SELECT *
             FROM FEEDBACK_QUESTIONS
             WHERE question_id = ?
             LIMIT 1"
        );

        $stmt->execute([$editQuestionId]);
        $editQuestion = $stmt->fetch();
    }
}

/*
|--------------------------------------------------------------------------
| FETCH FEEDBACK TYPES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        feedback_type_id,
        code,
        name
     FROM FEEDBACK_TYPES
     WHERE is_active = 1
     ORDER BY name"
);

$feedbackTypes = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| FETCH SCORING SCHEMES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        s.scoring_scheme_id,
        s.feedback_type_id,
        s.version_number,
        s.name,
        ft.name AS feedback_type_name
     FROM SCORING_SCHEMES s
     INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = s.feedback_type_id
     WHERE s.is_active = 1
     ORDER BY ft.name, s.version_number"
);

$scoringSchemes = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| FETCH RATING SCALES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        rating_scale_id,
        name
     FROM RATING_SCALES
     WHERE is_active = 1
     ORDER BY name"
);

$ratingScales = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| FETCH FACILITIES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        facility_id,
        facility_code,
        facility_name
     FROM FACILITIES
     WHERE is_active = 1
     ORDER BY facility_name"
);

$facilities = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| FETCH FORMS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        f.feedback_form_id,
        f.feedback_type_id,
        ft.code AS feedback_type_code,
        ft.name AS feedback_type_name,
        f.version_number,
        f.title,
        f.description,
        f.scoring_scheme_id,
        ss.name AS scoring_scheme_name,
        f.created_by,
        u.email AS creator_email,
        f.status,
        f.effective_from,
        f.effective_to,
        f.created_at
     FROM FEEDBACK_FORMS f
     INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = f.feedback_type_id
     LEFT JOIN SCORING_SCHEMES ss
        ON ss.scoring_scheme_id = f.scoring_scheme_id
     INNER JOIN USERS u
        ON u.user_id = f.created_by
     ORDER BY ft.name, f.version_number"
);

$forms = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| FETCH QUESTIONS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        q.question_id,
        q.feedback_form_id,
        q.rating_scale_id,
        rs.name AS rating_scale_name,
        q.facility_id,
        fac.facility_name,
        q.display_order,
        q.weight,
        q.question_type,
        q.question_text,
        q.is_required,
        q.status
     FROM FEEDBACK_QUESTIONS q
     LEFT JOIN RATING_SCALES rs
        ON rs.rating_scale_id = q.rating_scale_id
     LEFT JOIN FACILITIES fac
        ON fac.facility_id = q.facility_id
     ORDER BY q.feedback_form_id, q.display_order"
);

$questionsByForm = [];

foreach ($stmt->fetchAll() as $question) {
    $questionsByForm[$question['feedback_form_id']][] = $question;
}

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
        Feedback Forms - <?= e(APP_NAME) ?>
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

    <div class="mb-4">

        <h1 class="h3 mb-1">
            Feedback Forms
        </h1>

        <p class="text-muted mb-0">
            Manage feedback forms and their questions.
        </p>

    </div>


    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>


    <!-- ==========================================================
         FORM DETAILS
         ========================================================== -->

    <div class="card mb-4">

        <div class="card-header">

            <?= $editForm
                ? 'Edit Feedback Form'
                : 'Add Feedback Form'
            ?>

        </div>


        <div class="card-body">

            <form method="post">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >


                <?php if ($editForm): ?>

                    <input
                        type="hidden"
                        name="action"
                        value="update_form"
                    >

                    <input
                        type="hidden"
                        name="feedback_form_id"
                        value="<?= (int) $editForm['feedback_form_id'] ?>"
                    >

                <?php else: ?>

                    <input
                        type="hidden"
                        name="action"
                        value="add_form"
                    >

                <?php endif; ?>


                <div class="row g-3">

                    <div class="col-md-5">

                        <label class="form-label">
                            Feedback Type
                        </label>

                        <select
                            name="feedback_type_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Type
                            </option>

                            <?php foreach ($feedbackTypes as $type): ?>

                                <option
                                    value="<?= (int) $type['feedback_type_id'] ?>"
                                    <?= (
                                        (int) ($editForm['feedback_type_id'] ?? 0)
                                        ===
                                        (int) $type['feedback_type_id']
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= e($type['name']) ?>
                                    (<?= e($type['code']) ?>)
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
                            required
                            value="<?= e($editForm['version_number'] ?? '1') ?>"
                        >

                    </div>


                    <div class="col-md-5">

                        <label class="form-label">
                            Title
                        </label>

                        <input
                            type="text"
                            name="title"
                            class="form-control"
                            maxlength="200"
                            required
                            value="<?= e($editForm['title'] ?? '') ?>"
                            placeholder="Feedback form title"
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
                        ><?= e($editForm['description'] ?? '') ?></textarea>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Scoring Scheme
                        </label>

                        <select
                            name="scoring_scheme_id"
                            class="form-select"
                        >

                            <option value="0">
                                None
                            </option>

                            <?php foreach ($scoringSchemes as $scheme): ?>

                                <option
                                    value="<?= (int) $scheme['scoring_scheme_id'] ?>"
                                    <?= (
                                        (int) ($editForm['scoring_scheme_id'] ?? 0)
                                        ===
                                        (int) $scheme['scoring_scheme_id']
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= e($scheme['feedback_type_name']) ?>
                                    -
                                    <?= e($scheme['name']) ?>
                                    (v<?= (int) $scheme['version_number'] ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Effective From
                        </label>

                        <input
                            type="date"
                            name="effective_from"
                            class="form-control"
                            value="<?= e($editForm['effective_from'] ?? '') ?>"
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
                            value="<?= e($editForm['effective_to'] ?? '') ?>"
                        >

                    </div>

                </div>


                <div class="mt-3">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <?= $editForm
                            ? 'Update Form'
                            : 'Add Form'
                        ?>
                    </button>


                    <?php if ($editForm): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/feedback_forms.php"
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
         QUESTION EDIT FORM
         ========================================================== -->

    <?php if ($editQuestion): ?>

        <div class="card mb-4">

            <div class="card-header">
                Edit Question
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
                        value="update_question"
                    >

                    <input
                        type="hidden"
                        name="question_id"
                        value="<?= (int) $editQuestion['question_id'] ?>"
                    >


                    <div class="row g-3">

                        <div class="col-md-4">

                            <label class="form-label">
                                Form
                            </label>

                            <select
                                name="feedback_form_id"
                                class="form-select"
                                required
                            >

                                <?php foreach ($forms as $form): ?>

                                    <option
                                        value="<?= (int) $form['feedback_form_id'] ?>"
                                        <?= (
                                            (int) $form['feedback_form_id']
                                            ===
                                            (int) $editQuestion['feedback_form_id']
                                        ) ? 'selected' : '' ?>
                                    >
                                        <?= e($form['title']) ?>
                                        (v<?= (int) $form['version_number'] ?>)
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-2">

                            <label class="form-label">
                                Type
                            </label>

                            <select
                                name="question_type"
                                class="form-select"
                                required
                            >

                                <option
                                    value="rating"
                                    <?= $editQuestion['question_type'] === 'rating'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Rating
                                </option>

                                <option
                                    value="text"
                                    <?= $editQuestion['question_type'] === 'text'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Text
                                </option>

                            </select>

                        </div>


                        <div class="col-md-3">

                            <label class="form-label">
                                Rating Scale
                            </label>

                            <select
                                name="rating_scale_id"
                                class="form-select"
                            >

                                <option value="0">
                                    None
                                </option>

                                <?php foreach ($ratingScales as $scale): ?>

                                    <option
                                        value="<?= (int) $scale['rating_scale_id'] ?>"
                                        <?= (
                                            (int) ($editQuestion['rating_scale_id'] ?? 0)
                                            ===
                                            (int) $scale['rating_scale_id']
                                        ) ? 'selected' : '' ?>
                                    >
                                        <?= e($scale['name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-1">

                            <label class="form-label">
                                Order
                            </label>

                            <input
                                type="number"
                                name="display_order"
                                class="form-control"
                                min="1"
                                required
                                value="<?= (int) $editQuestion['display_order'] ?>"
                            >

                        </div>


                        <div class="col-md-2">

                            <label class="form-label">
                                Weight
                            </label>

                            <input
                                type="number"
                                name="weight"
                                class="form-control"
                                min="0"
                                step="0.0001"
                                required
                                value="<?= e($editQuestion['weight']) ?>"
                            >

                        </div>


                        <div class="col-12">

                            <label class="form-label">
                                Question
                            </label>

                            <textarea
                                name="question_text"
                                class="form-control"
                                rows="3"
                                required
                            ><?= e($editQuestion['question_text']) ?></textarea>

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Facility
                            </label>

                            <select
                                name="facility_id"
                                class="form-select"
                            >

                                <option value="0">
                                    None
                                </option>

                                <?php foreach ($facilities as $facility): ?>

                                    <option
                                        value="<?= (int) $facility['facility_id'] ?>"
                                        <?= (
                                            (int) ($editQuestion['facility_id'] ?? 0)
                                            ===
                                            (int) $facility['facility_id']
                                        ) ? 'selected' : '' ?>
                                    >
                                        <?= e($facility['facility_code']) ?>
                                        -
                                        <?= e($facility['facility_name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-6 d-flex align-items-end">

                            <div class="form-check mb-2">

                                <input
                                    type="checkbox"
                                    name="is_required"
                                    value="1"
                                    class="form-check-input"
                                    id="editRequired"
                                    <?= (int) $editQuestion['is_required'] === 1
                                        ? 'checked'
                                        : ''
                                    ?>
                                >

                                <label
                                    class="form-check-label"
                                    for="editRequired"
                                >
                                    Required question
                                </label>

                            </div>

                        </div>

                    </div>


                    <div class="mt-3">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Update Question
                        </button>

                        <a
                            href="<?= BASE_URL ?>/admin/feedback_forms.php"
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
         EXISTING FORMS
         ========================================================== -->

    <div class="card">

        <div class="card-header">
            Existing Feedback Forms
        </div>


        <div class="card-body">

            <?php if (!$forms): ?>

                <p class="text-muted mb-0">
                    No feedback forms found.
                </p>

            <?php else: ?>

                <?php foreach ($forms as $form): ?>

                    <div class="border rounded p-3 mb-4">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>

                                <h5 class="mb-1">

                                    <?= e($form['title']) ?>

                                    <span class="badge bg-secondary">
                                        v<?= (int) $form['version_number'] ?>
                                    </span>

                                    <?php
                                    $statusClass = 'secondary';

                                    if ($form['status'] === 'draft') {
                                        $statusClass = 'warning';
                                    } elseif ($form['status'] === 'published') {
                                        $statusClass = 'info';
                                    } elseif ($form['status'] === 'open') {
                                        $statusClass = 'success';
                                    } elseif ($form['status'] === 'closed') {
                                        $statusClass = 'secondary';
                                    } elseif ($form['status'] === 'archived') {
                                        $statusClass = 'dark';
                                    }
                                    ?>

                                    <span class="badge bg-<?= e($statusClass) ?>">
                                        <?= e(ucfirst($form['status'])) ?>
                                    </span>

                                </h5>


                                <div class="text-muted">

                                    <?= e($form['feedback_type_name']) ?>

                                    <?php if ($form['scoring_scheme_name']): ?>

                                        · Scoring:
                                        <?= e($form['scoring_scheme_name']) ?>

                                    <?php endif; ?>

                                </div>


                                <?php if (!empty($form['description'])): ?>

                                    <p class="text-muted mt-2 mb-2">
                                        <?= e($form['description']) ?>
                                    </p>

                                <?php endif; ?>


                                <small class="text-muted">

                                    Effective:
                                    <?= e($form['effective_from'] ?? 'Not set') ?>

                                    to

                                    <?= e($form['effective_to'] ?? 'Not set') ?>

                                </small>

                            </div>


                            <div class="d-flex gap-2">

                                <a
                                    href="<?= BASE_URL ?>/admin/feedback_forms.php?edit=<?= (int) $form['feedback_form_id'] ?>"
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
                                        value="change_form_status"
                                    >

                                    <input
                                        type="hidden"
                                        name="feedback_form_id"
                                        value="<?= (int) $form['feedback_form_id'] ?>"
                                    >


                                    <select
                                        name="status"
                                        class="form-select form-select-sm"
                                        onchange="this.form.submit()"
                                    >

                                        <?php
                                        $statuses = [
                                            'draft',
                                            'published',
                                            'open',
                                            'closed',
                                            'archived'
                                        ];
                                        ?>

                                        <?php foreach ($statuses as $status): ?>

                                            <option
                                                value="<?= e($status) ?>"
                                                <?= $form['status'] === $status
                                                    ? 'selected'
                                                    : ''
                                                ?>
                                            >
                                                <?= e(ucfirst($status)) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </form>

                            </div>

                        </div>


                        <!-- ==================================================
                             QUESTIONS
                             ================================================== -->

                        <div class="mt-4">

                            <h6>
                                Questions
                                <span class="badge bg-secondary">
                                    <?= count($questionsByForm[$form['feedback_form_id']] ?? []) ?>
                                </span>
                            </h6>


                            <?php if (empty($questionsByForm[$form['feedback_form_id']])): ?>

                                <p class="text-muted">
                                    No questions added yet.
                                </p>

                            <?php else: ?>

                                <div class="table-responsive">

                                    <table class="table table-dark table-bordered table-sm align-middle">

                                        <thead>

                                            <tr>

                                                <th width="60">
                                                    #
                                                </th>

                                                <th>
                                                    Question
                                                </th>

                                                <th width="100">
                                                    Type
                                                </th>

                                                <th width="180">
                                                    Scale
                                                </th>

                                                <th width="180">
                                                    Facility
                                                </th>

                                                <th width="90">
                                                    Weight
                                                </th>

                                                <th width="100">
                                                    Required
                                                </th>

                                                <th width="110">
                                                    Status
                                                </th>

                                                <th width="150">
                                                    Action
                                                </th>

                                            </tr>

                                        </thead>


                                        <tbody>

                                            <?php foreach ($questionsByForm[$form['feedback_form_id']] as $question): ?>

                                                <tr>

                                                    <td>
                                                        <?= (int) $question['display_order'] ?>
                                                    </td>

                                                    <td>
                                                        <?= e($question['question_text']) ?>
                                                    </td>

                                                    <td>

                                                        <?php if ($question['question_type'] === 'rating'): ?>

                                                            <span class="badge bg-primary">
                                                                Rating
                                                            </span>

                                                        <?php else: ?>

                                                            <span class="badge bg-info">
                                                                Text
                                                            </span>

                                                        <?php endif; ?>

                                                    </td>

                                                    <td>
                                                        <?= e($question['rating_scale_name'] ?? '-') ?>
                                                    </td>

                                                    <td>
                                                        <?= e($question['facility_name'] ?? '-') ?>
                                                    </td>

                                                    <td>
                                                        <?= e($question['weight']) ?>
                                                    </td>

                                                    <td>

                                                        <?php if ((int) $question['is_required'] === 1): ?>

                                                            <span class="badge bg-success">
                                                                Yes
                                                            </span>

                                                        <?php else: ?>

                                                            <span class="badge bg-secondary">
                                                                No
                                                            </span>

                                                        <?php endif; ?>

                                                    </td>

                                                    <td>

                                                        <?php if ($question['status'] === 'active'): ?>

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
                                                                href="<?= BASE_URL ?>/admin/feedback_forms.php?edit_question=<?= (int) $question['question_id'] ?>"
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
                                                                    value="toggle_question_status"
                                                                >

                                                                <input
                                                                    type="hidden"
                                                                    name="question_id"
                                                                    value="<?= (int) $question['question_id'] ?>"
                                                                >

                                                                <button
                                                                    type="submit"
                                                                    class="btn btn-sm btn-outline-warning"
                                                                >
                                                                    <?= $question['status'] === 'active'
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


                            <!-- ==================================================
                                 ADD QUESTION
                                 ================================================== -->

                            <div class="border rounded p-3 mt-3">

                                <h6 class="mb-3">
                                    Add Question
                                </h6>


                                <form method="post">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="add_question"
                                    >

                                    <input
                                        type="hidden"
                                        name="feedback_form_id"
                                        value="<?= (int) $form['feedback_form_id'] ?>"
                                    >


                                    <div class="row g-3">

                                        <div class="col-md-2">

                                            <label class="form-label">
                                                Type
                                            </label>

                                            <select
                                                name="question_type"
                                                class="form-select"
                                                required
                                            >

                                                <option value="rating">
                                                    Rating
                                                </option>

                                                <option value="text">
                                                    Text
                                                </option>

                                            </select>

                                        </div>


                                        <div class="col-md-3">

                                            <label class="form-label">
                                                Rating Scale
                                            </label>

                                            <select
                                                name="rating_scale_id"
                                                class="form-select"
                                            >

                                                <option value="0">
                                                    None
                                                </option>

                                                <?php foreach ($ratingScales as $scale): ?>

                                                    <option
                                                        value="<?= (int) $scale['rating_scale_id'] ?>"
                                                    >
                                                        <?= e($scale['name']) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>


                                        <div class="col-md-2">

                                            <label class="form-label">
                                                Order
                                            </label>

                                            <input
                                                type="number"
                                                name="display_order"
                                                class="form-control"
                                                min="1"
                                                required
                                            >

                                        </div>


                                        <div class="col-md-2">

                                            <label class="form-label">
                                                Weight
                                            </label>

                                            <input
                                                type="number"
                                                name="weight"
                                                class="form-control"
                                                min="0"
                                                step="0.0001"
                                                value="1"
                                                required
                                            >

                                        </div>


                                        <div class="col-md-3">

                                            <label class="form-label">
                                                Facility
                                            </label>

                                            <select
                                                name="facility_id"
                                                class="form-select"
                                            >

                                                <option value="0">
                                                    None
                                                </option>

                                                <?php foreach ($facilities as $facility): ?>

                                                    <option
                                                        value="<?= (int) $facility['facility_id'] ?>"
                                                    >
                                                        <?= e($facility['facility_code']) ?>
                                                        -
                                                        <?= e($facility['facility_name']) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>


                                        <div class="col-12">

                                            <label class="form-label">
                                                Question Text
                                            </label>

                                            <textarea
                                                name="question_text"
                                                class="form-control"
                                                rows="2"
                                                required
                                                placeholder="Enter the feedback question"
                                            ></textarea>

                                        </div>


                                        <div class="col-12">

                                            <div class="form-check">

                                                <input
                                                    type="checkbox"
                                                    name="is_required"
                                                    value="1"
                                                    class="form-check-input"
                                                    id="required<?= (int) $form['feedback_form_id'] ?>"
                                                    checked
                                                >

                                                <label
                                                    class="form-check-label"
                                                    for="required<?= (int) $form['feedback_form_id'] ?>"
                                                >
                                                    Required question
                                                </label>

                                            </div>

                                        </div>


                                        <div class="col-12">

                                            <button
                                                type="submit"
                                                class="btn btn-success"
                                            >
                                                Add Question
                                            </button>

                                        </div>

                                    </div>

                                </form>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>

</html>


