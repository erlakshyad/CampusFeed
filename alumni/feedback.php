<?php

// Load application configuration.
require_once __DIR__ . '/../config/app.php';

// Load database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions.
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in alumni can submit feedback.
requireRole('alumni');

$user = currentUser();
$activation_id = isset($_GET['activation_id']) ? (int)$_GET['activation_id'] : (int)($_POST['activation_id'] ?? 0);
$submittedSuccessfully = false;

if ($activation_id <= 0) {
    setFlash('danger', 'Invalid feedback form activation requested.');
    redirect(BASE_URL . '/alumni/dashboard.php');
}

try {
    // 1. Fetch form activation & verify availability
    $formStmt = $pdo->prepare(
        'SELECT 
            ffa.activation_id,
            ffa.feedback_form_id,
            ffa.opens_at,
            ffa.closes_at,
            ffa.is_active,
            ff.title,
            ff.description,
            ft.code AS feedback_type_code
        FROM FEEDBACK_FORM_ACTIVATIONS ffa
        JOIN FEEDBACK_FORMS ff ON ffa.feedback_form_id = ff.feedback_form_id
        JOIN FEEDBACK_TYPES ft ON ff.feedback_type_id = ft.feedback_type_id
        WHERE ffa.activation_id = :aid
        LIMIT 1'
    );
    $formStmt->execute([':aid' => $activation_id]);
    $activation = $formStmt->fetch();

    if (!$activation || (int)$activation['is_active'] !== 1) {
        setFlash('danger', 'This feedback form is not currently active.');
        redirect(BASE_URL . '/alumni/dashboard.php');
    }

    $now = date('Y-m-d H:i:s');
    if ($now < $activation['opens_at'] || $now > $activation['closes_at']) {
        setFlash('warning', 'This feedback window is currently closed.');
        redirect(BASE_URL . '/alumni/dashboard.php');
    }

    // 2. Prevent duplicate submissions
    $checkStmt = $pdo->prepare(
        'SELECT submission_id 
        FROM FEEDBACK_SUBMISSIONS 
        WHERE activation_id = :aid 
          AND submitted_by_user_id = :uid 
        LIMIT 1'
    );
    $checkStmt->execute([':aid' => $activation_id, ':uid' => $user['user_id']]);
    if ($checkStmt->fetch()) {
        setFlash('info', 'You have already submitted this feedback form.');
        redirect(BASE_URL . '/alumni/dashboard.php');
    }

    // 3. Fetch questions and their rating options
    $qStmt = $pdo->prepare(
        'SELECT 
            question_id,
            feedback_form_id,
            rating_scale_id,
            question_type,
            question_text,
            is_required
        FROM FEEDBACK_QUESTIONS
        WHERE feedback_form_id = :fid 
          AND status = "active"
        ORDER BY display_order ASC, question_id ASC'
    );
    $qStmt->execute([':fid' => $activation['feedback_form_id']]);
    $questions = $qStmt->fetchAll();

    $optionsByScale = [];
    $scaleIds = array_filter(array_unique(array_column($questions, 'rating_scale_id')));

    if (!empty($scaleIds)) {
        $inPlaceholders = implode(',', array_fill(0, count($scaleIds), '?'));
        $optStmt = $pdo->prepare(
            "SELECT option_id, rating_scale_id, option_label, display_order 
            FROM RATING_SCALE_OPTIONS 
            WHERE rating_scale_id IN ($inPlaceholders) 
              AND is_active = 1 
            ORDER BY display_order ASC"
        );
        $optStmt->execute(array_values($scaleIds));
        foreach ($optStmt->fetchAll() as $opt) {
            $optionsByScale[$opt['rating_scale_id']][] = $opt;
        }
    }

    // 4. Handle POST submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            setFlash('danger', 'Invalid security token. Please try again.');
            redirect(BASE_URL . '/alumni/feedback.php?activation_id=' . $activation_id);
        }

        $answers = $_POST['answers'] ?? [];
        $textAnswers = $_POST['text_answers'] ?? [];
        $errors = [];

        foreach ($questions as $q) {
            $qid = (int)$q['question_id'];
            $req = (int)$q['is_required'] === 1;

            if ($q['question_type'] === 'rating') {
                if ($req && empty($answers[$qid])) {
                    $errors[] = 'Please select an option for question #' . $qid;
                }
            } else {
                if ($req && trim($textAnswers[$qid] ?? '') === '') {
                    $errors[] = 'Please provide a response for question #' . $qid;
                }
            }
        }

        if (!empty($errors)) {
            setFlash('danger', implode('<br>', $errors));
        } else {
            // Fetch alumni department id if applicable
            $deptStmt = $pdo->prepare('SELECT department_id FROM ALUMNI WHERE user_id = :uid LIMIT 1');
            $deptStmt->execute([':uid' => $user['user_id']]);
            $deptId = $deptStmt->fetchColumn() ?: null;

            $pdo->beginTransaction();

            $subStmt = $pdo->prepare(
                'INSERT INTO FEEDBACK_SUBMISSIONS 
                    (activation_id, submitted_by_user_id, department_id, submission_status, submitted_at)
                VALUES 
                    (:aid, :uid, :did, "submitted", NOW())'
            );
            $subStmt->execute([
                ':aid' => $activation_id,
                ':uid' => $user['user_id'],
                ':did' => $deptId
            ]);
            $submissionId = (int)$pdo->lastInsertId();

            $respStmt = $pdo->prepare(
                'INSERT INTO FEEDBACK_RESPONSES 
                    (submission_id, question_id, rating_option_id, response_text, response_label_snapshot)
                VALUES 
                    (:sid, :qid, :oid, :rtext, :lsnap)'
            );

            // Fetch option labels lookup
            $allOptionLabels = [];
            $allOptStmt = $pdo->query('SELECT option_id, option_label FROM RATING_SCALE_OPTIONS');
            while ($row = $allOptStmt->fetch()) {
                $allOptionLabels[$row['option_id']] = $row['option_label'];
            }

            foreach ($questions as $q) {
                $qid = (int)$q['question_id'];
                $isRating = ($q['question_type'] === 'rating');

                $optId = ($isRating && !empty($answers[$qid])) ? (int)$answers[$qid] : null;
                $txt = (!$isRating && !empty($textAnswers[$qid])) ? trim($textAnswers[$qid]) : null;
                $labelSnap = ($optId && isset($allOptionLabels[$optId])) ? $allOptionLabels[$optId] : null;

                $respStmt->execute([
                    ':sid'   => $submissionId,
                    ':qid'   => $qid,
                    ':oid'   => $optId,
                    ':rtext' => $txt,
                    ':lsnap' => $labelSnap
                ]);
            }

            $pdo->commit();
            $submittedSuccessfully = true;
        }
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    die('Database error: ' . htmlspecialchars($e->getMessage()));
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Feedback - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/alumni/dashboard.php">
            <?= e(APP_NAME) ?> - Alumni Feedback[cite: 15]
        </a>
        <a href="<?= e(BASE_URL) ?>/alumni/dashboard.php" class="btn btn-outline-light btn-sm">
            &larr; Back to Dashboard[cite: 15]
        </a>
    </div>
</nav>

<div class="container pb-5" style="max-width: 820px;">

    <?php if ($submittedSuccessfully): ?>
        <!-- POST-SUBMISSION SUCCESS SCREEN WITH BACK ARROW / BUTTON -->
        <div class="card shadow-sm border-0 text-center py-5">
            <div class="card-body">
                <div class="display-3 text-success mb-3">✓</div>
                <h3 class="fw-bold text-dark mb-2">Thank You!</h3>
                <p class="text-muted mb-4">Your feedback has been submitted successfully and securely recorded.</p>
                <a href="<?= e(BASE_URL) ?>/alumni/dashboard.php" class="btn btn-primary btn-lg px-4">
                    &larr; Return to Alumni Dashboard[cite: 15]
                </a>
            </div>
        </div>
    <?php else: ?>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h4 class="card-title fw-bold text-dark"><?= e($activation['title']) ?></h4>
                <p class="text-muted mb-0"><?= e($activation['description'] ?? 'Please fill out all required questions below.') ?></p>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="activation_id" value="<?= (int)$activation['activation_id'] ?>">

            <?php if (empty($questions)): ?>
                <div class="alert alert-warning">No questions found for this feedback form.</div>
                <a href="<?= e(BASE_URL) ?>/alumni/dashboard.php" class="btn btn-secondary">
                    &larr; Back to Dashboard[cite: 15]
                </a>
            <?php else: ?>
                <?php foreach ($questions as $idx => $q): ?>
                    <?php 
                        $qid = (int)$q['question_id'];
                        $scaleId = (int)$q['rating_scale_id'];
                        $opts = $optionsByScale[$scaleId] ?? [];
                    ?>
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <label class="form-label fw-bold text-dark mb-3">
                                <span class="text-primary me-1">Q<?= $idx + 1 ?>.</span>
                                <?= e($q['question_text']) ?>
                                <?php if ((int)$q['is_required'] === 1): ?>
                                    <span class="text-danger">*</span>
                                <?php endif; ?>
                            </label>

                            <?php if ($q['question_type'] === 'rating'): ?>
                                <div class="d-flex flex-wrap gap-3">
                                    <?php foreach ($opts as $opt): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" 
                                                   type="radio" 
                                                   name="answers[<?= $qid ?>]" 
                                                   id="opt_<?= $qid ?>_<?= (int)$opt['option_id'] ?>" 
                                                   value="<?= (int)$opt['option_id'] ?>" 
                                                   <?= (int)$q['is_required'] === 1 ? 'required' : '' ?>>
                                            <label class="form-check-label" for="opt_<?= $qid ?>_<?= (int)$opt['option_id'] ?>">
                                                <?= e($opt['option_label']) ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <textarea class="form-control" 
                                          name="text_answers[<?= $qid ?>]" 
                                          rows="3" 
                                          placeholder="Write your feedback here..." 
                                          <?= (int)$q['is_required'] === 1 ? 'required' : '' ?>></textarea>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="<?= e(BASE_URL) ?>/alumni/dashboard.php" class="btn btn-secondary">
                        &larr; Back to Dashboard[cite: 15]
                    </a>
                    <button type="submit" class="btn btn-primary px-4">Submit Feedback</button>
                </div>
            <?php endif; ?>
        </form>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>