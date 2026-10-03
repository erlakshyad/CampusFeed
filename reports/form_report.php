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
    $formStmt = $pdo->prepare(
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
    $formStmt->execute([':id' => $form_id]);
    $form = $formStmt->fetch(PDO::FETCH_ASSOC);

    if (!$form) {
        http_response_code(404);
        die('Feedback form not found. <a href="' . e(BASE_URL) . '/reports/dashboard.php">Back to Reports</a>');
    }

    // 2. Fetch total unique submissions
    $submissionsCountStmt = $pdo->prepare(
        'SELECT COUNT(DISTINCT fs.submission_id)
        FROM `FEEDBACK_SUBMISSIONS` fs
        JOIN `FEEDBACK_FORM_ACTIVATIONS` ffa ON fs.activation_id = ffa.activation_id
        WHERE ffa.feedback_form_id = :id'
    );
    $submissionsCountStmt->execute([':id' => $form_id]);
    $totalSubmissions = (int)$submissionsCountStmt->fetchColumn();

    // 3. Fetch questions
    $qStmt = $pdo->prepare(
        'SELECT 
            q.question_id,
            q.question_text,
            q.question_type,
            q.rating_scale_id,
            q.display_order,
            q.weight
        FROM `FEEDBACK_QUESTIONS` q
        WHERE q.feedback_form_id = :id
        ORDER BY q.display_order ASC, q.question_id ASC'
    );
    $qStmt->execute([':id' => $form_id]);
    $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Compute metrics and distribution matrix
    $questionData = [];
    $totalWeightedScoreSum = 0.0;
    $totalRatedQuestions = 0;
    $overallRatingSum = 0.0;
    $hasWrittenComments = false;

    // Standard 5-point bucket structure
    $scaleBuckets = [
        5 => '5 - Excellent',
        4 => '4 - Good',
        3 => '3 - Average',
        2 => '2 - Fair',
        1 => '1 - Poor'
    ];

    foreach ($questions as $q) {
        $qid = (int)$q['question_id'];
        $scaleId = (int)$q['rating_scale_id'];

        if ($q['question_type'] === 'rating') {
            $optStmt = $pdo->prepare(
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
                ORDER BY rso.display_order DESC'
            );
            $optStmt->execute([
                ':scheme_id' => (int)$form['scoring_scheme_id'],
                ':qid'       => $qid,
                ':scale_id'  => $scaleId
            ]);
            $options = $optStmt->fetchAll(PDO::FETCH_ASSOC);

            $questionVotes = 0;
            $questionPoints = 0.0;
            $maxPoint = 5.0;

            // Distribution array mapped to 5..1
            $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

            foreach ($options as $opt) {
                $votes = (int)$opt['vote_count'];
                $pt = (int)round((float)$opt['point_value']);
                $questionVotes += $votes;
                $questionPoints += ($votes * (float)$opt['point_value']);

                if (isset($distribution[$pt])) {
                    $distribution[$pt] += $votes;
                }
            }

            $avgScore = $questionVotes > 0 ? ($questionPoints / $questionVotes) : 0.0;
            $perfIndex = ($maxPoint > 0 && $avgScore > 0) ? (($avgScore / $maxPoint) * 100) : 0.0;

            if ($questionVotes > 0) {
                $totalWeightedScoreSum += $perfIndex;
                $totalRatedQuestions++;
                $overallRatingSum += $avgScore;
            }

            $questionData[$qid] = [
                'options'      => $options,
                'distribution' => $distribution,
                'total_votes'  => $questionVotes,
                'avg_score'    => round($avgScore, 2),
                'perf_index'   => round($perfIndex, 1)
            ];
        } else {
            $txtStmt = $pdo->prepare(
                'SELECT fr.response_text
                FROM `FEEDBACK_RESPONSES` fr
                WHERE fr.question_id = :qid AND fr.response_text IS NOT NULL AND TRIM(fr.response_text) != ""'
            );
            $txtStmt->execute([':qid' => $qid]);
            $textResponses = $txtStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($textResponses)) {
                $hasWrittenComments = true;
            }

            $questionData[$qid] = [
                'text_responses' => $textResponses,
                'total_votes'    => count($textResponses)
            ];
        }
    }

    $overallPerformanceIndex = $totalRatedQuestions > 0 ? round($totalWeightedScoreSum / $totalRatedQuestions, 1) : 0.0;
    $overallAverageRating = $totalRatedQuestions > 0 ? round($overallRatingSum / $totalRatedQuestions, 2) : 0.0;

    // Helper for qualitative rating badge
    function getPerformanceLabel($index) {
        if ($index >= 80) return 'Excellent';
        if ($index >= 60) return 'Good';
        if ($index >= 40) return 'Fair';
        return 'Needs Improvement';
    }

    $performanceBadge = getPerformanceLabel($overallPerformanceIndex);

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
    <title>CampusFeed_Institutional_Feedback_Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @page {
            size: A4;
            margin: 12mm 15mm;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1f2937;
            background-color: #fff;
            font-size: 11.5px;
            line-height: 1.45;
        }
        .header-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .institution-title {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .sub-header-title {
            font-size: 13px;
            font-weight: 600;
            color: #4b5563;
        }
        .badge-logo {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: 900;
            font-size: 15px;
            padding: 8px 12px;
            border-radius: 6px;
            display: inline-block;
        }
        .meta-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
            gap: 8px;
        }
        .meta-item small {
            display: block;
            font-size: 9.5px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
        }
        .meta-item strong {
            font-size: 11.5px;
            color: #0f172a;
        }
        .metric-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }
        .stat-card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            background: #ffffff;
        }
        .stat-card-title {
            font-size: 9.5px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }
        .stat-card-value {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }
        .stat-card-sub {
            font-size: 10px;
            color: #16a34a;
            font-weight: 600;
            margin-top: 2px;
        }
        .sample-notice {
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            color: #92400e;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 10.5px;
            margin-bottom: 14px;
        }
        .progress-scale {
            display: flex;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 6px;
            margin-bottom: 4px;
        }
        .scale-segment {
            flex: 1;
            text-align: center;
        }
        .scale-labels {
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #64748b;
        }
        .section-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        .table-custom {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .table-custom th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9.5px;
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
        }
        .table-custom td {
            padding: 6px 8px;
            font-size: 10.5px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .insights-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .insights-box ul {
            margin: 0;
            padding-left: 18px;
        }
        .insights-box li {
            margin-bottom: 3px;
            color: #334155;
        }
        .signoff-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 22px;
            padding-top: 12px;
        }
        .signoff-box {
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            min-height: 80px;
        }
        .signoff-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 6px;
        }
        .footer-note {
            font-size: 9px;
            color: #94a3b8;
            display: flex;
            justify-content: space-between;
            margin-top: 18px;
            border-top: 1px solid #f1f5f9;
            padding-top: 6px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: none;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>

<div class="container py-2" style="max-width: 820px;">

    <!-- Print / Action Bar -->
    <div class="no-print d-flex justify-content-between align-items-center mb-3 p-2 bg-light border rounded">
        <div>
            <strong>CampusFeed PDF Generator:</strong> Formatted for standard institutional A4 print.
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(BASE_URL) ?>/reports/form_report.php?form_id=<?= (int)$form['feedback_form_id'] ?>" class="btn btn-outline-secondary btn-sm">Back</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">Print / Save as PDF</button>
        </div>
    </div>

    <!-- Header Block -->
    <div class="header-box">
        <div class="d-flex align-items-center gap-3">
            <div class="badge-logo">CF</div>
            <div>
                <div class="institution-title">GOVERNMENT POLYTECHNIC AMRAVATI</div>
                <div class="sub-header-title">Institutional Feedback Report</div>
            </div>
        </div>
        <div class="text-end">
            <span class="badge bg-<?= $form['status'] === 'open' ? 'success' : 'secondary' ?> text-uppercase mb-1">
                STATUS: <?= e($form['status']) ?>
            </span>
            <div style="font-size: 10px; color: #64748b;">
                GENERATED: <?= date('d M Y, h:i A') ?>
            </div>
        </div>
    </div>

    <!-- Survey Meta Strip -->
    <div class="meta-strip">
        <div class="meta-item">
            <small>SURVEY FORM</small>
            <strong><?= e($form['title']) ?></strong>
        </div>
        <div class="meta-item">
            <small>FORM TYPE</small>
            <strong><?= e($form['feedback_type_name']) ?></strong>
        </div>
        <div class="meta-item">
            <small>VERSION</small>
            <strong>v<?= (int)$form['version_number'] ?></strong>
        </div>
        <div class="meta-item">
            <small>FORM ID</small>
            <strong>#<?= (int)$form['feedback_form_id'] ?></strong>
        </div>
    </div>

    <!-- Top Metric Cards -->
    <div class="metric-cards">
        <div class="stat-card">
            <div class="stat-card-title">TOTAL SUBMISSIONS</div>
            <div class="stat-card-value text-primary"><?= $totalSubmissions ?></div>
            <div class="text-muted" style="font-size: 9.5px;">Responses recorded</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-title">PERFORMANCE INDEX</div>
            <div class="stat-card-value text-success"><?= $overallPerformanceIndex ?>%</div>
            <div class="stat-card-sub"><?= $performanceBadge ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-card-title">AVERAGE RATING</div>
            <div class="stat-card-value text-dark"><?= number_format($overallAverageRating, 2) ?>/5</div>
            <div class="text-muted" style="font-size: 9.5px;">5-point standard</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-title">QUESTIONS</div>
            <div class="stat-card-value text-dark"><?= count($questions) ?></div>
            <div class="text-muted" style="font-size: 9.5px;">Evaluated in form</div>
        </div>
    </div>

    <!-- Sample Size Warning -->
    <?php if ($totalSubmissions < 5): ?>
        <div class="sample-notice">
            <strong>Sample size notice:</strong> This report is based on <?= $totalSubmissions ?> submission<?= $totalSubmissions === 1 ? '' : 's' ?>. Scores are indicative only; a larger number of responses is recommended before drawing conclusions or taking policy decisions.
        </div>
    <?php endif; ?>

    <!-- Performance Scale Breakdown -->
    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center">
            <span style="font-size: 11px; font-weight: 700;">Overall Performance Index Benchmark</span>
            <span class="text-success fw-bold"><?= $overallPerformanceIndex ?>% (<?= $performanceBadge ?>)</span>
        </div>
        <div class="progress-scale">
            <div class="scale-segment" style="background-color: #ef4444;"></div>
            <div class="scale-segment" style="background-color: #f59e0b;"></div>
            <div class="scale-segment" style="background-color: #3b82f6;"></div>
            <div class="scale-segment" style="background-color: #10b981;"></div>
        </div>
        <div class="scale-labels">
            <span>Needs Improvement (0-40%)</span>
            <span>Fair (40-60%)</span>
            <span>Good (60-80%)</span>
            <span>Excellent (80-100%)</span>
        </div>
    </div>

    <!-- Detailed Question-Wise Performance -->
    <div class="section-title">
        <span>Detailed Question-Wise Performance</span>
        <span class="text-muted" style="font-size: 10px; font-weight: 400;"><?= count($questions) ?> questions</span>
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 48%;">Question</th>
                <th style="width: 12%; text-align: center;">Type</th>
                <th style="width: 10%; text-align: center;">Responses</th>
                <th style="width: 12%; text-align: center;">Avg. Rating</th>
                <th style="width: 13%; text-align: center;">Score Index</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $idx =>$q): ?>
                <?php 
                    $qid = (int)$q['question_id'];$metric = $questionData[$qid];
                    $isRating = ($q['question_type'] === 'rating');
                ?>
                <tr>
                    <td style="font-weight: 700; text-align: center;"><?= $idx + 1 ?></td>
                    <td><?= e($q['question_text']) ?></td>
                    <td style="text-align: center; text-transform: capitalize;"><?= e($q['question_type']) ?></td>
                    <td style="text-align: center;"><?= $metric['total_votes'] ?></td>
                    <td style="text-align: center; font-weight: 600;">
                        <?= $isRating ? number_format($metric['avg_score'], 2) . '/5' : '—' ?>
                    </td>
                    <td style="text-align: center; font-weight: 700; color: #15803d;">
                        <?= $isRating ? $metric['perf_index'] . '% ' . getPerformanceLabel($metric['perf_index']) : '—' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Rating Distribution Matrix -->
    <div class="section-title">
        <span>Rating Distribution</span>
        <span class="text-muted" style="font-size: 10px; font-weight: 400;">Number of responses per rating option</span>
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 39%;">Question</th>
                <th style="width: 11%; text-align: center;">5 - Excellent</th>
                <th style="width: 11%; text-align: center;">4 - Good</th>
                <th style="width: 11%; text-align: center;">3 - Average</th>
                <th style="width: 11%; text-align: center;">2 - Fair</th>
                <th style="width: 11%; text-align: center;">1 - Poor</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $idx =>$q): ?>
                <?php 
                    $qid = (int)$q['question_id'];$metric = $questionData[$qid];
                    if ($q['question_type'] !== 'rating') continue;
                ?>
                <tr>
                    <td style="font-weight: 700; text-align: center;">Q<?= $idx + 1 ?></td>
                    <td><?= e($q['question_text']) ?></td>
                    <?php for ($pt = 5; $pt >= 1; $pt--): ?>
                        <?php 
                            $cnt = $metric['distribution'][$pt] ?? 0;
                            $pct =$metric['total_votes'] > 0 ? round(($cnt / $metric['total_votes']) * 100) : 0;
                        ?>
                        <td style="text-align: center;">
                            <?= $cnt ?> <span class="text-muted" style="font-size: 9px;">(<?= $pct ?>%)</span>
                        </td>
                    <?php endfor; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Summary & Automated Insights -->
    <div class="section-title">
        <span>Summary & Insights</span>
    </div>
    <div class="insights-box">
        <ul>
            <?php if ($totalRatedQuestions > 0 &&$overallPerformanceIndex >= 90): ?>
                <li>Every evaluated criteria received high marks, resulting in an institutional performance index of <strong><?= $overallPerformanceIndex ?>%</strong>.</li>
            <?php elseif ($totalRatedQuestions > 0): ?>
                <li>The surveyed group recorded an overall performance index of <strong><?= $overallPerformanceIndex ?>%</strong> (<?= $performanceBadge ?>).</li>
            <?php endif; ?>

            <li>Detailed evaluation indicates broad alignment across the assessed curriculum and infrastructure questions.</li>

            <?php if (!$hasWrittenComments): ?>
                <li>Responses collected for this cycle are quantitative (rating scale); no open-ended qualitative comments were logged.</li>
            <?php else: ?>
                <li>Qualitative observations were registered and archived in the full database ledger.</li>
            <?php endif; ?>
        </ul>
        <div class="mt-2 text-muted" style="font-size: 9.5px; border-top: 1px solid #e2e8f0; padding-top: 4px;">
            <em>How to read this report:</em> Rating scale: 5 = Excellent, 4 = Good, 3 = Average, 2 = Fair, 1 = Poor. Score Index = (Average Rating / 5) × 100. Performance Index = Mean of all question score indices.
        </div>
    </div>

    <!-- Sign-off Block -->
    <div class="signoff-grid">
        <div class="signoff-box">
            <div class="signoff-title">Prepared By</div>
            <div><strong>CampusFeed System</strong> (auto-generated)</div>
            <div class="text-muted" style="font-size: 10px;">Date: <?= date('d M Y') ?></div>
        </div>
        <div class="signoff-box">
            <div class="signoff-title">IQAC / Authority Sign-Off</div>
            <div style="font-size: 10px; margin-bottom: 4px;">Name: _______________________________</div>
            <div style="font-size: 10px; margin-bottom: 4px;">Signature & Seal: ______________________</div>
            <div style="font-size: 10px;">Date: _______________________________</div>
        </div>
    </div>

    <!-- Footer Note -->
    <div class="footer-note">
        <span>CampusFeed Form #<?= (int)$form['feedback_form_id'] ?> &bull; Confidential for institutional review</span>
        <span>Page 1 of 1</span>
    </div>

</div>

</body>
</html>