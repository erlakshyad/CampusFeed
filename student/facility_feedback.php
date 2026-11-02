<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$user = currentUser();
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
    LEFT JOIN SECTIONS sec ON sec.section_id = s.section_id
    LEFT JOIN DEPARTMENTS d ON d.department_id = sec.department_id
    WHERE s.user_id = ?
    LIMIT 1
");
$studentStmt->execute([$user['user_id']]);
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
    INNER JOIN FEEDBACK_FORMS f ON f.feedback_form_id = a.feedback_form_id
    INNER JOIN FEEDBACK_TYPES ft ON ft.feedback_type_id = f.feedback_type_id
    INNER JOIN FEEDBACK_CYCLES c ON c.feedback_cycle_id = a.feedback_cycle_id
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

if (!$activation) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facility Feedback - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">
    <style>
        html, body {
            min-height: 100vh;
            margin: 0 !important;
            padding: 0 !important;
            background: linear-gradient(rgba(0, 0, 0, 0.48), rgba(0, 0, 0, 0.58)),
                        url("../assets/campus-background.jpg") center center / cover fixed no-repeat !important;
            color: #ffffff !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .message-card {
            max-width: 650px;
            margin: 80px auto;
            background: rgba(255, 255, 255, 0.10) !important;
            border: 1px solid rgba(255, 255, 255, 0.20) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.22) !important;
            padding: 40px;
            text-align: center;
            color: #ffffff !important;
        }
        .btn-warning-solid {
            background: #ffc107 !important;
            border: 1px solid #ffc107 !important;
            color: #000000 !important;
            font-weight: 700 !important;
            border-radius: 10px !important;
            min-height: 45px;
            padding: 10px 24px;
            transition: 0.2s ease;
        }
        .btn-warning-solid:hover {
            background: #ffca2c !important;
            border-color: #ffca2c !important;
            color: #000000 !important;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="message-card">
            <h2 class="mb-3 text-white fw-bold">Facility Feedback</h2>
            <p class="text-white-50 mb-4">There is currently no active Institute Facility Feedback form available.</p>
            <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-warning-solid">Back to Dashboard</a>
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
    SELECT submission_id, submitted_at
    FROM FEEDBACK_SUBMISSIONS
    WHERE activation_id = ?
      AND submitted_by_user_id = ?
      AND course_offering_id IS NULL
    LIMIT 1
");
$existingStmt->execute([$activation['activation_id'], $user['user_id']]);
$existingSubmission = $existingStmt->fetch();

/*
|--------------------------------------------------------------------------
| Load Facility Feedback Questions (Strictly Ordered 1 to 20)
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
    LEFT JOIN FACILITIES f ON f.facility_id = q.facility_id
    WHERE q.feedback_form_id = ?
      AND q.status = 'active'
    ORDER BY
        q.display_order ASC,
        q.question_id ASC
");
$questionsStmt->execute([$activation['feedback_form_id']]);
$questions = $questionsStmt->fetchAll();

if (!$questions) {
    die('No active questions are configured for this feedback form.');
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
        $scaleIds[] = (int) $question['rating_scale_id'];
    }
}
$scaleIds = array_values(array_unique($scaleIds));

if ($scaleIds) {
    $placeholders = implode(',', array_fill(0, count($scaleIds), '?'));
    $optionsStmt = $pdo->prepare("
        SELECT option_id, rating_scale_id, option_label, display_order
        FROM RATING_SCALE_OPTIONS
        WHERE rating_scale_id IN ($placeholders)
          AND is_active = 1
        ORDER BY rating_scale_id, display_order
    ");
    $optionsStmt->execute($scaleIds);

    foreach ($optionsStmt->fetchAll() as $option) {
        $ratingOptions[(int) $option['rating_scale_id']][] = $option;
    }
}

/*
|--------------------------------------------------------------------------
| Handle Form Submission
|--------------------------------------------------------------------------
*/
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }
    if ($existingSubmission) {
        $errors[] = 'You have already submitted Facility Feedback for this cycle.';
    }

    $answers = $_POST['answers'] ?? [];
    if (!is_array($answers)) {
        $answers = [];
    }

    foreach ($questions as $question) {
        $questionId = (int) $question['question_id'];
        $questionType = $question['question_type'];
        $isRequired = (bool) $question['is_required'];

        if ($questionType === 'rating') {
            $selectedOption = $answers[$questionId] ?? '';
            if ($isRequired && $selectedOption === '') {
                $errors[] = 'Please answer all required rating questions.';
                continue;
            }
            if ($selectedOption !== '') {
                $selectedOptionId = (int) $selectedOption;
                $validOption = false;
                foreach ($ratingOptions[(int) $question['rating_scale_id']] ?? [] as $option) {
                    if ((int) $option['option_id'] === $selectedOptionId) {
                        $validOption = true;
                        break;
                    }
                }
                if (!$validOption) {
                    $errors[] = 'One or more selected rating options are invalid.';
                }
            }
        } elseif ($questionType === 'text') {
            $text = trim((string) ($answers[$questionId] ?? ''));
            if ($isRequired && $text === '') {
                $errors[] = 'Please answer all required text questions.';
            }
            if (mb_strlen($text) > 5000) {
                $errors[] = 'Suggestion text is too long.';
            }
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $duplicateStmt = $pdo->prepare("
                SELECT submission_id
                FROM FEEDBACK_SUBMISSIONS
                WHERE activation_id = ?
                  AND submitted_by_user_id = ?
                  AND course_offering_id IS NULL
                LIMIT 1
            ");
            $duplicateStmt->execute([$activation['activation_id'], $user['user_id']]);

            if ($duplicateStmt->fetch()) {
                throw new RuntimeException('You have already submitted Facility Feedback for this cycle.');
            }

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
                ) VALUES (?, ?, ?, ?, NULL, 'submitted', 0, NOW())
            ");
            $submissionStmt->execute([
                $activation['activation_id'],
                $user['user_id'],
                $student['department_id'] ?: null,
                $student['section_id'] ?: null
            ]);

            $submissionId = $pdo->lastInsertId();

            $responseStmt = $pdo->prepare("
                INSERT INTO FEEDBACK_RESPONSES (
                    submission_id,
                    question_id,
                    rating_option_id,
                    response_text,
                    response_label_snapshot,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ");

            foreach ($questions as $question) {
                $questionId = (int) $question['question_id'];

                if ($question['question_type'] === 'rating') {
                    $selectedOption = $answers[$questionId] ?? '';
                    if ($selectedOption === '') {
                        continue;
                    }
                    $selectedOptionId = (int) $selectedOption;
                    $selectedLabel = null;

                    foreach ($ratingOptions[(int) $question['rating_scale_id']] ?? [] as $option) {
                        if ((int) $option['option_id'] === $selectedOptionId) {
                            $selectedLabel = $option['option_label'];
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
                } elseif ($question['question_type'] === 'text') {
                    $text = trim((string) ($answers[$questionId] ?? ''));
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

            $pdo->commit();

            setFlash('success', 'Facility feedback submitted successfully. Thank you for your feedback.');
            header('Location: ' . BASE_URL . '/student/facility_feedback.php');
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facility Feedback - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">
    <style>
        html, body {
            min-height: 100vh;
            margin: 0 !important;
            padding: 0 !important;
            background: linear-gradient(rgba(0, 0, 0, 0.48), rgba(0, 0, 0, 0.58)),
                        url("../assets/campus-background.jpg") center center / cover fixed no-repeat !important;
            color: #ffffff !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: rgba(0, 0, 0, 0.35) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
        }
        .feedback-container {
            max-width: 1050px;
            margin: 0 auto !important;
            padding: 35px 12px 40px !important;
        }
        .feedback-card, .student-info, .question-card, .glass-box, .submit-area {
            background: rgba(255, 255, 255, 0.10) !important;
            border: 1px solid rgba(255, 255, 255, 0.20) !important;
            border-radius: 18px !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.22) !important;
            color: #ffffff !important;
        }
        .student-info, .glass-box {
            border-radius: 14px !important;
            padding: 18px;
            background: rgba(255, 255, 255, 0.06) !important;
        }
        .question-card {
            border-radius: 14px !important;
            padding: 22px;
            margin-bottom: 16px;
            background: rgba(255, 255, 255, 0.06) !important;
        }
        .question-number {
            color: #ffc107;
            font-weight: 700;
        }
        .required {
            color: #ff8787;
        }
        .facility-heading {
            color: #ffc107;
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .facility-code {
            color: rgba(255, 255, 255, 0.65);
            font-size: 0.82rem;
        }
        .rating-options {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 15px;
        }
        .rating-option {
            cursor: pointer;
            flex: 1;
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
            width: 100%;
            min-height: 44px;
            padding: 10px 14px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            color: #ffffff;
            background: rgba(0, 0, 0, 0.25);
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .rating-label:hover {
            border-color: #ffc107;
        }
        .rating-option input:checked + .rating-label {
            background: #ffc107 !important;
            border-color: #ffc107 !important;
            color: #000000 !important;
            font-weight: 700;
        }
        textarea {
            background: rgba(0, 0, 0, 0.25) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            border-radius: 10px !important;
        }
        textarea:focus {
            background: rgba(0, 0, 0, 0.35) !important;
            border-color: #ffc107 !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.20) !important;
        }
        textarea::placeholder {
            color: rgba(255, 255, 255, 0.5) !important;
        }
        .submit-area {
            position: static !important;
            margin-top: 24px;
            padding: 18px 22px;
            background: rgba(255, 255, 255, 0.08) !important;
            border-radius: 14px !important;
        }
        .btn-warning-solid {
            background: #ffc107 !important;
            border: 1px solid #ffc107 !important;
            color: #000000 !important;
            font-weight: 700 !important;
            border-radius: 10px !important;
            min-height: 45px;
            padding: 10px 24px;
            transition: 0.2s ease;
        }
        .btn-warning-solid:hover {
            background: #ffca2c !important;
            border-color: #ffca2c !important;
            color: #000000 !important;
            transform: translateY(-1px);
        }
        .btn-outline-light {
            border-radius: 9px !important;
        }
        @media (max-width: 767.98px) {
            .feedback-container { padding-top: 15px !important; }
            .feedback-card { border-radius: 12px; }
            .feedback-card-inner { padding: 16px !important; }
            .question-card { padding: 17px; }
            .rating-options { display: grid; grid-template-columns: 1fr 1fr; }
            .rating-label { width: 100%; min-width: 0; }
        }
        @media (max-width: 400px) {
            .rating-options { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold text-white" href="<?= BASE_URL ?>/student/dashboard.php">
            <?= e(APP_NAME) ?> - Student
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50"><?= e($user['full_name'] ?? 'Student') ?></span>
            <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container feedback-container">

    <div class="d-flex justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1 text-white fw-bold">Institute Facility Feedback</h2>
            <div class="text-white-50"><?= e($activation['cycle_name']) ?></div>
        </div>
        <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-outline-light">Dashboard</a>
    </div>

    <div class="feedback-card">
        <div class="feedback-card-inner p-4">

            <?php if ($flash): ?>
                <div class="glass-box mb-4 alert-dismissible fade show" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if ($existingSubmission): ?>

                <div class="text-center py-5">
                    <div class="display-4 mb-3">✅</div>
                    <h3 class="text-white mb-3 fw-bold">Facility Feedback Submitted</h3>
                    <p class="text-white-50 mb-4">
                        You have already submitted Institute Facility Feedback for this feedback cycle.<br>
                        Thank you for your feedback.
                    </p>
                    <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-warning-solid">Back to Dashboard</a>
                </div>

            <?php else: ?>

                <div class="student-info mb-4">
                    <div class="row">
                        <div class="col-12 col-md-4 mb-3 mb-md-0">
                            <strong class="text-white">Student</strong><br>
                            <span class="text-white-50"><?= e($student['full_name']) ?></span>
                        </div>
                        <div class="col-12 col-md-4 mb-3 mb-md-0">
                            <strong class="text-white">Enrollment No.</strong><br>
                            <span class="text-white-50"><?= e($student['enrollment_no']) ?></span>
                        </div>
                        <div class="col-12 col-md-4">
                            <strong class="text-white">Department</strong><br>
                            <span class="text-white-50"><?= e($student['department_name'] ?: 'N/A') ?></span>
                        </div>
                    </div>
                </div>

                <?php if ($activation['form_description']): ?>
                    <div class="glass-box mb-4">
                        <?= nl2br(e($activation['form_description'])) ?>
                    </div>
                <?php endif; ?>

                <?php if ($errors): ?>
                    <div class="alert alert-danger bg-danger text-white border-0">
                        <?php foreach (array_unique($errors) as $error): ?>
                            <div><?= e($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="facilityFeedbackForm">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                    <?php $currentFacilityId = null; ?>

                    <?php foreach ($questions as $question): ?>

                        <?php
                        $facilityId = $question['facility_id'];
                        if ($facilityId !== null && $facilityId !== $currentFacilityId):
                            $currentFacilityId = $facilityId;
                        ?>
                            <div class="mt-4 mb-3">
                                <div class="facility-heading">
                                    <?= e($question['facility_name'] ?: 'Facility') ?>
                                </div>
                                <?php if ($question['facility_code']): ?>
                                    <div class="facility-code"><?= e($question['facility_code']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($facilityId === null && $currentFacilityId !== 'general'): ?>
                            <?php $currentFacilityId = 'general'; ?>
                            <div class="mt-4 mb-3">
                                <div class="facility-heading">General Suggestions</div>
                            </div>
                        <?php endif; ?>

                        <div class="question-card">
                            <div class="mb-2">
                                <span class="question-number">Q<?= (int) $question['display_order'] ?>.</span>
                                <span class="ms-2 text-white fw-medium"><?= e($question['question_text']) ?></span>
                                <?php if ($question['is_required']): ?>
                                    <span class="required">*</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($question['question_type'] === 'rating'): ?>
                                <?php $options = $ratingOptions[(int) $question['rating_scale_id']] ?? []; ?>
                                <div class="rating-options">
                                    <?php foreach ($options as $option): ?>
                                        <label class="rating-option">
                                            <input
                                                type="radio"
                                                name="answers[<?= (int) $question['question_id'] ?>]"
                                                value="<?= (int) $option['option_id'] ?>"
                                                <?= (isset($_POST['answers'][$question['question_id']]) && (int) $_POST['answers'][$question['question_id']] === (int) $option['option_id']) ? 'checked' : '' ?>
                                            >
                                            <span class="rating-label"><?= e($option['option_label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($question['question_type'] === 'text'): ?>
                                <textarea
                                    name="answers[<?= (int) $question['question_id'] ?>]"
                                    class="form-control mt-3"
                                    rows="4"
                                    maxlength="5000"
                                    placeholder="Enter your suggestions..."
                                ><?= e($_POST['answers'][$question['question_id']] ?? '') ?></textarea>
                            <?php endif; ?>
                        </div>

                    <?php endforeach; ?>

                    <div class="glass-box mt-4">
                        <strong>Note:</strong> Please provide your honest feedback about the institute facilities. Questions marked with <span class="required">*</span> are required.
                    </div>

                    <div class="submit-area">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3">
                            <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-outline-light">Cancel</a>
                            <button type="submit" class="btn btn-warning-solid btn-lg" id="submitFacilityFeedbackButton">
                                Submit Facility Feedback
                            </button>
                        </div>
                    </div>

                </form>

            <?php endif; ?>

        </div>
    </div>

    <div class="text-center text-white-50 small pt-4 pb-2">
        <?= e(APP_NAME) ?> &middot; Institute Facility Feedback
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('facilityFeedbackForm')?.addEventListener('submit', function () {
    const button = document.getElementById('submitFacilityFeedbackButton');
    if (button) {
        button.disabled = true;
        button.innerText = 'Submitting...';
    }
});
</script>

</body>
</html>