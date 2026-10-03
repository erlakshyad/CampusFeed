<?php

// Load application configuration.
require_once __DIR__ . '/../config/app.php';

// Load database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions.
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Only allow admin or iqac roles
requireRole(['admin', 'iqac']);

$form_id = isset($_GET['form_id']) ? (int)$_GET['form_id'] : 0;

if ($form_id <= 0) {
    header('Location: ' . BASE_URL . '/reports/dashboard.php');
    exit;
}

try {
    // 1. Fetch Form Details and Scoring Scheme info
    $formStmt =$pdo->prepare(
        'SELECT 
            ff.feedback_form_id,
            ff.title,
            ff.description,
            ff.version_number,
            ff.status,
            ff.scoring_scheme_id,
            ft.name AS feedback_type_name,
            ft.code AS feedback_type_code,
            ss.name AS scoring_scheme_name
        FROM `FEEDBACK_FORMS` ff
        JOIN `FEEDBACK_TYPES` ft ON ff.feedback_type_id = ft.feedback_type_id
        LEFT JOIN `SCORING_SCHEMES` ss ON ff.scoring_scheme_id = ss.scoring_scheme_id
        WHERE ff.feedback_form_id = :id
        LIMIT 1'
    );
    $formStmt->execute([':id' =>$form_id]);
    $form =$formStmt->fetch(PDO::FETCH_ASSOC);

    if (!$form) {
        http_response_code(404);
        die('Feedback form not found. <a href="' . e(BASE_URL) . '/reports/dashboard.php">Back to Dashboard</a>');
    }

    // 2. Fetch total unique submissions across all activations of this form
    $submissionsCountStmt =$pdo->prepare(
        'SELECT COUNT(DISTINCT fs.submission_id)
        FROM `FEEDBACK_SUBMISSIONS` fs
        JOIN `FEEDBACK_FORM_ACTIVATIONS` ffa ON fs.activation_id = ffa.activation_id
        WHERE ffa.feedback_form_id = :id'
    );
    $submissionsCountStmt->execute([':id' =>$form_id]);
    $totalSubmissions = (int)$submissionsCountStmt->fetchColumn();

    // 3. Fetch questions belonging to this form
    $qStmt =$pdo->prepare(
        'SELECT 
            q.question_id,
            q.question_text,
            q.question_type,
            q.rating_scale_id,
            q.display_order,
            q.weight,
            fac.facility_name
        FROM `FEEDBACK_QUESTIONS` q
        LEFT JOIN `FACILITIES` fac ON q.facility_id = fac.facility_id
        WHERE q.feedback_form_id = :id
        ORDER BY q.display_order ASC, q.question_id ASC'
    );
    $qStmt->execute([':id' =>$form_id]);
    $questions =$qStmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Compute metrics per question
    $questionData = [];$totalWeightedScoreSum = 0.0;
    $totalRatedQuestions = 0;

    foreach ($questions as$q) {
        $qid = (int)$q['question_id'];
        $scaleId = (int)$q['rating_scale_id'];

        if ($q['question_type'] === 'rating') {
            // Fetch options and point values defined for this form's scoring scheme
            $optStmt =$pdo->prepare(
                'SELECT 
                    rso.option_id,
                    rso.option_label,
                    rso.display_order,
                    COALESCE(ssov.point_value, rso.display_order) AS point_value,
                    COUNT(fr.response_id) AS vote_count
                FROM `RATING_SCALE_OPTIONS` rso
                LEFT JOIN `SCORING_SCHEME_OPTION_VALUES` ssov 
                    ON ssov.option_id = rso.option_id 
                   AND ssov.scoring_scheme_id = :scheme_id
                LEFT JOIN `FEEDBACK_RESPONSES` fr 
                    ON fr.rating_option_id = rso.option_id 
                   AND fr.question_id = :qid
                WHERE rso.rating_scale_id = :scale_id
                GROUP BY rso.option_id, rso.option_label, rso.display_order, ssov.point_value
                ORDER BY rso.display_order ASC'
            );
            $optStmt->execute([
                ':scheme_id' => (int)$form['scoring_scheme_id'],
                ':qid'       => $qid,
                ':scale_id'  => $scaleId
            ]);
            $options =$optStmt->fetchAll(PDO::FETCH_ASSOC);

            $questionVotes = 0;
            $questionPoints = 0.0;
            $maxPoint = 0.0;

            foreach ($options as$opt) {
                $votes = (int)$opt['vote_count'];
                $pt = (float)$opt['point_value'];
                $questionVotes +=$votes;
                $questionPoints += ($votes * $pt);
                if ($pt >$maxPoint) {
                    $maxPoint =$pt;
                }
            }

            $avgScore =$questionVotes > 0 ? ($questionPoints / $questionVotes) : 0.0;
            $perfIndex = ($maxPoint > 0 &&$avgScore > 0) ? (($avgScore / $maxPoint) * 100) : 0.0;

            if ($questionVotes > 0) {
                $totalWeightedScoreSum +=$perfIndex;
                $totalRatedQuestions++;
            }

            $questionData[$qid] = [
                'options'     => $options,
                'total_votes' => $questionVotes,
                'avg_score'   => round($avgScore, 2),                 'perf_index'  => round($perfIndex, 1)
            ];
        } else {
            // Text responses
            $txtStmt =$pdo->prepare(
                'SELECT fr.response_text, fr.created_at
                FROM `FEEDBACK_RESPONSES` fr
                WHERE fr.question_id = :qid AND fr.response_text IS NOT NULL AND fr.response_text != ""
                ORDER BY fr.response_id DESC'
            );
            $txtStmt->execute([':qid' =>$qid]);
            $textResponses =$txtStmt->fetchAll(PDO::FETCH_ASSOC);

            $questionData[$qid] = [
                'text_responses' => $textResponses,
                'total_votes'    => count($textResponses)
            ];
        }
    }

    $overallPerformanceIndex =$totalRatedQuestions > 0 ? round($totalWeightedScoreSum / $totalRatedQuestions, 1) : 0.0;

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
    <title>Report - <?= e($form['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/campusfeed.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/reports/dashboard.php">
            <?= e(APP_NAME) ?> - Reports & Analytics
        </a>
        <div class="navbar-nav ms-auto d-flex flex-row gap-2">
            <a href="<?= e(BASE_URL) ?>/reports/export_pdf.php?form_id=<?= (int)$form['feedback_form_id'] ?>" target="_blank" class="btn btn-danger btn-sm">
                📄 Export PDF
            </a>
            <a href="<?= e(BASE_URL) ?>/reports/dashboard.php" class="btn btn-outline-light btn-sm">Back to Dashboard</a>
        </div>
    </div>
</nav>

<div class="container pb-5" style="max-width: 960px;">

    <!-- HEADER BLOCK -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold mb-1"><?= e($form['title']) ?></h3>
                    <div class="text-muted">
                        Type: <strong><?= e($form['feedback_type_name']) ?></strong> | 
                        Version: <strong>v<?= (int)$form['version_number'] ?></strong> | 
                        Scoring: <strong><?= e($form['scoring_scheme_name'] ?? 'Default Standard') ?></strong>
                    </div>
                </div>
                <span class="badge bg-<?= $form['status'] === 'open' ? 'success' : 'secondary' ?> fs-6">
                    <?= e(ucfirst($form['status'])) ?>
                </span>
            </div>
            <?php if (!empty($form['description'])): ?>
                <p class="text-muted small mt-2 mb-0"><?= e($form['description']) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body text-center">
                    <span class="text-muted text-uppercase small fw-semibold">Total Submissions Recorded</span>
                    <h2 class="display-6 fw-bold text-primary mb-0"><?= $totalSubmissions ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body text-center">
                    <span class="text-muted text-uppercase small fw-semibold">Overall Performance Index</span>
                    <h2 class="display-6 fw-bold text-success mb-0"><?= $overallPerformanceIndex ?>%</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- QUESTIONS BREAKDOWN -->
    <h5 class="fw-bold text-dark mb-3">Detailed Question Responses</h5>

    <?php if (empty($questions)): ?>
        <div class="alert alert-info">No questions are configured for this feedback form.</div>
    <?php else: ?>
        <?php foreach ($questions as $idx =>$q): ?>
            <?php 
                $qid = (int)$q['question_id'];$metric = $questionData[$qid];
            ?>
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <h6 class="fw-bold text-dark mb-0">
                            <span class="text-primary me-1">Q<?= $idx + 1 ?>.</span>
                            <?= e($q['question_text']) ?>
                            <?php if ($q['facility_name']): ?>
                                <span class="badge bg-light text-dark border ms-1"><?= e($q['facility_name']) ?></span>
                            <?php endif; ?>
                        </h6>

                        <?php if ($q['question_type'] === 'rating'): ?>
                            <div class="text-end text-nowrap">
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    Score: <?= $metric['avg_score'] ?> (<?=$metric['perf_index'] ?>%)
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($q['question_type'] === 'rating'): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Option</th>
                                        <th style="width: 20%;" class="text-center">Point Weight</th>
                                        <th style="width: 20%;" class="text-center">Votes</th>
                                        <th style="width: 30%;">Distribution</th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    <?php foreach ($metric['options'] as$opt): ?>
                                        <?php 
                                            $votes = (int)$opt['vote_count'];
                                            $pct =$metric['total_votes'] > 0 ? round(($votes / $metric['total_votes']) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td><?= e($opt['option_label']) ?></td>
                                            <td class="text-center"><?= e($opt['point_value']) ?></td>
                                            <td class="text-center fw-bold"><?= $votes ?></td>
                                            <td>
                                                <div class="progress" style="height: 14px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $pct ?>%;">
                                                        <?= $pct ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <!-- Text Responses -->
                        <?php if (empty($metric['text_responses'])): ?>
                            <p class="text-muted small mb-0">No written responses submitted.</p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush small">
                                <?php foreach ($metric['text_responses'] as$resp): ?>
                                    <li class="list-group-item px-0">
                                        <?= nl2br(e($resp['response_text'])) ?>
                                        <div class="text-muted" style="font-size: 11px;"><?= date('d M Y, h:i A', strtotime($resp['created_at'])) ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>