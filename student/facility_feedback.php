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
*/

$flash = getFlash();

/*
|--------------------------------------------------------------------------
| Load Student Profile
|--------------------------------------------------------------------------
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

        /* =========================================================
           BODY
           ========================================================= */

        body {

            margin: 0;

            background:
                linear-gradient(
                    rgba(0, 0, 0, 0.30),
                    rgba(0, 0, 0, 0.30)
                ),
                url("../assets/campus-background.jpg")
                center center / cover fixed no-repeat !important;

            color: #ffffff !important;

            min-height: 100vh;
        }


        /* =========================================================
           STUDENT NAVBAR
           SAME GLASS DESIGN AS COURSE FEEDBACK
           ========================================================= */

        .student-navbar {

            width: 100%;

            min-height: 60px;

            background:
                rgba(255, 255, 255, 0.16) !important;

            border-bottom:
                1px solid rgba(255, 255, 255, 0.25) !important;

            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);

            box-shadow:
                0 4px 18px rgba(0, 0, 0, 0.12);

            color: #ffffff !important;

            position: relative;

            z-index: 1000;
        }


        .student-navbar-inner {

            width: 100%;

            min-height: 60px;

            padding:
                0 28px;

            display: flex;

            align-items: center;

            justify-content: space-between;
        }


        .student-brand {

            color: #ffffff !important;

            text-decoration: none;

            font-size: 21px;

            font-weight: 700;
        }


        .student-brand:hover {

            color: #ffffff !important;
        }


        .student-nav-links {

            display: flex;

            align-items: center;

            gap: 10px;

            color: #ffffff;
        }


        .student-nav-links span {

            color: #ffffff !important;

            margin-right: 4px;
        }


        .student-nav-links a {

            color: #ffffff !important;

            text-decoration: none;

            padding:
                7px 13px;

            border-radius: 10px;

            border:
                1px solid rgba(255, 255, 255, 0.30);

            background:
                rgba(255, 255, 255, 0.08);

            transition:
                0.2s ease;
        }


        .student-nav-links a:hover {

            background:
                rgba(255, 255, 255, 0.18);

            border-color:
                rgba(255, 255, 255, 0.50);

            color: #ffffff !important;
        }


        .student-nav-links .logout-link {

            border-color:
                rgba(248, 113, 113, 0.65);

            color:
                #fecaca !important;

            background:
                rgba(248, 113, 113, 0.05);
        }


        .student-nav-links .logout-link:hover {

            background:
                rgba(248, 113, 113, 0.15);

            color:
                #ffffff !important;
        }


        /* =========================================================
           NO ACTIVE FEEDBACK CARD
           ========================================================= */

        .message-card {

            max-width: 650px;

            margin: 80px auto;

            padding: 40px;

            background:
                rgba(255, 255, 255, 0.10);

            border:
                1px solid rgba(255, 255, 255, 0.25);

            border-radius: 20px;

            text-align: center;

            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);

            box-shadow:
                0 10px 35px
                rgba(0, 0, 0, 0.25);

            color: #ffffff;
        }


        .message-card h2 {

            color: #ffffff;
        }


        .message-card .text-secondary {

            color:
                rgba(255, 255, 255, 0.75) !important;
        }


        .message-card .btn-primary {

            background:
                #facc15 !important;

            border-color:
                #facc15 !important;

            color:
                #111827 !important;

            font-weight: 600;

            border-radius: 10px;
        }


        .message-card .btn-primary:hover {

            background:
                #fde047 !important;

            border-color:
                #fde047 !important;
        }


        /* =========================================================
           MOBILE NAVBAR
           ========================================================= */

        @media (max-width: 600px) {

            .student-navbar-inner {

                padding:
                    0 14px;
            }

            .student-brand {

                font-size: 17px;
            }

            .student-nav-links {

                gap: 5px;
            }

            .student-nav-links span {

                display: none;
            }

            .student-nav-links a {

                padding:
                    6px 9px;

                font-size: 13px;
            }
        }

    </style>

</head>

<body>


<!-- =============================================================
     STUDENT NAVBAR
     ============================================================= -->

<nav class="student-navbar">

    <div class="student-navbar-inner">

        <a
            href="<?= e(BASE_URL) ?>/student/dashboard.php"
            class="student-brand">

            CampusFeed - Student

        </a>


        <div class="student-nav-links">

            <span>
                Student
            </span>


            <a
                href="<?= e(BASE_URL) ?>/student/dashboard.php">

                Dashboard

            </a>


            <a
                href="<?= e(BASE_URL) ?>/logout.php"
                class="logout-link">

                Logout

            </a>

        </div>

    </div>

</nav>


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

            if (
                $isRequired &&
                $selectedOption === ''
            ) {

                $errors[] =
                    'Please answer all required rating questions.';

                continue;
            }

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

        /* =========================================================
           BODY
           ========================================================= */

        body {

            margin: 0;

            background:
                linear-gradient(
                    rgba(0, 0, 0, 0.30),
                    rgba(0, 0, 0, 0.30)
                ),
                url("../assets/campus-background.jpg")
                center center / cover fixed no-repeat !important;

            color: #ffffff !important;

            min-height: 100vh;
        }


        /* =========================================================
           STUDENT NAVBAR
           SAME DESIGN AS COURSE FEEDBACK
           ========================================================= */

        .student-navbar {

            width: 100%;

            min-height: 60px;

            background:
                rgba(255, 255, 255, 0.16) !important;

            border-bottom:
                1px solid rgba(255, 255, 255, 0.25) !important;

            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);

            box-shadow:
                0 4px 18px rgba(0, 0, 0, 0.12);

            color: #ffffff !important;

            position: relative;

            z-index: 1000;
        }


        .student-navbar-inner {

            width: 100%;

            min-height: 60px;

            padding:
                0 28px;

            display: flex;

            align-items: center;

            justify-content: space-between;
        }


        .student-brand {

            color: #ffffff !important;

            text-decoration: none;

            font-size: 21px;

            font-weight: 700;
        }


        .student-brand:hover {

            color: #ffffff !important;
        }


        .student-nav-links {

            display: flex;

            align-items: center;

            gap: 10px;

            color: #ffffff;
        }


        .student-nav-links span {

            color: #ffffff !important;

            margin-right: 4px;
        }


        .student-nav-links a {

            color: #ffffff !important;

            text-decoration: none;

            padding:
                7px 13px;

            border-radius: 10px;

            border:
                1px solid rgba(255, 255, 255, 0.30);

            background:
                rgba(255, 255, 255, 0.08);

            transition:
                0.2s ease;
        }


        .student-nav-links a:hover {

            background:
                rgba(255, 255, 255, 0.18);

            border-color:
                rgba(255, 255, 255, 0.50);

            color: #ffffff !important;
        }


        .student-nav-links .logout-link {

            border-color:
                rgba(248, 113, 113, 0.65);

            color:
                #fecaca !important;

            background:
                rgba(248, 113, 113, 0.05);
        }


        .student-nav-links .logout-link:hover {

            background:
                rgba(248, 113, 113, 0.15);

            color:
                #ffffff !important;
        }


        /* =========================================================
           MAIN CONTAINER
           ========================================================= */

        .feedback-container {

            max-width: 1050px;

            margin: 35px auto;

            padding-left: 15px;

            padding-right: 15px;
        }


        /* =========================================================
           PAGE TITLE
           ========================================================= */

        .feedback-container h2 {

            color: #ffffff !important;

            font-weight: 700;

            text-shadow:
                0 2px 8px rgba(0, 0, 0, 0.30);
        }


        .feedback-container .text-secondary {

            color:
                rgba(255, 255, 255, 0.72) !important;
        }


        /* =========================================================
           MAIN GLASS CARD
           ========================================================= */

        .feedback-card {

            background:
                rgba(255, 255, 255, 0.10) !important;

            border:
                1px solid rgba(255, 255, 255, 0.25) !important;

            border-radius: 20px !important;

            backdrop-filter: blur(16px);

            -webkit-backdrop-filter: blur(16px);

            box-shadow:
                0 10px 35px
                rgba(0, 0, 0, 0.22);

            color: #ffffff !important;
        }


        .feedback-card-inner {

            color: #ffffff;
        }


        /* =========================================================
           STUDENT INFORMATION
           ========================================================= */

        .student-info {

            background:
                rgba(255, 255, 255, 0.08) !important;

            border:
                1px solid rgba(255, 255, 255, 0.22) !important;

            border-radius: 14px;

            padding: 18px;

            backdrop-filter: blur(10px);

            -webkit-backdrop-filter: blur(10px);

            color: #ffffff !important;
        }


        .student-info strong {

            color:
                #facc15 !important;
        }


        /* =========================================================
           FACILITY HEADING
           ========================================================= */

        .facility-heading {

            color:
                #ffffff !important;

            font-size: 1rem;

            font-weight: 700;

            margin-bottom: 6px;
        }


        .facility-code {

            color:
                rgba(255, 255, 255, 0.65) !important;

            font-size: 0.8rem;
        }


        /* =========================================================
           QUESTION CARD
           ========================================================= */

        .question-card {

            background:
                rgba(255, 255, 255, 0.08) !important;

            border:
                1px solid rgba(255, 255, 255, 0.22) !important;

            border-radius: 16px;

            padding: 22px;

            margin-bottom: 16px;

            backdrop-filter: blur(12px);

            -webkit-backdrop-filter: blur(12px);

            box-shadow:
                0 6px 22px
                rgba(0, 0, 0, 0.12);

            color: #ffffff !important;
        }


        .question-card:hover {

            background:
                rgba(255, 255, 255, 0.11) !important;

            border-color:
                rgba(255, 255, 255, 0.32) !important;
        }


        /* =========================================================
           QUESTION NUMBER
           ========================================================= */

        .question-number {

            color:
                #facc15 !important;

            font-weight: 700;
        }


        /* =========================================================
           REQUIRED
           ========================================================= */

        .required {

            color:
                #f87171 !important;

            font-weight: 700;
        }


        /* =========================================================
           RATING OPTIONS
           ========================================================= */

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

            border:
                1px solid rgba(255, 255, 255, 0.25);

            border-radius: 10px;

            color:
                rgba(255, 255, 255, 0.85);

            background:
                rgba(255, 255, 255, 0.07);

            cursor: pointer;

            transition:
                background-color 0.15s ease,
                border-color 0.15s ease,
                color 0.15s ease,
                transform 0.15s ease;

            backdrop-filter: blur(8px);

            -webkit-backdrop-filter: blur(8px);
        }


        .rating-label:hover {

            background:
                rgba(255, 255, 255, 0.14);

            border-color:
                rgba(250, 204, 21, 0.70);

            color:
                #ffffff;

            transform:
                translateY(-1px);
        }


        /* Selected rating */

        .rating-option input:checked + .rating-label {

            background:
                rgba(250, 204, 21, 0.85);

            border-color:
                #facc15;

            color:
                #111827;

            font-weight: 700;

            box-shadow:
                0 4px 15px
                rgba(250, 204, 21, 0.20);
        }


        /* =========================================================
           TEXTAREA
           ========================================================= */

        textarea {

            background:
                rgba(255, 255, 255, 0.08) !important;

            color:
                #ffffff !important;

            border:
                1px solid rgba(255, 255, 255, 0.25) !important;

            border-radius:
                12px !important;

            backdrop-filter:
                blur(8px);

            -webkit-backdrop-filter:
                blur(8px);
        }


        textarea::placeholder {

            color:
                rgba(255, 255, 255, 0.60) !important;
        }


        textarea:focus {

            background:
                rgba(255, 255, 255, 0.12) !important;

            color:
                #ffffff !important;

            border-color:
                #facc15 !important;

            box-shadow:
                0 0 0 0.15rem
                rgba(250, 204, 21, 0.18) !important;
        }


        /* =========================================================
           FORM CONTROLS
           ========================================================= */

        .form-control {

            background:
                rgba(255, 255, 255, 0.08) !important;

            color:
                #ffffff !important;

            border:
                1px solid rgba(255, 255, 255, 0.25) !important;

            border-radius:
                10px !important;
        }


        .form-control::placeholder {

            color:
                rgba(255, 255, 255, 0.60) !important;
        }


        /* =========================================================
           ALERTS
           ========================================================= */

        .alert {

            background:
                rgba(255, 255, 255, 0.09) !important;

            border:
                1px solid rgba(255, 255, 255, 0.22) !important;

            border-radius:
                14px !important;

            color:
                #ffffff !important;

            backdrop-filter:
                blur(12px);

            -webkit-backdrop-filter:
                blur(12px);
        }


        .alert-secondary {

            background:
                rgba(255, 255, 255, 0.08) !important;

            color:
                #ffffff !important;
        }


        .alert-info {

            background:
                rgba(14, 165, 233, 0.14) !important;

            border-color:
                rgba(125, 211, 252, 0.35) !important;

            color:
                #ffffff !important;
        }


        .alert-danger {

            background:
                rgba(220, 38, 38, 0.15) !important;

            border-color:
                rgba(248, 113, 113, 0.35) !important;

            color:
                #ffffff !important;
        }


        .alert-success {

            background:
                rgba(22, 163, 74, 0.16) !important;

            border-color:
                rgba(74, 222, 128, 0.35) !important;

            color:
                #ffffff !important;
        }


        /* =========================================================
           PRIMARY BUTTON
           ========================================================= */

        .btn-primary {

            background:
                #facc15 !important;

            border-color:
                #facc15 !important;

            color:
                #111827 !important;

            font-weight:
                700;

            border-radius:
                10px !important;

            box-shadow:
                0 4px 15px
                rgba(250, 204, 21, 0.15);
        }


        .btn-primary:hover {

            background:
                #fde047 !important;

            border-color:
                #fde047 !important;

            color:
                #111827 !important;
        }


        /* =========================================================
           OUTLINE BUTTONS
           ========================================================= */

        .btn-outline-light,
        .btn-outline-secondary {

            background:
                rgba(255, 255, 255, 0.08) !important;

            border-color:
                rgba(255, 255, 255, 0.35) !important;

            color:
                #ffffff !important;

            border-radius:
                10px !important;

            backdrop-filter:
                blur(8px);

            -webkit-backdrop-filter:
                blur(8px);
        }


        .btn-outline-light:hover,
        .btn-outline-secondary:hover {

            background:
                rgba(255, 255, 255, 0.18) !important;

            border-color:
                rgba(255, 255, 255, 0.55) !important;

            color:
                #ffffff !important;
        }


        /* =========================================================
           SUBMIT AREA
           ========================================================= */

        .submit-area {

            position:
                sticky;

            bottom:
                0;

            margin-top:
                24px;

            padding:
                16px;

            background:
                rgba(0, 0, 0, 0.28) !important;

            border:
                1px solid rgba(255, 255, 255, 0.22) !important;

            border-radius:
                14px;

            backdrop-filter:
                blur(16px);

            -webkit-backdrop-filter:
                blur(16px);

            box-shadow:
                0 -5px 20px
                rgba(0, 0, 0, 0.12);
        }


        /* =========================================================
           FOOTER
           ========================================================= */

        .feedback-container > .text-center {

            color:
                rgba(255, 255, 255, 0.65) !important;
        }


        /* =========================================================
           MOBILE
           ========================================================= */

        @media (max-width: 767.98px) {

            .student-navbar-inner {

                padding:
                    0 14px;
            }


            .student-brand {

                font-size:
                    17px;
            }


            .student-nav-links {

                gap:
                    5px;
            }


            .student-nav-links span {

                display:
                    none;
            }


            .student-nav-links a {

                padding:
                    6px 9px;

                font-size:
                    13px;
            }


            .feedback-container {

                margin-top:
                    15px;

                padding-left:
                    12px;

                padding-right:
                    12px;
            }


            .feedback-card {

                border-radius:
                    14px !important;
            }


            .feedback-card-inner {

                padding:
                    16px !important;
            }


            .question-card {

                padding:
                    17px;

                border-radius:
                    14px;
            }


            .rating-options {

                display:
                    grid;

                grid-template-columns:
                    1fr 1fr;
            }


            .rating-label {

                width:
                    100%;

                min-width:
                    0;
            }


            .submit-area {

                position:
                    static;
            }
        }


        @media (max-width: 400px) {

            .rating-options {

                grid-template-columns:
                    1fr;
            }
        }

    </style>

</head>

<body>


<!-- =============================================================
     STUDENT NAVBAR
     ============================================================= -->

<nav class="student-navbar">

    <div class="student-navbar-inner">

        <a
            href="<?= e(BASE_URL) ?>/student/dashboard.php"
            class="student-brand">

            CampusFeed - Student

        </a>


        <div class="student-nav-links">

            <span>
                Student
            </span>


            <a
                href="<?= e(BASE_URL) ?>/student/dashboard.php">

                Dashboard

            </a>


            <a
                href="<?= e(BASE_URL) ?>/logout.php"
                class="logout-link">

                Logout

            </a>

        </div>

    </div>

</nav>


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

                    <h3
                        class="mb-3"
                        style="color:#ffffff !important;">

                        Facility Feedback Submitted

                    </h3>

                    <p
                        class="text-secondary mb-4">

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

                        <div
                            class="col-12 col-md-4 mb-3 mb-md-0">

                            <strong>
                                Student
                            </strong>

                            <br>

                            <?= e($student['full_name']) ?>

                        </div>


                        <div
                            class="col-12 col-md-4 mb-3 mb-md-0">

                            <strong>
                                Enrollment No.
                            </strong>

                            <br>

                            <?= e($student['enrollment_no']) ?>

                        </div>


                        <div
                            class="col-12 col-md-4">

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

                        <strong>
                            Note:
                        </strong>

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


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>