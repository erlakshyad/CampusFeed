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

    die(
        'Database query error: '
        . htmlspecialchars($e->getMessage())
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
        Alumni Dashboard - <?= e(APP_NAME) ?>
    </title>


    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- CampusFeed global CSS -->
    <link
        rel="stylesheet"
        href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css"
    >


    <style>

        /* =====================================================
           ALUMNI PROFILE TEXT
           ===================================================== */

        .alumni-page .profile-label {

            font-size: 0.75rem;

            text-transform: uppercase;

            font-weight: 700;

            letter-spacing: 0.5px;

            color: #f1f5f9;

            margin-bottom: 4px;

            text-shadow:
                0 1px 3px rgba(0, 0, 0, 0.30);
        }


        .alumni-page .profile-value {

            font-size: 0.95rem;

            color: #ffffff;

            word-break: break-word;

            text-shadow:
                0 1px 3px rgba(0, 0, 0, 0.20);
        }


        /* =====================================================
           PROFILE LINKS
           ===================================================== */

        .alumni-page .profile-value a {

            color: #ffffff !important;

            text-decoration: underline;
        }


        .alumni-page .profile-value a:hover {

            color: #ffc107 !important;
        }


        /* =====================================================
           REMOVE BOOTSTRAP CARD WHITE BACKGROUNDS
           ===================================================== */

        .alumni-page .card {

            background: rgba(255, 255, 255, 0.13);

            border:
                1px solid rgba(255, 255, 255, 0.42) !important;

            border-radius: 20px;

            backdrop-filter: blur(8px);

            -webkit-backdrop-filter: blur(8px);

            box-shadow:
                0 15px 40px rgba(0, 0, 0, 0.12);

            color: #ffffff;

            overflow: hidden;
        }


        /* =====================================================
           CARD HEADER
           ===================================================== */

        .alumni-page .card-header {

            background: rgba(255, 255, 255, 0.05) !important;

            border-bottom:
                1px solid rgba(255, 255, 255, 0.25) !important;

            color: #ffffff;
        }


        .alumni-page .card-header h4 {

            color: #ffffff !important;

            text-shadow:
                0 1px 3px rgba(0, 0, 0, 0.25);
        }


        .alumni-page .card-header small {

            color: #e2e8f0 !important;
        }


        /* =====================================================
           CARD BODY
           ===================================================== */

        .alumni-page .card-body {

            background: rgba(255, 255, 255, 0.04);

            color: #ffffff;
        }


        /* =====================================================
           BOOTSTRAP TEXT OVERRIDES
           ===================================================== */

        .alumni-page .text-dark {

            color: #ffffff !important;
        }


        .alumni-page .text-secondary {

            color: #ffffff !important;
        }


        .alumni-page .text-muted {

            color: #e2e8f0 !important;
        }


        .alumni-page .text-primary {

            color: #ffc107 !important;
        }


        /* =====================================================
           ADDRESS BOX
           ===================================================== */

        .alumni-page .profile-value.bg-light {

            background: rgba(255, 255, 255, 0.08) !important;

            border:
                1px solid rgba(255, 255, 255, 0.22) !important;

            color: #ffffff !important;
        }


        /* =====================================================
           FEEDBACK FORM CARDS
           ===================================================== */

        .alumni-page .feedback-form-card {

            background: rgba(255, 255, 255, 0.13);

            border:
                1px solid rgba(255, 255, 255, 0.42);
        }


        /* =====================================================
           FEEDBACK FORM TITLE
           ===================================================== */

        .alumni-page .feedback-form-title {

            color: #ffffff;

            font-weight: 700;
        }


        /* =====================================================
           FEEDBACK BUTTON
           ===================================================== */

        .alumni-page .btn-primary {

            background-color: #ffc107;

            border-color: #ffc107;

            color: #212529;

            font-weight: 700;

            border-radius: 9px;

            padding: 9px 16px;
        }


        .alumni-page .btn-primary:hover {

            background-color: #ffca2c;

            border-color: #ffca2c;

            color: #212529;
        }


        /* =====================================================
           ALREADY SUBMITTED BUTTON
           ===================================================== */

        .alumni-page .btn-secondary {

            border-radius: 9px;
        }


        /* =====================================================
           INFORMATION BADGE
           ===================================================== */

        .alumni-page .badge.bg-light {

            background: rgba(255, 255, 255, 0.10) !important;

            color: #ffffff !important;

            border:
                1px solid rgba(255, 255, 255, 0.25) !important;
        }


        /* =====================================================
           ALERTS
           ===================================================== */

        .alumni-page .alert {

            border-radius: 12px;

            backdrop-filter: blur(8px);

            -webkit-backdrop-filter: blur(8px);
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 576px) {

            .alumni-page .profile-label {

                font-size: 0.70rem;
            }


            .alumni-page .profile-value {

                font-size: 0.90rem;
            }

        }

    </style>

</head>


<body class="alumni-page">


<!-- =========================================================
     TRANSPARENT GLASS NAVIGATION BAR
     ========================================================= -->

<nav class="alumni-navbar">

    <div class="alumni-navbar-inner">


        <!-- GPA LOGO ONLY -->
        <a
            class="alumni-logo-link"
            href="<?= e(BASE_URL) ?>/alumni/dashboard.php"
        >

            <img
                src="<?= e(BASE_URL) ?>/assets/gpa-logo.png"
                alt="GPA Logo"
                class="alumni-logo"
            >

        </a>


        <!-- LOGOUT ONLY -->
        <div class="alumni-navbar-right">

            <a
                href="<?= e(BASE_URL) ?>/logout.php"
                class="alumni-logout"
            >
                Logout
            </a>

        </div>

    </div>

</nav>


<!-- =========================================================
     MAIN CONTAINER
     ========================================================= -->

<main
    class="alumni-main"
    style="max-width: 1000px;"
>


    <!-- =====================================================
         FLASH MESSAGE
         ===================================================== -->

    <?php if ($flash): ?>

        <div
            class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"
            role="alert"
        >

            <?= $flash['message'] ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         DASHBOARD HEADER
         ===================================================== -->

    <div class="alumni-dashboard-header">

        <span class="alumni-badge">
            CAMPUSFEED
        </span>

        <h1>
            Alumni Dashboard
        </h1>

        <p>
            Welcome to CampusFeed.
        </p>

    </div>


    <!-- =====================================================
         PROFILE CARD
         ===================================================== -->

    <div class="card shadow-sm mb-4 border-0">


        <!-- PROFILE HEADER -->

        <div
            class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2"
        >

            <div>

                <h4 class="fw-bold mb-0">

                    <?= e(
                        $alumni['full_name']
                        ?? 'Alumni Member'
                    ) ?>

                </h4>

                <small>
                    Institutional Record &amp; Profile Summary
                </small>

            </div>


            <!-- STATUS -->

            <div>

                <?php

                    $status = strtolower(
                        $alumni['status'] ?? 'active'
                    );

                    $badgeBg =
                        ($status === 'active')
                        ? 'bg-success'
                        : 'bg-secondary';

                ?>

                <span
                    class="badge <?= $badgeBg ?> text-uppercase px-3 py-2"
                >

                    Status:
                    <?= e(
                        $alumni['status']
                        ?? 'Active'
                    ) ?>

                </span>

            </div>

        </div>


        <!-- PROFILE BODY -->

        <div class="card-body p-4">

            <div class="row g-4">


                <!-- Alumni ID -->

                <div class="col-6 col-md-3">

                    <div class="profile-label">
                        Alumni ID
                    </div>

                    <div class="profile-value fw-bold">

                        #<?= e(
                            $alumni['alumni_id']
                            ?? '—'
                        ) ?>

                    </div>

                </div>


                <!-- Alumni Code -->

                <div class="col-6 col-md-3">

                    <div class="profile-label">
                        Alumni Code
                    </div>

                    <div class="profile-value fw-semibold">

                        <?= e(
                            $alumni['alumni_code']
                            ?? '—'
                        ) ?>

                    </div>

                </div>


                <!-- Department -->

                <div class="col-6 col-md-3">

                    <div class="profile-label">
                        Department
                    </div>

                    <div class="profile-value">

                        <?= e(
                            $alumni['department_name']
                            ?? '—'
                        ) ?>

                        <?php if (!empty($alumni['department_code'])): ?>

                            <small>

                                (
                                <?= e(
                                    $alumni['department_code']
                                ) ?>
                                )

                            </small>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- Passing Year -->

                <div class="col-6 col-md-3">

                    <div class="profile-label">
                        Passing Year
                    </div>

                    <div class="profile-value fw-bold">

                        <?= e(
                            $alumni['passing_year']
                            ?? '—'
                        ) ?>

                    </div>

                </div>


                <!-- Present Qualification -->

                <div class="col-12 col-md-4">

                    <div class="profile-label">
                        Present Qualification
                    </div>

                    <div class="profile-value">

                        <?= e(
                            $alumni['present_qualification']
                            ?: '—'
                        ) ?>

                    </div>

                </div>


                <!-- Present Position -->

                <div class="col-12 col-md-4">

                    <div class="profile-label">
                        Present Position
                    </div>

                    <div class="profile-value">

                        <?= e(
                            $alumni['present_position']
                            ?: '—'
                        ) ?>

                    </div>

                </div>


                <!-- Area of Expertise -->

                <div class="col-12 col-md-4">

                    <div class="profile-label">
                        Area of Expertise
                    </div>

                    <div class="profile-value">

                        <?= e(
                            $alumni['area_of_expertise']
                            ?: '—'
                        ) ?>

                    </div>

                </div>


                <!-- Contact Email -->

                <div class="col-12 col-md-4">

                    <div class="profile-label">
                        Contact Email
                    </div>

                    <div class="profile-value">

                        <?php if (!empty($alumni['contact_email'])): ?>

                            <a
                                href="mailto:<?= e($alumni['contact_email']) ?>"
                                class="text-decoration-none"
                            >
                                <?= e(
                                    $alumni['contact_email']
                                ) ?>
                            </a>

                        <?php else: ?>

                            —

                        <?php endif; ?>

                    </div>

                </div>


                <!-- Contact Number -->

                <div class="col-12 col-md-4">

                    <div class="profile-label">
                        Contact Number
                    </div>

                    <div class="profile-value">

                        <?= !empty($alumni['contact_number'])
                            ? e($alumni['contact_number'])
                            : '—'
                        ?>

                    </div>

                </div>


                <!-- Registered On -->

                <div class="col-12 col-md-4">

                    <div class="profile-label">
                        Registered On
                    </div>

                    <div class="profile-value">

                        <?= !empty($alumni['created_at'])
                            ? date(
                                'd M Y, h:i A',
                                strtotime($alumni['created_at'])
                            )
                            : '—'
                        ?>

                    </div>

                </div>


                <!-- Full Address -->

                <div class="col-12">

                    <div class="profile-label">
                        Address
                    </div>

                    <div class="profile-value bg-light p-3 rounded border">

                        <?php if (!empty($alumni['address'])): ?>

                            <?= nl2br(
                                e($alumni['address'])
                            ) ?>

                        <?php else: ?>

                            <span>
                                No address provided.
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


            </div>

        </div>

    </div>


    <!-- =====================================================
         AVAILABLE FEEDBACK FORMS
         ===================================================== -->

    <h5 class="mb-3 fw-bold">

        Available Feedback Forms

    </h5>


    <?php if (empty($availableForms)): ?>


        <!-- NO ACTIVE FORM -->

        <div class="alert alert-info border-0 shadow-sm">

            There are currently no active alumni feedback forms
            scheduled. Please check back later.

        </div>


    <?php else: ?>


        <!-- AVAILABLE FORMS -->

        <div class="row g-3">


            <?php foreach ($availableForms as $form): ?>


                <div class="col-12">


                    <div class="card shadow-sm border-0">


                        <div
                            class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3"
                        >


                            <!-- FORM INFORMATION -->

                            <div>

                                <h6 class="feedback-form-title mb-1">

                                    <?= e(
                                        $form['title']
                                    ) ?>

                                </h6>


                                <p class="text-muted small mb-1">

                                    <?= e(
                                        $form['description']
                                        ?? 'Institutional alumni survey.'
                                    ) ?>

                                </p>


                                <span
                                    class="badge bg-light text-secondary border small"
                                >

                                    Closes:

                                    <?= date(
                                        'd M Y, h:i A',
                                        strtotime(
                                            $form['closes_at']
                                        )
                                    ) ?>

                                </span>

                            </div>


                            <!-- FORM ACTION -->

                            <div>

                                <?php if (
                                    $form['has_submitted'] > 0
                                ): ?>


                                    <button
                                        class="btn btn-secondary btn-sm"
                                        disabled
                                    >
                                        Already Submitted
                                    </button>


                                <?php else: ?>


                                    <a
                                        href="<?= e(BASE_URL) ?>/alumni/feedback.php?activation_id=<?= (int)$form['activation_id'] ?>"
                                        class="btn btn-primary btn-sm"
                                    >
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


<!-- Bootstrap JavaScript -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>