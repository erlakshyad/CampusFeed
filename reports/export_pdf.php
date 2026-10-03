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
    // 1. Fetch Form Details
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
        die('Feedback form not found. <a href="' . e(BASE_URL) . '/reports/dashboard.php">Back to Reports</a>');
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

    // 3. Fetch questions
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
                'SELECT fr.response_text
                FROM `FEEDBACK_RESPONSES` fr
                WHERE fr.question_id = :qid AND fr.response_text IS NOT NULL AND fr.response_text != ""'
            );
            $txtStmt->execute([':qid' =>$qid]);
            $textResponses =$txtStmt->fetchAll(PDO::FETCH_COLUMN);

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
    <title>Feedback_Report_Form_<?= (int)$form['feedback_form_id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #ffffff;
            color: #212529;
            font-size: 13px;
        }
        .report-header {
            border-bottom: 2px solid #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        .stat-box {
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            background: #f8f9fa;
        }
        .table-custom th, .table-custom td {
            padding: 6px 10px;
            font-size: 12px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
            @page {
                margin: 15mm;
            }
        }
    </style>
</head>
<body>

<div class="container py-3">

    <!-- Action Toolbar (hidden when printing) -->
    <div class="no-print d-flex justify-content-between align-items-center mb-4 p-2 bg-light border rounded">
        <div>
            <strong>Print Preview:</strong> Use your browser's Print dialog to save this document as a PDF.
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(BASE_URL) ?>/reports/form_report.php?form_id=<?= (int)$form['feedback_form_id'] ?>" class="btn btn-outline-secondary btn-sm">Back</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">Print / Save as PDF</button>
        </div>
    </div>

    <!-- Official Report Header -->
    <div class="report-header d-flex justify-content-between align-items-end">
        <div>
            <h2 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?> - Institutional Feedback Report</h2>
            <div class="text-muted">
                Form: <strong><?= e($form['title']) ?></strong> (v<?= (int)$form['version_number'] ?>) | 
                Type: <strong><?= e($form['feedback_type_name']) ?></strong> | 
                Form ID: #<?= (int)$form['feedback_form_id'] ?>
            </div>
        </div>
        <div class="text-end text-muted small">
            <div>Generated: <?= date('d M Y, h:i A') ?></div>
            <div>Status: <?= ucfirst($form['status']) ?></div>
        </div>
    </div>

    <!-- Executive Metrics Summary -->
    <div class="row g-3 mb-4">
        <div class="col-6">
            <div class="stat-box">
                <div class="text-muted small">TOTAL SUBMISSIONS RECORDED</div>
                <div class="h3 fw-bold mb-0 text-primary"><?= $totalSubmissions ?></div>
            </div>
        </div>
        <div class="col-6">
            <div class="stat-box">
                <div class="text-muted small">OVERALL PERFORMANCE INDEX</div>
                <div class="h3 fw-bold mb-0 text-success"><?= $overallPerformanceIndex ?>%</div>
            </div>
        </div>
    </div>

    <!-- Questions Breakdown Table -->
    <h5 class="fw-bold mb-3">Detailed Question-Wise Performance</h5>

    <?php if (empty($questions)): ?>
        <p class="text-muted">No questions found for this feedback form.</p>
    <?php else: ?>
        <table class="table table-bordered table-custom align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 50%;">Question</th>
                    <th style="width: 15%;" class="text-center">Type</th>
                    <th style="width: 15%;" class="text-center">Responses</th>
                    <th style="width: 15%;" class="text-center">Score / Index</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $idx =>$q): ?>
                    <?php 
                        $qid = (int)$q['question_id'];$metric = $questionData[$qid];
                    ?>
                    <tr>
                        <td class="fw-bold"><?= $idx + 1 ?></td>
                        <td><?= e($q['question_text']) ?></td>
                        <td class="text-center"><?= ucfirst($q['question_type']) ?></td>
                        <td class="text-center"><?= $metric['total_votes'] ?></td>
                        <td class="text-center fw-bold text-success">
                            <?php if ($q['question_type'] === 'rating'): ?>
                                <?= $metric['avg_score'] ?> (<?=$metric['perf_index'] ?>%)
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Signature / Sign-off Block -->
    <div class="row mt-5 pt-4 text-center">
        <div class="col-4">
            <div class="border-top pt-2 text-muted small">Prepared By (CampusFeed)</div>
        </div>
        <div class="col-4"></div>
        <div class="col-4">
            <div class="border-top pt-2 text-muted small">IQAC / Authority Sign-Off</div>
        </div>
    </div>

</div>

</body>
</html>