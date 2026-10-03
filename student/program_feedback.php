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
| Reads the success/error message stored during the previous request.
| This is important because after submission we redirect back to this
| same page using the PRG (Post -> Redirect -> Get) pattern.
*/
$flash = getFlash();

$error = '';

/*
|--------------------------------------------------------------------------
| Load student profile
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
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

$stmt->execute([$user['user_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    $error = 'Student profile could not be found.';
}

/*
|--------------------------------------------------------------------------
| Find active Program Feedback activation
|--------------------------------------------------------------------------
*/
$activation = null;

if (!$error) {

    $stmt = $pdo->prepare("
        SELECT
            a.activation_id,
            a.feedback_form_id,
            a.feedback_cycle_id,
            a.opens_at,
            a.closes_at,
            f.title,
            f.description,
            f.status AS form_status,
            c.name AS cycle_name,
            c.status AS cycle_status
        FROM FEEDBACK_FORM_ACTIVATIONS a

        INNER JOIN FEEDBACK_FORMS f
            ON f.feedback_form_id = a.feedback_form_id

        INNER JOIN FEEDBACK_CYCLES c
            ON c.feedback_cycle_id = a.feedback_cycle_id

        INNER JOIN FEEDBACK_TYPES ft
            ON ft.feedback_type_id = f.feedback_type_id

        WHERE ft.code = 'PROGRAM'
          AND a.is_active = 1
          AND f.status IN ('published', 'open')
          AND c.status = 'open'
          AND NOW() BETWEEN a.opens_at AND a.closes_at

        ORDER BY a.activation_id DESC

        LIMIT 1
    ");

    $stmt->execute();

    $activation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$activation) {
        $error = 'Program feedback is not currently available.';
    }
}

/*
|--------------------------------------------------------------------------
| Check whether this student already submitted this feedback
|--------------------------------------------------------------------------
| Program feedback is not connected to a particular course offering.
| Therefore course_offering_id must be NULL.
*/
$existingSubmission = null;

if (!$error && $activation) {

    $stmt = $pdo->prepare("
        SELECT
            submission_id,
            submitted_at
        FROM FEEDBACK_SUBMISSIONS
        WHERE activation_id = ?
          AND submitted_by_user_id = ?
          AND course_offering_id IS NULL
        LIMIT 1
    ");

    $stmt->execute([
        $activation['activation_id'],
        $user['user_id']
    ]);

    $existingSubmission = $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
|--------------------------------------------------------------------------
| Load Program Feedback questions
|--------------------------------------------------------------------------
*/
$questions = [];
$ratingOptions = [];

if (!$error && $activation) {

    $stmt = $pdo->prepare("
        SELECT
            q.question_id,
            q.rating_scale_id,
            q.facility_id,
            q.display_order,
            q.weight,
            q.question_type,
            q.question_text,
            q.is_required,
            q.status,
            rs.name AS rating_scale_name
        FROM FEEDBACK_QUESTIONS q

        LEFT JOIN RATING_SCALES rs
            ON rs.rating_scale_id = q.rating_scale_id

        WHERE q.feedback_form_id = ?
          AND q.status = 'active'

        ORDER BY
            q.display_order ASC,
            q.question_id ASC
    ");

    $stmt->execute([
        $activation['feedback_form_id']
    ]);

    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | Load rating options
    |--------------------------------------------------------------------------
    */
    $scaleIds = [];

    foreach ($questions as $question) {

        if (!empty($question['rating_scale_id'])) {
            $scaleIds[] = (int) $question['rating_scale_id'];
        }
    }

    $scaleIds = array_values(array_unique($scaleIds));

    if ($scaleIds) {

        $placeholders = implode(
            ',',
            array_fill(0, count($scaleIds), '?')
        );

        $stmt = $pdo->prepare("
            SELECT
                option_id,
                rating_scale_id,
                option_label,
                display_order
            FROM RATING_SCALE_OPTIONS
            WHERE rating_scale_id IN ($placeholders)
              AND is_active = 1
            ORDER BY
                rating_scale_id ASC,
                display_order ASC
        ");

        $stmt->execute($scaleIds);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $option) {

            $ratingOptions[
                $option['rating_scale_id']
            ][] = $option;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Handle form submission
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {

    /*
    |--------------------------------------------------------------------------
    | CSRF protection
    |--------------------------------------------------------------------------
    */
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error =
            'Invalid or expired form token. Please refresh the page and try again.';
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent duplicate submission
    |--------------------------------------------------------------------------
    */
    if (!$error) {

        $stmt = $pdo->prepare("
            SELECT submission_id
            FROM FEEDBACK_SUBMISSIONS
            WHERE activation_id = ?
              AND submitted_by_user_id = ?
              AND course_offering_id IS NULL
            LIMIT 1
        ");

        $stmt->execute([
            $activation['activation_id'],
            $user['user_id']
        ]);

        if ($stmt->fetch()) {

            $error =
                'You have already submitted this program feedback.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate answers
    |--------------------------------------------------------------------------
    */
    $answers = $_POST['answers'] ?? [];

    if (!$error) {

        foreach ($questions as $question) {

            $questionId = (int) $question['question_id'];

            $questionType = $question['question_type'];

            $required =
                (int) $question['is_required'] === 1;

            $answer =
                $answers[$questionId] ?? null;

            /*
            |--------------------------------------------------------------------------
            | Rating question
            |--------------------------------------------------------------------------
            */
            if ($questionType === 'rating') {

                $selectedOptionId =
                    isset($answer['rating'])
                        ? (int) $answer['rating']
                        : 0;

                /*
                | Required rating must have an answer.
                */
                if (
                    $required &&
                    $selectedOptionId <= 0
                ) {

                    $error =
                        'Please answer all required rating questions.';

                    break;
                }

                /*
                | If an option was selected, verify that it actually belongs
                | to the rating scale used by this question.
                */
                if ($selectedOptionId > 0) {

                    $validOption = false;

                    foreach (
                        $ratingOptions[
                            $question['rating_scale_id']
                        ] ?? [] as $option
                    ) {

                        if (
                            (int) $option['option_id'] ===
                            $selectedOptionId
                        ) {

                            $validOption = true;

                            break;
                        }
                    }

                    if (!$validOption) {

                        $error =
                            'Invalid rating option selected.';

                        break;
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Text question
            |--------------------------------------------------------------------------
            */
            elseif ($questionType === 'text') {

                $responseText = trim(
                    is_array($answer)
                        ? ($answer['text'] ?? '')
                        : (string) $answer
                );

                if (
                    $required &&
                    $responseText === ''
                ) {

                    $error =
                        'Please answer all required text questions.';

                    break;
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Save submission
    |--------------------------------------------------------------------------
    */
    if (!$error) {

        try {

            $pdo->beginTransaction();

            /*
            |--------------------------------------------------------------------------
            | Final duplicate check inside transaction
            |--------------------------------------------------------------------------
            | This protects against:
            | - double-clicking the submit button
            | - two browser requests arriving together
            */
            $stmt = $pdo->prepare("
                SELECT submission_id
                FROM FEEDBACK_SUBMISSIONS
                WHERE activation_id = ?
                  AND submitted_by_user_id = ?
                  AND course_offering_id IS NULL
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                $activation['activation_id'],
                $user['user_id']
            ]);

            if ($stmt->fetch()) {

                throw new Exception(
                    'You have already submitted this program feedback.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Create submission
            |--------------------------------------------------------------------------
            */
            $stmt = $pdo->prepare("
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

            $stmt->execute([
                $activation['activation_id'],
                $user['user_id'],
                $student['department_id'] ?: null,
                $student['section_id'] ?: null
            ]);

            $submissionId =
                (int) $pdo->lastInsertId();

            /*
            |--------------------------------------------------------------------------
            | Prepare response insert
            |--------------------------------------------------------------------------
            */
            $insertResponse = $pdo->prepare("
                INSERT INTO FEEDBACK_RESPONSES (
                    submission_id,
                    question_id,
                    rating_option_id,
                    response_text,
                    response_label_snapshot
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            /*
            |--------------------------------------------------------------------------
            | Save every answered question
            |--------------------------------------------------------------------------
            */
            foreach ($questions as $question) {

                $questionId =
                    (int) $question['question_id'];

                $questionType =
                    $question['question_type'];

                $answer =
                    $answers[$questionId] ?? null;

                $ratingOptionId = null;

                $responseText = null;

                $responseLabelSnapshot = null;

                /*
                |--------------------------------------------------------------------------
                | Rating answer
                |--------------------------------------------------------------------------
                */
                if ($questionType === 'rating') {

                    $ratingOptionId =
                        isset($answer['rating'])
                            ? (int) $answer['rating']
                            : null;

                    /*
                    | Store the option label along with the response.
                    | This preserves what the student selected even if
                    | the rating option is renamed later.
                    */
                    if ($ratingOptionId) {

                        foreach (
                            $ratingOptions[
                                $question['rating_scale_id']
                            ] ?? [] as $option
                        ) {

                            if (
                                (int) $option['option_id'] ===
                                $ratingOptionId
                            ) {

                                $responseLabelSnapshot =
                                    $option['option_label'];

                                break;
                            }
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Text answer
                |--------------------------------------------------------------------------
                */
                elseif ($questionType === 'text') {

                    $responseText = trim(
                        is_array($answer)
                            ? ($answer['text'] ?? '')
                            : (string) $answer
                    );

                    if ($responseText === '') {
                        $responseText = null;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Insert response
                |--------------------------------------------------------------------------
                | Empty optional questions are not inserted.
                */
                if (
                    $ratingOptionId !== null ||
                    $responseText !== null
                ) {

                    $insertResponse->execute([
                        $submissionId,
                        $questionId,
                        $ratingOptionId,
                        $responseText,
                        $responseLabelSnapshot
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Finish transaction
            |--------------------------------------------------------------------------
            */
            $pdo->commit();

            /*
            |--------------------------------------------------------------------------
            | Store success flash message
            |--------------------------------------------------------------------------
            */
            setFlash(
                'success',
                'Program feedback submitted successfully.'
            );

            /*
            |--------------------------------------------------------------------------
            | Redirect to the SAME Program Feedback page
            |--------------------------------------------------------------------------
            | This prevents duplicate submission if the user refreshes.
            */
            redirect(
                BASE_URL . '/student/program_feedback.php'
            );

            exit;

        } catch (Throwable $e) {

            /*
            |--------------------------------------------------------------------------
            | Roll back failed transaction
            |--------------------------------------------------------------------------
            */
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();

            /*
            |--------------------------------------------------------------------------
            | Do not expose technical database errors
            |--------------------------------------------------------------------------
            */
            if (
                str_contains(strtolower($error), 'sql') ||
                str_contains(strtolower($error), 'pdo') ||
                str_contains(strtolower($error), 'database')
            ) {

                $error =
                    'Unable to submit program feedback. Please try again.';
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Helper for safe HTML output
|--------------------------------------------------------------------------
*/
function eProgram($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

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
        Program Feedback - CampusFeed
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= eProgram(BASE_URL) ?>/assets/css/campusfeed.css"
    >

<style>

    /* ============================================================
       CAMPUSFEED DARK THEME
       ============================================================ */

    body {
        background: #0f172a !important;
        color: #e5e7eb;
    }

    .program-page {
        max-width: 1000px;
        margin: 0 auto;
        padding: 30px 15px 50px;
    }


    /* ============================================================
       FEEDBACK HEADER
       ============================================================ */

    .feedback-header {
        background: #111827;
        border: 1px solid #1f2937;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
    }

    .feedback-header h1 {
        margin-bottom: 8px;
        font-weight: 700;
        color: #ffffff;
    }

    .feedback-header p {
        color: #9ca3af !important;
    }


    /* ============================================================
       STUDENT INFORMATION
       ============================================================ */

    .student-info {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-top: 20px;
    }

    .info-box {
        background: #1f2937;
        border: 1px solid #374151;
        border-radius: 10px;
        padding: 12px 15px;
    }

    .info-label {
        display: block;
        font-size: 12px;
        color: #9ca3af;
        margin-bottom: 3px;
    }

    .info-value {
        font-weight: 600;
        color: #f3f4f6;
    }


    /* ============================================================
       QUESTION CARDS
       ============================================================ */

    .question-card {
        background: #111827;
        border: 1px solid #1f2937;
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 15px;
        box-shadow: 0 3px 14px rgba(0, 0, 0, 0.25);
    }

    .question-number {
        font-size: 13px;
        font-weight: 700;
        color: #9ca3af;
        margin-bottom: 5px;
    }

    .question-text {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 15px;
        color: #f9fafb;
    }

    .required-star {
        color: #f87171;
    }


    /* ============================================================
       RATING OPTIONS
       ============================================================ */

    .rating-options {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .rating-option {
        position: relative;
        flex: 1 1 120px;
    }

    .rating-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .rating-option label {
        display: block;
        text-align: center;
        border: 1px solid #374151;
        border-radius: 10px;
        padding: 12px 10px;
        cursor: pointer;
        background: #1f2937;
        color: #d1d5db;
        transition: 0.2s;
        height: 100%;
    }

    .rating-option label:hover {
        border-color: #60a5fa;
        background: #26364d;
        color: #ffffff;
    }

    .rating-option input:checked + label {
        border-color: #3b82f6;
        background: #2563eb;
        color: #ffffff;
    }


    /* ============================================================
       TEXTAREA
       ============================================================ */

    textarea.form-control {
        min-height: 120px;
        resize: vertical;

        background: #1f2937;
        border: 1px solid #374151;
        color: #f9fafb;
    }

    textarea.form-control::placeholder {
        color: #9ca3af;
    }

    textarea.form-control:focus {
        background: #1f2937;
        color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.2);
    }


    /* ============================================================
       SUBMIT SECTION
       ============================================================ */

    .submit-section {
        background: #111827;
        border: 1px solid #1f2937;
        border-radius: 14px;
        padding: 20px;
        margin-top: 20px;
        box-shadow: 0 3px 14px rgba(0, 0, 0, 0.25);
    }

    .submit-section strong {
        color: #ffffff;
    }

    .submit-section .text-muted {
        color: #9ca3af !important;
    }


    /* ============================================================
       ALREADY SUBMITTED CARD
       ============================================================ */

    .submitted-card {
        background: #111827;
        border: 1px solid #1f2937;
        border-radius: 16px;
        padding: 35px 25px;
        text-align: center;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
    }

    .submitted-card h3 {
        color: #ffffff;
    }

    .submitted-card .text-muted {
        color: #9ca3af !important;
    }

    .submitted-icon {
        font-size: 50px;
        margin-bottom: 15px;
    }


    /* ============================================================
       FLASH / ALERTS
       ============================================================ */

    .alert {
        border-radius: 12px;
    }

    .alert-success {
        background: #123524;
        border-color: #198754;
        color: #d1fae5;
    }

    .alert-danger {
        background: #3a1717;
        border-color: #dc3545;
        color: #fecaca;
    }

    .alert-warning {
        background: #3a2d0b;
        border-color: #ffc107;
        color: #fde68a;
    }


    /* ============================================================
       MOBILE
       ============================================================ */

    @media (max-width: 768px) {

        .program-page {
            padding: 20px 10px 40px;
        }

        .feedback-header {
            padding: 18px;
        }

        .student-info {
            grid-template-columns: 1fr;
        }

        .question-card {
            padding: 16px;
        }

        .rating-options {
            flex-direction: column;
        }

        .rating-option {
            flex-basis: auto;
        }

        .submit-section {
            padding: 16px;
        }

    }

</style>

</head>

<body>

<div class="program-page">

    <!-- ============================================================
         SUCCESS / FLASH MESSAGE
         ============================================================ -->

    <?php if ($flash): ?>

        <div
            class="alert alert-<?= eProgram($flash['type'] ?? 'info') ?> alert-dismissible fade show"
            role="alert"
        >

            <?= eProgram($flash['message'] ?? '') ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <!-- ============================================================
         ERROR MESSAGE
         ============================================================ -->

    <?php if ($error): ?>

        <div
            class="alert alert-danger"
            role="alert"
        >
            <?= eProgram($error) ?>
        </div>

    <?php endif; ?>


    <!-- ============================================================
         FEEDBACK HEADER
         ============================================================ -->

    <?php if ($activation): ?>

        <div class="feedback-header">

            <h1>
                <?= eProgram($activation['title']) ?>
            </h1>

            <?php if (!empty($activation['description'])): ?>

                <p class="text-muted mb-0">
                    <?= nl2br(
                        eProgram($activation['description'])
                    ) ?>
                </p>

            <?php endif; ?>


            <!-- ====================================================
                 STUDENT INFORMATION
                 ==================================================== -->

            <div class="student-info">

                <div class="info-box">

                    <span class="info-label">
                        Student Name
                    </span>

                    <span class="info-value">
                        <?= eProgram($student['full_name']) ?>
                    </span>

                </div>


                <div class="info-box">

                    <span class="info-label">
                        Enrollment No.
                    </span>

                    <span class="info-value">
                        <?= eProgram($student['enrollment_no']) ?>
                    </span>

                </div>


                <div class="info-box">

                    <span class="info-label">
                        Department
                    </span>

                    <span class="info-value">
                        <?= eProgram(
                            $student['department_name'] ?? 'Not assigned'
                        ) ?>
                    </span>

                </div>


                <div class="info-box">

                    <span class="info-label">
                        Section
                    </span>

                    <span class="info-value">
                        <?= eProgram(
                            $student['section_code'] ?? 'Not assigned'
                        ) ?>
                    </span>

                </div>


                <div class="info-box">

                    <span class="info-label">
                        Feedback Cycle
                    </span>

                    <span class="info-value">
                        <?= eProgram(
                            $activation['cycle_name']
                        ) ?>
                    </span>

                </div>


                <div class="info-box">

                    <span class="info-label">
                        Feedback Closes
                    </span>

                    <span class="info-value">

                        <?= eProgram(
                            date(
                                'd M Y, h:i A',
                                strtotime(
                                    $activation['closes_at']
                                )
                            )
                        ) ?>

                    </span>

                </div>

            </div>

        </div>


        <!-- ========================================================
             ALREADY SUBMITTED
             ======================================================== -->

        <?php if ($existingSubmission): ?>

            <div class="submitted-card">

                <div class="submitted-icon">
                    ✅
                </div>

                <h3>
                    Program Feedback Already Submitted
                </h3>

                <p class="text-muted mb-2">

                    Your program feedback for this feedback cycle
                    has already been submitted.

                </p>

                <?php if (
                    !empty($existingSubmission['submitted_at'])
                ): ?>

                    <p class="text-muted mb-4">

                        Submitted on:

                        <strong>

                            <?= eProgram(
                                date(
                                    'd M Y, h:i A',
                                    strtotime(
                                        $existingSubmission['submitted_at']
                                    )
                                )
                            ) ?>

                        </strong>

                    </p>

                <?php endif; ?>


                <a
                    href="<?= eProgram(BASE_URL) ?>/student/dashboard.php"
                    class="btn btn-primary"
                >
                    Back to Dashboard
                </a>

            </div>


        <?php else: ?>


            <!-- ====================================================
                 FEEDBACK FORM
                 ==================================================== -->

            <?php if (!$questions): ?>

                <div class="alert alert-warning">

                    No active program feedback questions are available.

                </div>

            <?php else: ?>

                <form
                    method="POST"
                    id="programFeedbackForm"
                >

                    <!-- CSRF TOKEN -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= eProgram(csrfToken()) ?>"
                    >


                    <!-- =================================================
                         QUESTIONS
                         ================================================= -->

                    <?php foreach (
                        $questions as $index => $question
                    ): ?>

                        <div class="question-card">

                            <div class="question-number">
                                Question <?= $index + 1 ?>
                            </div>


                            <div class="question-text">

                                <?= eProgram(
                                    $question['question_text']
                                ) ?>

                                <?php if (
                                    (int) $question['is_required'] === 1
                                ): ?>

                                    <span class="required-star">
                                        *
                                    </span>

                                <?php endif; ?>

                            </div>


                            <!-- =========================================
                                 RATING QUESTION
                                 ========================================= -->

                            <?php if (
                                $question['question_type'] === 'rating'
                            ): ?>

                                <div class="rating-options">

                                    <?php foreach (
                                        $ratingOptions[
                                            $question['rating_scale_id']
                                        ] ?? []
                                        as $option
                                    ): ?>

                                        <div class="rating-option">

                                            <input
                                                type="radio"
                                                id="q<?= eProgram(
                                                    $question['question_id']
                                                ) ?>_o<?= eProgram(
                                                    $option['option_id']
                                                ) ?>"
                                                name="answers[<?= eProgram(
                                                    $question['question_id']
                                                ) ?>][rating]"
                                                value="<?= eProgram(
                                                    $option['option_id']
                                                ) ?>"
                                            >

                                            <label
                                                for="q<?= eProgram(
                                                    $question['question_id']
                                                ) ?>_o<?= eProgram(
                                                    $option['option_id']
                                                ) ?>"
                                            >

                                                <?= eProgram(
                                                    $option['option_label']
                                                ) ?>

                                            </label>

                                        </div>

                                    <?php endforeach; ?>

                                </div>


                            <!-- =========================================
                                 TEXT QUESTION
                                 ========================================= -->

                            <?php elseif (
                                $question['question_type'] === 'text'
                            ): ?>

                                <textarea
                                    name="answers[<?= eProgram(
                                        $question['question_id']
                                    ) ?>][text]"
                                    class="form-control"
                                    placeholder="Enter your response..."
                                    <?= (
                                        (int) $question['is_required'] === 1
                                    )
                                        ? 'required'
                                        : ''
                                    ?>
                                ></textarea>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>


                    <!-- =================================================
                         SUBMIT SECTION
                         ================================================= -->

                    <div class="submit-section">

                        <div
                            class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3"
                        >

                            <div>

                                <strong>
                                    Ready to submit?
                                </strong>

                                <div class="text-muted small">

                                    Please review your answers before
                                    submitting. You cannot submit this
                                    feedback again.

                                </div>

                            </div>


                            <button
                                type="submit"
                                class="btn btn-primary btn-lg"
                                id="submitProgramFeedback"
                            >
                                Submit Program Feedback
                            </button>

                        </div>

                    </div>

                </form>

            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>

</div>


<!-- ================================================================
     DISABLE SUBMIT BUTTON AFTER FIRST CLICK
     ================================================================ -->

<script>

document
    .getElementById('programFeedbackForm')
    ?.addEventListener('submit', function () {

        const button =
            document.getElementById(
                'submitProgramFeedback'
            );

        if (button) {

            button.disabled = true;

            button.innerHTML =
                'Submitting...';
        }

    });

</script>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>
