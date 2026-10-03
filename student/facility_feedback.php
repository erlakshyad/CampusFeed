<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$user = currentUser();

/*
|--------------------------------------------------------------------------
| Flash message
|--------------------------------------------------------------------------
|
| A successful submission redirects back to this same page.
| The flash message is then displayed here.
|
*/

$flash = getFlash();

/*
|--------------------------------------------------------------------------
| Load Student Profile
|--------------------------------------------------------------------------
|
| STUDENTS
|    ↓
| SECTIONS
|    ↓
| DEPARTMENTS
|
*/

$studentStmt = $pdo->prepare("
    SELECT
        s.student_id,
        s.enrollment_no,
        s.full_name,
        s.section_id,
        sec.section_code,
        sec.department_id,
        d.department_code,
        d.department_name
    FROM STUDENTS s
    LEFT JOIN SECTIONS sec
        ON sec.section_id = s.section_id
    LEFT JOIN DEPARTMENTS d
        ON d.department_id = sec.department_id
    WHERE s.user_id = ?
    LIMIT 1
");

$studentStmt->execute([
    $user['user_id']
]);

$student = $studentStmt->fetch();

if (!$student) {

    http_response_code(403);

    die('Student profile not found.');
}

/*
|--------------------------------------------------------------------------
| Find Active Institute Facility Feedback Activation
|--------------------------------------------------------------------------
*/

$activationStmt = $pdo->prepare("
    SELECT
        a.activation_id,
        a.feedback_cycle_id,
        a.feedback_form_id,
        a.opens_at,
        a.closes_at,

        f.title AS form_title,
        f.description AS form_description,
        f.status AS form_status,

        c.name AS cycle_name,
        c.status AS cycle_status

    FROM FEEDBACK_FORM_ACTIVATIONS a

    INNER JOIN FEEDBACK_FORMS f
        ON f.feedback_form_id = a.feedback_form_id

    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = f.feedback_type_id

    INNER JOIN FEEDBACK_CYCLES c
        ON c.feedback_cycle_id = a.feedback_cycle_id

    WHERE ft.code = 'INSTITUTE_FACILITY'

      AND a.is_active = 1

      AND c.status = 'open'

      AND f.status IN ('published', 'open')

      AND NOW() BETWEEN a.opens_at AND a.closes_at

    ORDER BY a.activation_id DESC

    LIMIT 1
");

$activationStmt->execute();

$activation = $activationStmt->fetch();

/*
|--------------------------------------------------------------------------
| No Active Feedback
|--------------------------------------------------------------------------
*/

if (!$activation) {
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Facility Feedback - <?= e(APP_NAME) ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">

    <style>

        body {
            background: #0f172a;
            color: #e2e8f0;
        }

        .message-card {
            max-width: 650px;
            margin: 80px auto;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 18px;
            padding: 40px;
            text-align: center;
        }

    </style>

</head>

<body>

    <div class="container">

        <div class="message-card">

            <h2 class="mb-3">
                Facility Feedback
            </h2>

            <p class="text-secondary mb-4">
                There is currently no active Institute Facility Feedback
                form available.
            </p>

            <a
                href="<?= e(BASE_URL) ?>/student/dashboard.php"
                class="btn btn-primary">
                Back to Dashboard
            </a>

        </div>

    </div>

</body>

</html>

<?php
    exit;
}

/*
|--------------------------------------------------------------------------
| Check Existing Submission
|--------------------------------------------------------------------------
|
| Facility feedback is submitted once per student per activation.
|
| course_offering_id IS NULL identifies this as non-course feedback.
|
*/

$existingStmt = $pdo->prepare("
    SELECT
        submission_id,
        submitted_at
    FROM FEEDBACK_SUBMISSIONS
    WHERE activation_id = ?
      AND submitted_by_user_id = ?
      AND course_offering_id IS NULL
    LIMIT 1
");

$existingStmt->execute([
    $activation['activation_id'],
    $user['user_id']
]);

$existingSubmission = $existingStmt->fetch();

/*
|--------------------------------------------------------------------------
| Load Facility Feedback Questions
|--------------------------------------------------------------------------
*/

$questionsStmt = $pdo->prepare("
    SELECT
        q.question_id,
        q.rating_scale_id,
        q.facility_id,
        q.display_order,
        q.weight,
        q.question_type,
        q.question_text,
        q.is_required,

        f.facility_code,
        f.facility_name

    FROM FEEDBACK_QUESTIONS q

    LEFT JOIN FACILITIES f
        ON f.facility_id = q.facility_id

    WHERE q.feedback_form_id = ?

      AND q.status = 'active'

    ORDER BY
        COALESCE(f.facility_name, ''),
        q.display_order
");

$questionsStmt->execute([
    $activation['feedback_form_id']
]);

$questions = $questionsStmt->fetchAll();

if (!$questions) {

    die(
        'No active questions are configured for this feedback form.'
    );
}

/*
|--------------------------------------------------------------------------
| Load Rating Options
|--------------------------------------------------------------------------
*/

$ratingOptions = [];

$scaleIds = [];

foreach ($questions as $question) {

    if ($question['rating_scale_id'] !== null) {

        $scaleIds[] =
            (int) $question['rating_scale_id'];
    }
}

$scaleIds = array_values(
    array_unique($scaleIds)
);

if ($scaleIds) {

    $placeholders = implode(
        ',',
        array_fill(
            0,
            count($scaleIds),
            '?'
        )
    );

    $optionsStmt = $pdo->prepare("
        SELECT
            option_id,
            rating_scale_id,
            option_label,
            display_order

        FROM RATING_SCALE_OPTIONS

        WHERE rating_scale_id IN ($placeholders)

          AND is_active = 1

        ORDER BY
            rating_scale_id,
            display_order
    ");

    $optionsStmt->execute($scaleIds);

    foreach ($optionsStmt->fetchAll() as $option) {

        $ratingOptions[
            (int) $option['rating_scale_id']
        ][] = $option;
    }
}

/*
|--------------------------------------------------------------------------
| Form Submission
|--------------------------------------------------------------------------
*/

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | CSRF Validation
    |--------------------------------------------------------------------------
    */

    if (!verifyCsrfToken(
        $_POST['csrf_token'] ?? ''
    )) {

        $errors[] =
            'Invalid request. Please refresh the page and try again.';
    }

    /*
    |--------------------------------------------------------------------------
    | Duplicate Submission Check
    |--------------------------------------------------------------------------
    */

    if ($existingSubmission) {

        $errors[] =
            'You have already submitted Facility Feedback for this cycle.';
    }

    /*
    |--------------------------------------------------------------------------
    | Get Submitted Answers
    |--------------------------------------------------------------------------
    */

    $answers = $_POST['answers'] ?? [];

    if (!is_array($answers)) {

        $answers = [];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Questions
    |--------------------------------------------------------------------------
    */

    foreach ($questions as $question) {

        $questionId =
            (int) $question['question_id'];

        $questionType =
            $question['question_type'];

        $isRequired =
            (bool) $question['is_required'];

        /*
        |--------------------------------------------------------------------------
        | Rating Question
        |--------------------------------------------------------------------------
        */

        if ($questionType === 'rating') {

            $selectedOption =
                $answers[$questionId] ?? '';

            /*
            |--------------------------------------------------------------------------
            | Required Rating
            |--------------------------------------------------------------------------
            */

            if (
                $isRequired &&
                $selectedOption === ''
            ) {

                $errors[] =
                    'Please answer all required rating questions.';

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Selected Option
            |--------------------------------------------------------------------------
            */

            if ($selectedOption !== '') {

                $selectedOptionId =
                    (int) $selectedOption;

                $validOption = false;

                foreach (
                    $ratingOptions[
                        (int) $question['rating_scale_id']
                    ] ?? []
                    as $option
                ) {

                    if (
                        (int) $option['option_id']
                        === $selectedOptionId
                    ) {

                        $validOption = true;

                        break;
                    }
                }

                if (!$validOption) {

                    $errors[] =
                        'One or more selected rating options are invalid.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Text Question
        |--------------------------------------------------------------------------
        */

        elseif ($questionType === 'text') {

            $text = trim(
                (string) (
                    $answers[$questionId] ?? ''
                )
            );

            if (
                $isRequired &&
                $text === ''
            ) {

                $errors[] =
                    'Please answer all required text questions.';
            }

            if (mb_strlen($text) > 5000) {

                $errors[] =
                    'Suggestion text is too long.';
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Save Submission
    |--------------------------------------------------------------------------
    */

    if (!$errors) {

        try {

            $pdo->beginTransaction();

            /*
            |--------------------------------------------------------------------------
            | Re-check Duplicate Before Insert
            |--------------------------------------------------------------------------
            |
            | This protects against duplicate submissions caused by
            | multiple requests/tabs.
            |
            */

            $duplicateStmt = $pdo->prepare("
                SELECT submission_id

                FROM FEEDBACK_SUBMISSIONS

                WHERE activation_id = ?

                  AND submitted_by_user_id = ?

                  AND course_offering_id IS NULL

                LIMIT 1
            ");

            $duplicateStmt->execute([
                $activation['activation_id'],
                $user['user_id']
            ]);

            if ($duplicateStmt->fetch()) {

                throw new RuntimeException(
                    'You have already submitted Facility Feedback for this cycle.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Create Submission
            |--------------------------------------------------------------------------
            */

            $submissionStmt = $pdo->prepare("
                INSERT INTO FEEDBACK_SUBMISSIONS (
                    activation_id,
                    submitted_by_user_id,
                    department_id,
                    section_id,
                    course_offering_id,
                    submission_status,
                    is_historical_import,
                    submitted_at
                )
                VALUES (
                    ?,
                    ?,
                    ?,
                    ?,
                    NULL,
                    'submitted',
                    0,
                    NOW()
                )
            ");

            $submissionStmt->execute([
                $activation['activation_id'],
                $user['user_id'],

                $student['department_id']
                    ? $student['department_id']
                    : null,

                $student['section_id']
                    ? $student['section_id']
                    : null
            ]);

            $submissionId =
                $pdo->lastInsertId();

            /*
            |--------------------------------------------------------------------------
            | Prepare Response Insert
            |--------------------------------------------------------------------------
            */

            $responseStmt = $pdo->prepare("
                INSERT INTO FEEDBACK_RESPONSES (
                    submission_id,
                    question_id,
                    rating_option_id,
                    response_text,
                    response_label_snapshot,
                    created_at
                )
                VALUES (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW()
                )
            ");

            /*
            |--------------------------------------------------------------------------
            | Save All Responses
            |--------------------------------------------------------------------------
            */

            foreach ($questions as $question) {

                $questionId =
                    (int) $question['question_id'];

                /*
                |--------------------------------------------------------------------------
                | Rating Response
                |--------------------------------------------------------------------------
                */

                if (
                    $question['question_type']
                    === 'rating'
                ) {

                    $selectedOption =
                        $answers[$questionId] ?? '';

                    if ($selectedOption === '') {

                        continue;
                    }

                    $selectedOptionId =
                        (int) $selectedOption;

                    $selectedLabel = null;

                    foreach (
                        $ratingOptions[
                            (int) $question['rating_scale_id']
                        ] ?? []
                        as $option
                    ) {

                        if (
                            (int) $option['option_id']
                            === $selectedOptionId
                        ) {

                            $selectedLabel =
                                $option['option_label'];

                            break;
                        }
                    }

                    $responseStmt->execute([
                        $submissionId,
                        $questionId,
                        $selectedOptionId,
                        null,
                        $selectedLabel
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Text Response
                |--------------------------------------------------------------------------
                */

                elseif (
                    $question['question_type']
                    === 'text'
                ) {

                    $text = trim(
                        (string) (
                            $answers[$questionId] ?? ''
                        )
                    );

                    if ($text === '') {

                        continue;
                    }

                    $responseStmt->execute([
                        $submissionId,
                        $questionId,
                        null,
                        $text,
                        null
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Commit Transaction
            |--------------------------------------------------------------------------
            */

            $pdo->commit();

            /*
            |--------------------------------------------------------------------------
            | Success Notification
            |--------------------------------------------------------------------------
            |
            | The message survives the redirect and is displayed
            | at the top of this same Facility Feedback page.
            |
            */

            setFlash(
                'success',
                'Facility feedback submitted successfully. Thank you for your feedback.'
            );

            header(
                'Location: '
                . BASE_URL
                . '/student/facility_feedback.php'
            );

            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {

                $pdo->rollBack();
            }

            $errors[] =
                $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Facility Feedback - <?= e(APP_NAME) ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">

    <style>

        body {
            background: #0f172a;
            color: #e2e8f0;
        }

        .feedback-container {
            max-width: 1050px;
            margin: 35px auto;
        }

        .feedback-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 18px;
        }

        .student-info {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 18px;
        }

        .question-card {
            background: #111827;
            border: 1px solid #374151;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 16px;
        }

        .question-number {
            color: #60a5fa;
            font-weight: 700;
        }

        .required {
            color: #f87171;
        }

        .facility-heading {
            color: #f1f5f9;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .facility-code {
            color: #94a3b8;
            font-size: 0.8rem;
        }

        .rating-options {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 15px;
        }

        .rating-option {
            cursor: pointer;
        }

        .rating-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .rating-label {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            min-width: 120px;

            min-height: 44px;

            padding: 10px 14px;

            border: 1px solid #475569;

            border-radius: 10px;

            color: #cbd5e1;

            background: #172033;

            cursor: pointer;

            transition:
                background-color 0.15s ease,
                border-color 0.15s ease,
                color 0.15s ease;
        }

        .rating-label:hover {
            border-color: #60a5fa;
        }

        .rating-option input:checked + .rating-label {
            background: #2563eb;
            border-color: #60a5fa;
            color: #ffffff;
        }

        textarea {
            background: #0f172a !important;
            color: #e2e8f0 !important;
            border-color: #475569 !important;
        }

        textarea:focus {
            border-color: #60a5fa !important;
            box-shadow:
                0 0 0 0.15rem rgba(37, 99, 235, 0.25) !important;
        }

        .submit-area {
            position: sticky;
            bottom: 0;

            margin-top: 24px;

            padding: 16px;

            background: rgba(30, 41, 59, 0.97);

            border: 1px solid #334155;

            border-radius: 14px;
        }

        @media (max-width: 767.98px) {

            .feedback-container {
                margin-top: 15px;
            }

            .feedback-card {
                border-radius: 12px;
            }

            .feedback-card-inner {
                padding: 16px !important;
            }

            .question-card {
                padding: 17px;
            }

            .rating-options {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }

            .rating-label {
                width: 100%;
                min-width: 0;
            }

            .submit-area {
                position: static;
            }

        }

        @media (max-width: 400px) {

            .rating-options {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="container feedback-container">

    <!-- =====================================================
         PAGE HEADER
         ===================================================== -->

    <div
        class="d-flex justify-content-between align-items-center gap-3 mb-4">

        <div>

            <h2 class="mb-1">
                Institute Facility Feedback
            </h2>

            <div class="text-secondary">

                <?= e($activation['cycle_name']) ?>

            </div>

        </div>

        <a
            href="<?= e(BASE_URL) ?>/student/dashboard.php"
            class="btn btn-outline-light">

            Dashboard

        </a>

    </div>


    <!-- =====================================================
         MAIN CARD
         ===================================================== -->

    <div class="feedback-card">

        <div class="feedback-card-inner p-4">


            <!-- =================================================
                 FLASH SUCCESS MESSAGE
                 ================================================= -->

            <?php if ($flash): ?>

                <div
                    class="alert alert-<?= e(
                        $flash['type'] === 'success'
                            ? 'success'
                            : 'danger'
                    ) ?> alert-dismissible fade show"
                    role="alert">

                    <?= e($flash['message']) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close">
                    </button>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 ALREADY SUBMITTED MESSAGE
                 ================================================= -->

            <?php if ($existingSubmission): ?>

                <div class="text-center py-4">

                    <div
                        class="display-5 mb-3">

                        ✅

                    </div>

                    <h3 class="text-success mb-3">

                        Facility Feedback Submitted

                    </h3>

                    <p class="text-secondary mb-4">

                        You have already submitted Institute Facility
                        Feedback for this feedback cycle.

                        <br>

                        Thank you for your feedback.

                    </p>

                    <a
                        href="<?= e(BASE_URL) ?>/student/dashboard.php"
                        class="btn btn-primary">

                        Back to Dashboard

                    </a>

                </div>

            <?php else: ?>


                <!-- =================================================
                     STUDENT INFORMATION
                     ================================================= -->

                <div class="student-info mb-4">

                    <div class="row">

                        <div class="col-12 col-md-4 mb-3 mb-md-0">

                            <strong>
                                Student
                            </strong>

                            <br>

                            <?= e($student['full_name']) ?>

                        </div>


                        <div class="col-12 col-md-4 mb-3 mb-md-0">

                            <strong>
                                Enrollment No.
                            </strong>

                            <br>

                            <?= e($student['enrollment_no']) ?>

                        </div>


                        <div class="col-12 col-md-4">

                            <strong>
                                Department
                            </strong>

                            <br>

                            <?= e(
                                $student['department_name']
                                    ?: 'N/A'
                            ) ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     FORM DESCRIPTION
                     ================================================= -->

                <?php if ($activation['form_description']): ?>

                    <div class="alert alert-secondary">

                        <?= nl2br(
                            e(
                                $activation['form_description']
                            )
                        ) ?>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     VALIDATION ERRORS
                     ================================================= -->

                <?php if ($errors): ?>

                    <div class="alert alert-danger">

                        <?php foreach (
                            array_unique($errors)
                            as $error
                        ): ?>

                            <div>
                                <?= e($error) ?>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     FEEDBACK FORM
                     ================================================= -->

                <form
                    method="POST"
                    id="facilityFeedbackForm">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>">


                    <?php
                    $currentFacilityId = null;
                    ?>

                    <?php foreach (
                        $questions
                        as $question
                    ): ?>


                        <?php
                        /*
                        |--------------------------------------------------------------------------
                        | Facility Heading
                        |--------------------------------------------------------------------------
                        */

                        $facilityId =
                            $question['facility_id'];

                        if (
                            $facilityId !== null &&
                            $facilityId !== $currentFacilityId
                        ):

                            $currentFacilityId =
                                $facilityId;
                        ?>

                            <div class="mt-4 mb-3">

                                <div class="facility-heading">

                                    <?= e(
                                        $question['facility_name']
                                            ?: 'Facility'
                                    ) ?>

                                </div>

                                <?php if (
                                    $question['facility_code']
                                ): ?>

                                    <div class="facility-code">

                                        <?= e(
                                            $question['facility_code']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                        <?php endif; ?>


                        <!-- =================================================
                             QUESTION
                             ================================================= -->

                        <div class="question-card">

                            <div class="mb-2">

                                <span class="question-number">

                                    Q<?= (int) $question['display_order'] ?>.

                                </span>

                                <span class="ms-2">

                                    <?= e(
                                        $question['question_text']
                                    ) ?>

                                </span>

                                <?php if (
                                    $question['is_required']
                                ): ?>

                                    <span class="required">
                                        *
                                    </span>

                                <?php endif; ?>

                            </div>


                            <!-- =================================================
                                 RATING QUESTION
                                 ================================================= -->

                            <?php if (
                                $question['question_type']
                                === 'rating'
                            ): ?>

                                <?php

                                $options =
                                    $ratingOptions[
                                        (int) $question['rating_scale_id']
                                    ] ?? [];

                                ?>

                                <div class="rating-options">

                                    <?php foreach (
                                        $options
                                        as $option
                                    ): ?>

                                        <label
                                            class="rating-option">

                                            <input
                                                type="radio"

                                                name="answers[<?= (int) $question['question_id'] ?>]"

                                                value="<?= (int) $option['option_id'] ?>"

                                                <?= (
                                                    isset(
                                                        $_POST[
                                                            'answers'
                                                        ][
                                                            $question[
                                                                'question_id'
                                                            ]
                                                        ]
                                                    )
                                                    &&
                                                    (int)
                                                    $_POST[
                                                        'answers'
                                                    ][
                                                        $question[
                                                            'question_id'
                                                        ]
                                                    ]
                                                    ===
                                                    (int)
                                                    $option[
                                                        'option_id'
                                                    ]
                                                )
                                                    ? 'checked'
                                                    : ''
                                                ?>
                                            >

                                            <span
                                                class="rating-label">

                                                <?= e(
                                                    $option[
                                                        'option_label'
                                                    ]
                                                ) ?>

                                            </span>

                                        </label>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>


                            <!-- =================================================
                                 TEXT QUESTION
                                 ================================================= -->

                            <?php if (
                                $question['question_type']
                                === 'text'
                            ): ?>

                                <textarea
                                    name="answers[<?= (int) $question['question_id'] ?>]"
                                    class="form-control mt-3"
                                    rows="4"
                                    maxlength="5000"
                                    placeholder="Enter your suggestions..."><?= e(
                                        $_POST[
                                            'answers'
                                        ][
                                            $question[
                                                'question_id'
                                            ]
                                        ] ?? ''
                                    ) ?></textarea>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>


                    <!-- =================================================
                         NOTE
                         ================================================= -->

                    <div class="alert alert-info mt-4">

                        <strong>Note:</strong>

                        Please provide your honest feedback about the
                        institute facilities.

                        Questions marked with
                        <span class="required">*</span>
                        are required.

                    </div>


                    <!-- =================================================
                         SUBMIT AREA
                         ================================================= -->

                    <div class="submit-area">

                        <div
                            class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3">

                            <a
                                href="<?= e(BASE_URL) ?>/student/dashboard.php"
                                class="btn btn-outline-secondary">

                                Cancel

                            </a>

                            <button
                                type="submit"
                                class="btn btn-primary btn-lg"
                                id="submitFacilityFeedbackButton">

                                Submit Facility Feedback

                            </button>

                        </div>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>


    <!-- =====================================================
         FOOTER
         ===================================================== -->

    <div class="text-center text-secondary small py-4">

        <?= e(APP_NAME) ?>

        &middot;

        Institute Facility Feedback

    </div>

</div>


<script>

document
    .getElementById('facilityFeedbackForm')
    ?.addEventListener(
        'submit',
        function () {

            const button =
                document.getElementById(
                    'submitFacilityFeedbackButton'
                );

            if (button) {

                button.disabled = true;

                button.innerText =
                    'Submitting...';
            }

        }
    );

</script>

</body>

</html>
