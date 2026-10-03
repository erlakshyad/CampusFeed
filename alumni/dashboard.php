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
    // 1. Fetch complete alumni profile details (excluding user_id)
    $alumniStmt = $pdo->prepare(
        'SELECT 
            a.alumni_id,
            a.alumni_code,
            a.full_name,
            a.passing_year,
            a.present_qualification,
            a.present_position,
            a.area_of_expertise,
            a.address,
            a.contact_email,
            a.contact_number,
            a.status,
            a.created_at,
            d.department_code,
            d.department_name
        FROM ALUMNI a
        LEFT JOIN DEPARTMENTS d ON a.department_id = d.department_id
        WHERE a.user_id = :uid
        LIMIT 1'
    );
    $alumniStmt->execute([':uid' => $user['user_id']]);
    $alumni = $alumniStmt->fetch(PDO::FETCH_ASSOC);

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
    $availableForms = $formsStmt->fetchAll(PDO::FETCH_ASSOC);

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
    <style>
        .profile-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 2px;
        }
        .profile-value {
            font-size: 0.95rem;
            color: #212529;
            word-break: break-word;
        }
    </style>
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
<main class="container pb-5" style="max-width: 1000px;">

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- PROFILE CARD -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="fw-bold text-dark mb-0">
                    <?= e($alumni['full_name'] ?? 'Alumni Member') ?>
                </h4>
                <small class="text-muted">Institutional Record &amp; Profile Summary</small>
            </div>
            <div>
                <?php
                    $status = strtolower($alumni['status'] ?? 'active');
                    $badgeBg = ($status === 'active') ? 'bg-success' : 'bg-secondary';
                ?>
                <span class="badge <?= $badgeBg ?> text-uppercase px-3 py-2">
                    Status: <?= e($alumni['status'] ?? 'Active') ?>
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row g-4">
                <!-- Row 1: Identifiers & Core Academic Info -->
                <div class="col-6 col-md-3">
                    <div class="profile-label">Alumni ID</div>
                    <div class="profile-value fw-bold">#<?= e($alumni['alumni_id'] ?? '—') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="profile-label">Alumni Code</div>
                    <div class="profile-value fw-semibold text-primary"><?= e($alumni['alumni_code'] ?? '—') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="profile-label">Department</div>
                    <div class="profile-value">
                        <?= e($alumni['department_name'] ?? '—') ?>
                        <?php if (!empty($alumni['department_code'])): ?>
                            <small class="text-muted">(<?= e($alumni['department_code']) ?>)</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="profile-label">Passing Year</div>
                    <div class="profile-value fw-bold"><?= e($alumni['passing_year'] ?? '—') ?></div>
                </div>

                <!-- Row 2: Professional Profile -->
                <div class="col-12 col-md-4">
                    <div class="profile-label">Present Qualification</div>
                    <div class="profile-value"><?= e($alumni['present_qualification'] ?: '—') ?></div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="profile-label">Present Position</div>
                    <div class="profile-value"><?= e($alumni['present_position'] ?: '—') ?></div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="profile-label">Area of Expertise</div>
                    <div class="profile-value"><?= e($alumni['area_of_expertise'] ?: '—') ?></div>
                </div>

                <!-- Row 3: Contact & Address Information -->
                <div class="col-12 col-md-4">
                    <div class="profile-label">Contact Email</div>
                    <div class="profile-value">
                        <?php if (!empty($alumni['contact_email'])): ?>
                            <a href="mailto:<?= e($alumni['contact_email']) ?>" class="text-decoration-none">
                                <?= e($alumni['contact_email']) ?>
                            </a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="profile-label">Contact Number</div>
                    <div class="profile-value">
                        <?= !empty($alumni['contact_number']) ? e($alumni['contact_number']) : '—' ?>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="profile-label">Registered On</div>
                    <div class="profile-value text-muted">
                        <?= !empty($alumni['created_at']) ? date('d M Y, h:i A', strtotime($alumni['created_at'])) : '—' ?>
                    </div>
                </div>

                <!-- Row 4: Full Address -->
                <div class="col-12">
                    <div class="profile-label">Address</div>
                    <div class="profile-value bg-light p-3 rounded border">
                        <?= !empty($alumni['address']) ? nl2br(e($alumni['address'])) : '<span class="text-muted">No address provided.</span>' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AVAILABLE FEEDBACK FORMS -->
    <h5 class="text-secondary mb-3 fw-bold">Available Feedback Forms</h5>

    <?php if (empty($availableForms)): ?>
        <div class="alert alert-info border-0 shadow-sm">
            There are currently no active alumni feedback forms scheduled. Please check back later.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($availableForms as $form): ?>
                <div class="col-12">
                    <div class="card shadow-sm border-0">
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