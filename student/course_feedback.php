<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$user = currentUser();

$activation = null;
$student = null;
$courses = [];
$currentCourse = null;
$questions = [];
$ratingOptions = [];
$error = null;

/*
|--------------------------------------------------------------------------
| Find active Course Outcome feedback activation
|--------------------------------------------------------------------------
*/
$activationStmt = $pdo->prepare("
    SELECT
        a.activation_id,
        a.opens_at,
        a.closes_at,
        f.feedback_form_id,
        f.title,
        f.description,
        c.feedback_cycle_id,
        c.semester_id,
        c.name AS cycle_name,
        s.name AS semester_name,
        ay.label AS academic_year
    FROM FEEDBACK_FORM_ACTIVATIONS a
    INNER JOIN FEEDBACK_FORMS f
        ON f.feedback_form_id = a.feedback_form_id
    INNER JOIN FEEDBACK_TYPES ft
        ON ft.feedback_type_id = f.feedback_type_id
    INNER JOIN FEEDBACK_CYCLES c
        ON c.feedback_cycle_id = a.feedback_cycle_id
    INNER JOIN SEMESTERS s
        ON s.semester_id = c.semester_id
    INNER JOIN ACADEMIC_YEARS ay
        ON ay.academic_year_id = s.academic_year_id
    WHERE ft.code = 'COURSE_OUTCOME'
      AND ft.is_active = 1
      AND a.is_active = 1
      AND c.status = 'open'
      AND f.status IN ('published', 'open')
      AND NOW() BETWEEN a.opens_at AND a.closes_at
    ORDER BY a.activation_id DESC
    LIMIT 1
");

$activationStmt->execute();
$activation = $activationStmt->fetch();

if (!$activation) {
    $error = 'Course Outcome feedback is not currently available.';
}

/*
|--------------------------------------------------------------------------
| Get logged-in student's profile
|--------------------------------------------------------------------------
*/
if (!$error) {
    $studentStmt = $pdo->prepare("
        SELECT
            s.student_id,
            s.enrollment_no,
            s.full_name,
            s.section_id,
            sec.section_code,
            d.department_id,
            d.department_code,
            d.department_name
        FROM STUDENTS s
        INNER JOIN SECTIONS sec
            ON sec.section_id = s.section_id
        INNER JOIN DEPARTMENTS d
            ON d.department_id = sec.department_id
        WHERE s.user_id = :user_id
          AND s.status = 'active'
        LIMIT 1
    ");

    $studentStmt->execute([
        'user_id' => $user['user_id']
    ]);

    $student = $studentStmt->fetch();

    if (!$student) {
        $error = 'Student profile was not found.';
    }
}

/*
|--------------------------------------------------------------------------
| Get all courses assigned to this student for this feedback cycle
|--------------------------------------------------------------------------
*/
if (!$error) {
    $courseStmt = $pdo->prepare("
        SELECT
            co.course_offering_id,
            c.course_id,
            c.course_code,
            c.course_name,
            s.semester_number,
            ay.label AS academic_year,
            CASE
                WHEN fs.submission_id IS NOT NULL THEN 1
                ELSE 0
            END AS is_submitted
        FROM STUDENT_COURSE_ENROLLMENTS sce
        INNER JOIN COURSE_OFFERINGS co
            ON co.course_offering_id = sce.course_offering_id
        INNER JOIN COURSES c
            ON c.course_id = co.course_id
        INNER JOIN SEMESTERS s
            ON s.semester_id = co.semester_id
        INNER JOIN ACADEMIC_YEARS ay
            ON ay.academic_year_id = s.academic_year_id
        LEFT JOIN FEEDBACK_SUBMISSIONS fs
            ON fs.activation_id = :activation_id
           AND fs.submitted_by_user_id = :user_id
           AND fs.course_offering_id = co.course_offering_id
           AND fs.submission_status = 'submitted'
        WHERE sce.student_id = :student_id
          AND co.semester_id = :semester_id
          AND co.is_active = 1
          AND c.is_active = 1
        ORDER BY c.course_code
    ");

    $courseStmt->execute([
        'activation_id' => $activation['activation_id'],
        'user_id' => $user['user_id'],
        'student_id' => $student['student_id'],
        'semester_id' => $activation['semester_id']
    ]);

    $courses = $courseStmt->fetchAll();

    if (!$courses) {
        $error = 'No courses are currently assigned to you for this feedback cycle.';
    }
}

/*
|--------------------------------------------------------------------------
| Handle feedback submission
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } else {

        $courseOfferingId = (int) ($_POST['course_offering_id'] ?? 0);

        /*
        |------------------------------------------------------------------
        | Confirm selected course belongs to this student
        |------------------------------------------------------------------
        */
        $courseCheck = null;

        foreach ($courses as $course) {
            if ((int) $course['course_offering_id'] === $courseOfferingId) {
                $courseCheck = $course;
                break;
            }
        }

        if (!$courseCheck) {
            $error = 'Invalid course selection.';
        } elseif ((int) $courseCheck['is_submitted'] === 1) {
            $error = 'Feedback for this course has already been submitted.';
        }

        /*
        |------------------------------------------------------------------
        | Load questions
        |------------------------------------------------------------------
        */
        if (!$error) {
            $questionStmt = $pdo->prepare("
                SELECT
                    q.question_id,
                    q.rating_scale_id,
                    q.display_order,
                    q.weight,
                    q.question_type,
                    q.question_text,
                    q.is_required
                FROM FEEDBACK_QUESTIONS q
                WHERE q.feedback_form_id = :form_id
                  AND q.status = 'active'
                ORDER BY q.display_order
            ");

            $questionStmt->execute([
                'form_id' => $activation['feedback_form_id']
            ]);

            $questions = $questionStmt->fetchAll();

            /*
            |------------------------------------------------------------------
            | Load all rating options needed by this form
            |------------------------------------------------------------------
            */
            $scaleIds = [];

            foreach ($questions as $question) {
                if (!empty($question['rating_scale_id'])) {
                    $scaleIds[] = (int) $question['rating_scale_id'];
                }
            }

            $scaleIds = array_values(array_unique($scaleIds));

            $optionsByScale = [];

            if ($scaleIds) {
                $placeholders = implode(',', array_fill(0, count($scaleIds), '?'));

                $optionStmt = $pdo->prepare("
                    SELECT
                        option_id,
                        rating_scale_id,
                        option_label,
                        display_order
                    FROM RATING_SCALE_OPTIONS
                    WHERE rating_scale_id IN ($placeholders)
                      AND is_active = 1
                    ORDER BY rating_scale_id, display_order
                ");

                $optionStmt->execute($scaleIds);

                foreach ($optionStmt->fetchAll() as $option) {
                    $optionsByScale[(int) $option['rating_scale_id']][] = $option;
                }
            }

            /*
            |------------------------------------------------------------------
            | Validate every answer
            |------------------------------------------------------------------
            */
            foreach ($questions as $question) {

                $questionId = (int) $question['question_id'];
                $questionType = $question['question_type'];
                $required = (int) $question['is_required'] === 1;

                if ($questionType === 'rating') {

                    $fieldName = 'rating_' . $questionId;
                    $selectedOption = (int) ($_POST[$fieldName] ?? 0);

                    if ($required && $selectedOption <= 0) {
                        $error = 'Please answer all required rating questions.';
                        break;
                    }

                    if ($selectedOption > 0) {

                        $validOption = false;

                        foreach (
                            $optionsByScale[(int) $question['rating_scale_id']] ?? []
                            as $option
                        ) {
                            if ((int) $option['option_id'] === $selectedOption) {
                                $validOption = true;
                                break;
                            }
                        }

                        if (!$validOption) {
                            $error = 'Invalid rating option submitted.';
                            break;
                        }
                    }

                } elseif ($questionType === 'text') {

                    $fieldName = 'text_' . $questionId;
                    $text = trim($_POST[$fieldName] ?? '');

                    if ($required && $text === '') {
                        $error = 'Please answer all required questions.';
                        break;
                    }
                }
            }
        }

        /*
        |------------------------------------------------------------------
        | Save submission
        |------------------------------------------------------------------
        */
        if (!$error) {

            try {

                $pdo->beginTransaction();

                /*
                | Prevent duplicate submission even if the browser submits twice.
                */
                $duplicateStmt = $pdo->prepare("
                    SELECT submission_id
                    FROM FEEDBACK_SUBMISSIONS
                    WHERE activation_id = :activation_id
                      AND submitted_by_user_id = :user_id
                      AND course_offering_id = :course_offering_id
                      AND submission_status = 'submitted'
                    LIMIT 1
                ");

                $duplicateStmt->execute([
                    'activation_id' => $activation['activation_id'],
                    'user_id' => $user['user_id'],
                    'course_offering_id' => $courseOfferingId
                ]);

                if ($duplicateStmt->fetch()) {
                    throw new Exception('Feedback for this course has already been submitted.');
                }

                /*
                | Create submission
                */
                $submissionStmt = $pdo->prepare("
                    INSERT INTO FEEDBACK_SUBMISSIONS (
                        activation_id,
                        submitted_by_user_id,
                        department_id,
                        section_id,
                        course_offering_id,
                        submission_status,
                        is_historical_import
                    )
                    VALUES (
                        :activation_id,
                        :user_id,
                        :department_id,
                        :section_id,
                        :course_offering_id,
                        'submitted',
                        0
                    )
                ");

                $submissionStmt->execute([
                    'activation_id' => $activation['activation_id'],
                    'user_id' => $user['user_id'],
                    'department_id' => $student['department_id'],
                    'section_id' => $student['section_id'],
                    'course_offering_id' => $courseOfferingId
                ]);

                $submissionId = (int) $pdo->lastInsertId();

                /*
                | Save responses
                */
                $responseStmt = $pdo->prepare("
                    INSERT INTO FEEDBACK_RESPONSES (
                        submission_id,
                        question_id,
                        rating_option_id,
                        response_text,
                        response_label_snapshot
                    )
                    VALUES (
                        :submission_id,
                        :question_id,
                        :rating_option_id,
                        :response_text,
                        :response_label_snapshot
                    )
                ");

                foreach ($questions as $question) {

                    $questionId = (int) $question['question_id'];

                    if ($question['question_type'] === 'rating') {

                        $optionId = (int) ($_POST['rating_' . $questionId] ?? 0);

                        if ($optionId > 0) {

                            $label = null;

                            foreach (
                                $optionsByScale[(int) $question['rating_scale_id']] ?? []
                                as $option
                            ) {
                                if ((int) $option['option_id'] === $optionId) {
                                    $label = $option['option_label'];
                                    break;
                                }
                            }

                            $responseStmt->execute([
                                'submission_id' => $submissionId,
                                'question_id' => $questionId,
                                'rating_option_id' => $optionId,
                                'response_text' => null,
                                'response_label_snapshot' => $label
                            ]);
                        }

                    } else {

                        $text = trim($_POST['text_' . $questionId] ?? '');

                        if ($text !== '') {
                            $responseStmt->execute([
                                'submission_id' => $submissionId,
                                'question_id' => $questionId,
                                'rating_option_id' => null,
                                'response_text' => $text,
                                'response_label_snapshot' => null
                            ]);
                        }
                    }
                }

                $pdo->commit();

                setFlash(
                    'success',
                    'Feedback submitted for ' .
                    $courseCheck['course_code'] . ' - ' .
                    $courseCheck['course_name'] . '.'
                );

                /*
                | Automatically reload the page.
                | The next unsubmitted course will be selected automatically.
                */
                redirect(BASE_URL . '/student/course_feedback.php');

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Select the first course that has NOT been submitted
|--------------------------------------------------------------------------
*/
if (!$error && $courses) {

    foreach ($courses as $course) {
        if ((int) $course['is_submitted'] === 0) {
            $currentCourse = $course;
            break;
        }
    }
}

/*
|--------------------------------------------------------------------------
| All courses completed
|--------------------------------------------------------------------------
*/
$completedCount = 0;

foreach ($courses as $course) {
    if ((int) $course['is_submitted'] === 1) {
        $completedCount++;
    }
}

$totalCourses = count($courses);

if (!$error && !$currentCourse && $totalCourses > 0) {
    $allCompleted = true;
} else {
    $allCompleted = false;
}

/*
|--------------------------------------------------------------------------
| Load questions for current course
|--------------------------------------------------------------------------
*/
if (!$error && $currentCourse) {

    $questionStmt = $pdo->prepare("
        SELECT
            q.question_id,
            q.rating_scale_id,
            q.display_order,
            q.weight,
            q.question_type,
            q.question_text,
            q.is_required,
            rs.name AS rating_scale_name
        FROM FEEDBACK_QUESTIONS q
        LEFT JOIN RATING_SCALES rs
            ON rs.rating_scale_id = q.rating_scale_id
        WHERE q.feedback_form_id = :form_id
          AND q.status = 'active'
        ORDER BY q.display_order
    ");

    $questionStmt->execute([
        'form_id' => $activation['feedback_form_id']
    ]);

    $questions = $questionStmt->fetchAll();

    $scaleIds = [];

    foreach ($questions as $question) {
        if (!empty($question['rating_scale_id'])) {
            $scaleIds[] = (int) $question['rating_scale_id'];
        }
    }

    $scaleIds = array_values(array_unique($scaleIds));

    if ($scaleIds) {

        $placeholders = implode(',', array_fill(0, count($scaleIds), '?'));

        $optionStmt = $pdo->prepare("
            SELECT
                option_id,
                rating_scale_id,
                option_label,
                display_order
            FROM RATING_SCALE_OPTIONS
            WHERE rating_scale_id IN ($placeholders)
              AND is_active = 1
            ORDER BY rating_scale_id, display_order
        ");

        $optionStmt->execute($scaleIds);

        foreach ($optionStmt->fetchAll() as $option) {
            $ratingOptions[(int) $option['rating_scale_id']][] = $option;
        }
    }
}

$flash = getFlash();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Outcome Feedback - <?= e(APP_NAME) ?></title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        /* =========================================================
           COURSE FEEDBACK - FROSTED GLASS DESIGN
           CSS ONLY
           ========================================================= */

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;

            background:
                linear-gradient(
                    rgba(0, 0, 0, 0.22),
                    rgba(0, 0, 0, 0.38)
                ),
                url("../assets/campus-background.jpg")
                center center / cover fixed no-repeat !important;

            color: #ffffff !important;
        }

        /* =========================================================
           NAVBAR
           ========================================================= */

        .navbar {
            background: rgba(255, 255, 255, 0.10) !important;

            border-bottom: 1px solid rgba(255, 255, 255, 0.25) !important;

            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);

            box-shadow:
                0 8px 30px rgba(0, 0, 0, 0.20);
        }

        .navbar-brand,
        .nav-link {
            color: #ffffff !important;
        }

        .navbar-brand {
            font-weight: 700;
        }

        .navbar-brand:hover {
            color: #ffd84d !important;
        }

        .navbar span {
            color: #ffffff !important;
        }

        /* =========================================================
           CONTAINER
           ========================================================= */

        .container {
            max-width: 1100px;
        }

        /* =========================================================
           HEADINGS
           ========================================================= */

        h1,
        h2,
        h3 {
            color: #ffffff !important;
            font-weight: 700;
        }

        /* =========================================================
           MUTED TEXT
           ========================================================= */

        .muted {
            color: rgba(255, 255, 255, 0.78) !important;
        }

        /* =========================================================
           GLASS CARDS
           ========================================================= */

        .card {
            background: rgba(255, 255, 255, 0.11) !important;

            border: 1px solid rgba(255, 255, 255, 0.28) !important;

            color: #ffffff !important;

            border-radius: 18px !important;

            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);

            box-shadow:
                0 12px 40px rgba(0, 0, 0, 0.20),
                inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }

        /* =========================================================
           QUESTION CARDS
           ========================================================= */

        .question-card {
            background: rgba(255, 255, 255, 0.075) !important;

            border: 1px solid rgba(255, 255, 255, 0.23) !important;

            color: #ffffff !important;

            border-radius: 16px !important;

            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);

            transition:
                background 0.2s ease,
                border-color 0.2s ease;
        }

        .question-card:hover {
            background: rgba(255, 255, 255, 0.12) !important;

            border-color: rgba(255, 216, 77, 0.45) !important;
        }

        .question-card label {
            color: #ffffff !important;
        }

        /* =========================================================
           RADIO BUTTONS
           ========================================================= */

        .form-check-input {
            background-color: rgba(255, 255, 255, 0.10) !important;

            border: 1px solid rgba(255, 255, 255, 0.55) !important;

            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #ffd84d !important;

            border-color: #ffd84d !important;
        }

        .form-check-input:focus {
            border-color: #ffd84d !important;

            box-shadow:
                0 0 0 0.2rem rgba(255, 216, 77, 0.18) !important;
        }

        .form-check-label {
            color: #ffffff !important;

            cursor: pointer;
        }

        .form-check-label:hover {
            color: #ffd84d !important;
        }

        /* =========================================================
           TEXTAREA
           ========================================================= */

        .form-control,
        .form-select {
            background: rgba(255, 255, 255, 0.08) !important;

            color: #ffffff !important;

            border: 1px solid rgba(255, 255, 255, 0.25) !important;

            border-radius: 12px !important;

            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.12) !important;

            color: #ffffff !important;

            border-color: #ffd84d !important;

            box-shadow:
                0 0 0 0.2rem rgba(255, 216, 77, 0.15) !important;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.55) !important;
        }

        /* =========================================================
           PROGRESS
           ========================================================= */

        .progress {
            height: 12px !important;

            background: rgba(255, 255, 255, 0.10) !important;

            border: 1px solid rgba(255, 255, 255, 0.16);

            border-radius: 20px !important;

            overflow: hidden;
        }

        .progress-bar {
            background: linear-gradient(
                90deg,
                #ffd84d,
                #ffc107
            ) !important;

            border-radius: 20px;

            box-shadow:
                0 0 14px rgba(255, 216, 77, 0.35);
        }

        /* =========================================================
           PRIMARY BUTTON
           ========================================================= */

        .btn-primary {
            background: #ffd84d !important;

            border-color: #ffd84d !important;

            color: #171717 !important;

            font-weight: 700;

            border-radius: 12px !important;

            box-shadow:
                0 6px 18px rgba(255, 216, 77, 0.18);

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .btn-primary:hover {
            background: #ffe477 !important;

            border-color: #ffe477 !important;

            color: #111111 !important;

            transform: translateY(-2px);

            box-shadow:
                0 10px 26px rgba(255, 216, 77, 0.25);
        }

        /* =========================================================
           DASHBOARD BUTTON
           ========================================================= */

        .btn-outline-light {
            color: #ffffff !important;

            border-color: rgba(255, 255, 255, 0.50) !important;

            border-radius: 10px !important;
        }

        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.14) !important;

            border-color: #ffffff !important;

            color: #ffffff !important;
        }

        /* =========================================================
           LOGOUT BUTTON
           ========================================================= */

        .btn-outline-danger {
            color: #ffb3b3 !important;

            border-color: rgba(255, 100, 100, 0.60) !important;

            border-radius: 10px !important;
        }

        .btn-outline-danger:hover {
            background: rgba(220, 53, 69, 0.18) !important;

            border-color: #ff7777 !important;

            color: #ffffff !important;
        }

        /* =========================================================
           ALERTS
           ========================================================= */

        .alert {
            border-radius: 14px !important;

            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.18) !important;

            border: 1px solid rgba(255, 120, 120, 0.35) !important;

            color: #ffffff !important;
        }

        .alert-success {
            background: rgba(25, 135, 84, 0.20) !important;

            border: 1px solid rgba(100, 220, 160, 0.35) !important;

            color: #ffffff !important;
        }

        /* =========================================================
           REQUIRED STAR
           ========================================================= */

        .text-danger {
            color: #ff9999 !important;
        }

        /* =========================================================
           RATING SCALE
           ========================================================= */

        small.muted {
            color: rgba(255, 255, 255, 0.62) !important;
        }

        /* =========================================================
           MOBILE
           ========================================================= */

        @media (max-width: 768px) {

            .navbar .container-fluid {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }

            .navbar-brand {
                font-size: 15px;
            }

            .navbar .d-flex > span {
                display: none;
            }

            h1 {
                font-size: 28px;
            }

            h2 {
                font-size: 22px;
            }

            h3 {
                font-size: 20px;
            }

            .card {
                border-radius: 15px !important;
            }

            .question-card {
                padding: 18px !important;
            }

            .btn-lg {
                width: 100%;
            }
        }

        /* =========================================================
           SMALL MOBILE
           ========================================================= */

        @media (max-width: 480px) {

            .navbar-brand {
                font-size: 14px;
            }

            .navbar .btn {
                font-size: 12px;
                padding: 6px 9px;
            }

            .container {
                padding-left: 14px;
                padding-right: 14px;
            }

            h1 {
                font-size: 24px;
            }

            .card {
                padding: 18px !important;
            }

            .question-card {
                padding: 15px !important;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="<?= BASE_URL ?>/student/dashboard.php">
            <?= e(APP_NAME) ?> - Student
        </a>

        <div class="d-flex align-items-center gap-3">
            <span><?= e($user['full_name'] ?? 'Student') ?></span>

            <a
                href="<?= BASE_URL ?>/student/dashboard.php"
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

    <h1 class="mb-2">Course Outcome Feedback</h1>

    <p class="muted mb-4">
        Complete feedback for all your assigned courses.
        After submitting one course, the next course will open automatically.
    </p>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php elseif ($allCompleted): ?>

        <div class="card p-5 text-center">

            <h2 class="mb-3">All Course Feedback Completed 🎉</h2>

            <p class="muted mb-4">
                You have successfully submitted feedback for all
                <?= e($totalCourses) ?> assigned courses.
            </p>

            <div>
                <a
                    href="<?= BASE_URL ?>/student/dashboard.php"
                    class="btn btn-primary"
                >
                    Back to Dashboard
                </a>
            </div>

        </div>

    <?php elseif ($currentCourse): ?>

        <?php
        $currentNumber = $completedCount + 1;
        $progress = $totalCourses > 0
            ? ($completedCount / $totalCourses) * 100
            : 0;
        ?>

        <!-- Progress -->
        <div class="card p-4 mb-4">

            <div class="d-flex justify-content-between mb-2">
                <strong>
                    Course <?= e($currentNumber) ?> of <?= e($totalCourses) ?>
                </strong>

                <span class="muted">
                    <?= e($completedCount) ?> completed
                </span>
            </div>

            <div class="progress">
                <div
                    class="progress-bar bg-success"
                    role="progressbar"
                    style="width: <?= e($progress) ?>%;"
                ></div>
            </div>

        </div>

        <!-- Current Course -->
        <div class="card p-4 mb-4">

            <h2 class="mb-2">
                <?= e($currentCourse['course_code']) ?>
                -
                <?= e($currentCourse['course_name']) ?>
            </h2>

            <p class="muted mb-0">
                Semester <?= e($currentCourse['semester_number']) ?>
                |
                Academic Year <?= e($currentCourse['academic_year']) ?>
            </p>

        </div>

        <!-- Feedback Form -->
        <form method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="course_offering_id"
                value="<?= e($currentCourse['course_offering_id']) ?>"
            >

            <div class="card p-4 mb-4">

                <h3 class="mb-2">
                    <?= e($activation['title']) ?>
                </h3>

                <?php if (!empty($activation['description'])): ?>
                    <p class="muted">
                        <?= e($activation['description']) ?>
                    </p>
                <?php endif; ?>

                <p class="muted mb-0">
                    Feedback window:
                    <?= e($activation['opens_at']) ?>
                    to
                    <?= e($activation['closes_at']) ?>
                </p>

            </div>

            <div class="card p-4">

                <h3 class="mb-4">Feedback Questions</h3>

                <?php foreach ($questions as $question): ?>

                    <div class="question-card rounded p-4 mb-3">

                        <label class="fw-bold mb-3 d-block">

                            <?= e($question['display_order']) ?>.
                            <?= e($question['question_text']) ?>

                            <?php if ((int) $question['is_required'] === 1): ?>
                                <span class="text-danger">*</span>
                            <?php endif; ?>

                        </label>

                        <?php if ($question['question_type'] === 'rating'): ?>

                            <div class="d-flex flex-wrap gap-4">

                                <?php
                                $options =
                                    $ratingOptions[(int) $question['rating_scale_id']]
                                    ?? [];
                                ?>

                                <?php foreach ($options as $option): ?>

                                    <div class="form-check">

                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="rating_<?= e($question['question_id']) ?>"
                                            id="option_<?= e($question['question_id']) ?>_<?= e($option['option_id']) ?>"
                                            value="<?= e($option['option_id']) ?>"
                                        >

                                        <label
                                            class="form-check-label"
                                            for="option_<?= e($question['question_id']) ?>_<?= e($option['option_id']) ?>"
                                        >
                                            <?= e($option['option_label']) ?>
                                        </label>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                            <?php if (!empty($question['rating_scale_name'])): ?>
                                <small class="muted d-block mt-3">
                                    Rating scale:
                                    <?= e($question['rating_scale_name']) ?>
                                </small>
                            <?php endif; ?>

                        <?php else: ?>

                            <textarea
                                class="form-control"
                                name="text_<?= e($question['question_id']) ?>"
                                rows="4"
                                placeholder="Enter your feedback..."
                            ></textarea>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

                <div class="text-end mt-4">

                    <button
                        type="submit"
                        class="btn btn-primary btn-lg"
                    >
                        Submit & Continue to Next Course
                    </button>

                </div>

            </div>

        </form>

    <?php endif; ?>

</div>

</body>
</html>