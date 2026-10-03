<?php

// Load application configuration.
require_once __DIR__ . '/../config/app.php';

// Load database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions.
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in alumni can access this page.
requireRole('alumni');

$user = currentUser();
$flash = getFlash();

try {
    // 1. Fetch alumni profile details
    $alumniStmt = $pdo->prepare(
        'SELECT 
            a.alumni_id,
            a.user_id,
            a.alumni_code,
            a.full_name,
            a.passing_year,
            a.present_qualification,
            a.present_position,
            a.area_of_expertise,
            d.department_name
        FROM ALUMNI a
        LEFT JOIN DEPARTMENTS d ON a.department_id = d.department_id
        WHERE a.user_id = :uid
        LIMIT 1'
    );
    $alumniStmt->execute([':uid' => $user['user_id']]);
    $alumni = $alumniStmt->fetch();

    // 2. Fetch active Alumni feedback forms via activations
    $formsStmt = $pdo->prepare(
        'SELECT 
            ffa.activation_id,
            ff.feedback_form_id,
            ff.title,
            ff.description,
            ffa.opens_at,
            ffa.closes_at,
            (
                SELECT COUNT(*) 
                FROM FEEDBACK_SUBMISSIONS fs 
                WHERE fs.activation_id = ffa.activation_id 
                  AND fs.submitted_by_user_id = :uid
            ) AS has_submitted
        FROM FEEDBACK_FORM_ACTIVATIONS ffa
        JOIN FEEDBACK_FORMS ff ON ffa.feedback_form_id = ff.feedback_form_id
        JOIN FEEDBACK_TYPES ft ON ff.feedback_type_id = ft.feedback_type_id
        WHERE ft.code = "ALUMNI"
          AND ffa.is_active = 1
          AND NOW() BETWEEN ffa.opens_at AND ffa.closes_at
        ORDER BY ffa.opens_at DESC'
    );
    $formsStmt->execute([':uid' => $user['user_id']]);
    $availableForms = $formsStmt->fetchAll();

} catch (PDOException $e) {
    http_response_code(500);
    die('Database query error: ' . htmlspecialchars($e->getMessage()));
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Dashboard - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">
</head>

<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/alumni/dashboard.php">
            <?= e(APP_NAME) ?> - Alumni Portal
        </a>
        <div class="navbar-nav ms-auto d-flex align-items-center gap-3">
            <span class="text-light small"><?= e($user['email']) ?></span>
            <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<!-- MAIN CONTAINER -->
<main class="container pb-5" style="max-width: 960px;">

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- PROFILE CARD -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h4 class="card-title fw-bold text-dark mb-1">
                Welcome, <?= e($alumni['full_name'] ?? 'Alumni Member') ?>!
            </h4>
            <p class="text-muted small mb-3">Keep your institutional records and feedback contributions up to date.</p>

            <div class="row g-3">
                <div class="col-sm-6 col-md-3">
                    <small class="text-muted d-block">Alumni Code</small>
                    <strong><?= e($alumni['alumni_code'] ?? '—') ?></strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <small class="text-muted d-block">Department</small>
                    <strong><?= e($alumni['department_name'] ?? '—') ?></strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <small class="text-muted d-block">Passing Year</small>
                    <strong><?= e($alumni['passing_year'] ?? '—') ?></strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <small class="text-muted d-block">Present Role</small>
                    <strong><?= e($alumni['present_position'] ?? '—') ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- AVAILABLE FEEDBACK FORMS -->
    <h5 class="text-secondary mb-3">Available Feedback Forms</h5>

    <?php if (empty($availableForms)): ?>
        <div class="alert alert-info">
            There are currently no active alumni feedback forms scheduled. Please check back later.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($availableForms as $form): ?>
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div>
                                <h6 class="fw-bold text-dark mb-1"><?= e($form['title']) ?></h6>
                                <p class="text-muted small mb-1"><?= e($form['description'] ?? 'Institutional alumni survey.') ?></p>
                                <span class="badge bg-light text-secondary border small">
                                    Closes: <?= date('d M Y, h:i A', strtotime($form['closes_at'])) ?>
                                </span>
                            </div>

                            <div>
                                <?php if ($form['has_submitted'] > 0): ?>
                                    <button class="btn btn-secondary btn-sm" disabled>Already Submitted</button>
                                <?php else: ?>
                                    <a href="<?= e(BASE_URL) ?>/alumni/feedback.php?activation_id=<?= (int)$form['activation_id'] ?>" class="btn btn-primary btn-sm">
                                        Fill Feedback &rarr;
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>