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
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 8mm 12mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #111827;
            background-color: #fff;
            margin: 0;
            padding: 0;
            font-size: 11px;
            line-height: 1.35;
        }
        .report-wrapper {
            max-width: 800px;
            margin: 0 auto;
            padding: 10px;
        }
        .no-print {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .btn {
            font-size: 11px;
            padding: 5px 12px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
        }
        .btn-primary {
            background-color: #1e3a8a;
            color: #fff;
            border: 1px solid #1e3a8a;
        }
        .btn-outline {
            background-color: #fff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        
        /* Official Header */
        .doc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo-box {
            background: #0f172a;
            color: #fff;
            font-weight: 900;
            font-size: 16px;
            padding: 6px 10px;
            border-radius: 4px;
            letter-spacing: 0.5px;
        }
        .inst-title {
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.4px;
            margin: 0;
        }
        .inst-subtitle {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin: 1px 0 0 0;
        }
        .header-meta {
            text-align: right;
            font-size: 9.5px;
            color: #64748b;
        }
        .badge-status {
            display: inline-block;
            background-color: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 3px;
            margin-top: 3px;
            font-size: 9px;
        }
        
        /* 8-Block Metric Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            margin-bottom: 10px;
        }
        .info-card {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 8px;
            background: #ffffff;
        }
        .info-label {
            font-size: 8.5px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 2px;
        }
        .info-val {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .info-sub {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 1px;
        }

        /* Notice Box */
        .sample-warning {
            background-color: #f8fafc;
            border-left: 3px solid #f59e0b;
            padding: 6px 10px;
            font-size: 9.5px;
            color: #334155;
            margin-bottom: 10px;
            border-top: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            border-radius: 0 4px 4px 0;
        }

        /* Scale Bar Section */
        .section-bar {
            margin-bottom: 10px;
        }
        .section-bar-header {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .scale-track {
            display: flex;
            height: 7px;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 3px;
        }
        .scale-track div {
            flex: 1;
        }
        .scale-legend {
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            color: #64748b;
        }

        /* Tables */
        .block-title {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            margin-top: 8px;
            margin-bottom: 5px;
        }
        .block-subtitle {
            font-size: 9px;
            font-weight: normal;
            color: #64748b;
        }
        table.tbl-report {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 10px;
        }
        table.tbl-report th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #e2e8f0;
            font-size: 9px;
        }
        table.tbl-report td {
            padding: 5px 6px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }

        /* Summary & Insights */
        .insights-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 8px;
        }
        .insights-card ul {
            margin: 0;
            padding-left: 16px;
            font-size: 9.5px;
        }
        .insights-card li {
            margin-bottom: 2px;
            color: #334155;
        }
        .read-note {
            font-size: 8.5px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            margin-top: 5px;
            line-height: 1.3;
        }

        /* Sign-Off Block */
        .signoff-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 10px;
            padding-top: 6px;
        }
        .signoff-cell {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 10px;
            min-height: 60px;
            font-size: 9.5px;
        }
        .signoff-lbl {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 4px;
        }

        /* Footer */
        .doc-footer {
            display: flex;
            justify-content: space-between;
            font-size: 8.5px;
            color: #94a3b8;
            margin-top: 8px;
            border-top: 1px solid #f1f5f9;
            padding-top: 4px;
        }

        @media print {
            .no-print { display: none !important; }
            .report-wrapper { max-width: 100%; padding: 0; }
        }
    </style>
</head>
<body>

<div class="report-wrapper">

    <!-- Action Toolbar (hidden on print/PDF) -->
    <div class="no-print">
        <span style="font-size: 11px; font-weight: 600;">CampusFeed Official Print Layout</span>
        <div>
            <a href="<?= e(BASE_URL) ?>/reports/form_report.php?form_id=<?= (int)$form['feedback_form_id'] ?>" class="btn btn-outline">Back</a>
            <button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
        </div>
    </div>

    <!-- Official Document Header -->
    <div class="doc-header">
        <div class="header-brand">
            <div class="logo-box">CF</div>
            <div>
                <h1 class="inst-title">GOVERNMENT POLYTECHNIC AMRAVATI</h1>
                <p class="inst-subtitle">Institutional Feedback Report</p>
            </div>
        </div>
        <div class="header-meta">
            <div><strong>GENERATED</strong></div>
            <div><?= date('d M Y, h:i A') ?></div>
            <div class="badge-status">STATUS: <?= e($form['status']) ?></div>
        </div>
    </div>

    <!-- 8-Block Metric Grid -->
    <div class="info-grid">
        <div class="info-card">
            <div class="info-label">SURVEY FORM</div>
            <div class="info-val"><?= e($form['title']) ?></div>
        </div>
        <div class="info-card">
            <div class="info-label">TOTAL SUBMISSIONS</div>
            <div class="info-val"><?= $totalSubmissions ?></div>
            <div class="info-sub">Responses recorded</div>
        </div>
        <div class="info-card">
            <div class="info-label">VERSION</div>
            <div class="info-val">v<?= (int)$form['version_number'] ?></div>
        </div>
        <div class="info-card">
            <div class="info-label">FORM TYPE</div>
            <div class="info-val"><?= e($form['feedback_type_name']) ?></div>
        </div>

        <div class="info-card">
            <div class="info-label">FORM ID</div>
            <div class="info-val">#<?= (int)$form['feedback_form_id'] ?></div>
        </div>
        <div class="info-card">
            <div class="info-label">PERFORMANCE INDEX</div>
            <div class="info-val" style="color: #16a34a;"><?= $overallPerformanceIndex ?>%</div>
            <div class="info-sub"><?= $performanceBadge ?></div>
        </div>
        <div class="info-card">
            <div class="info-label">AVERAGE RATING</div>
            <div class="info-val"><?= number_format($overallAverageRating, 2) ?>/5</div>
        </div>
        <div class="info-card">
            <div class="info-label">QUESTIONS</div>
            <div class="info-val"><?= count($questions) ?></div>
            <div class="info-sub">Evaluated in this form</div>
        </div>
    </div>

    <!-- Sample Size Notice -->
    <?php if ($totalSubmissions < 5): ?>
        <div class="sample-warning">
            <strong>Sample size notice.</strong> This report is based on <?= $totalSubmissions ?> submission<?= $totalSubmissions === 1 ? '' : 's' ?>. Scores are indicative only; a larger number of responses is recommended before drawing conclusions or taking decisions.
        </div>
    <?php endif; ?>

    <!-- Overall Performance Scale -->
    <div class="section-bar">
        <div class="section-bar-header">
            <span>Overall Performance</span>
            <span style="font-weight: normal; color: #64748b;">Index scale: 0-100% &nbsp; <strong><?= $overallPerformanceIndex ?>%</strong></span>
        </div>
        <div class="scale-track">
            <div style="background-color: #ef4444;"></div>
            <div style="background-color: #f59e0b;"></div>
            <div style="background-color: #3b82f6;"></div>
            <div style="background-color: #10b981;"></div>
        </div>
        <div class="scale-legend">
            <span>Needs Improvement (0-40%)</span>
            <span>Fair (40-60%)</span>
            <span>Good (60-80%)</span>
            <span>Excellent (80-100%)</span>
        </div>
    </div>

    <!-- Detailed Question-Wise Performance -->
    <div class="block-title">
        <span>Detailed Question-Wise Performance</span>
        <span class="block-subtitle"><?= count($questions) ?> questions</span>
    </div>
    <table class="tbl-report">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 47%;">Question</th>
                <th style="width: 12%;" class="text-center">Type</th>
                <th style="width: 11%;" class="text-center">Responses</th>
                <th style="width: 12%;" class="text-center">Avg. Rating</th>
                <th style="width: 13%;" class="text-center">Score Index</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $idx =>$q): ?>
                <?php 
                    $qid = (int)$q['question_id'];$metric = $questionData[$qid];
                    $isRating = ($q['question_type'] === 'rating');
                ?>
                <tr>
                    <td class="text-center" style="font-weight: 700;"><?= $idx + 1 ?></td>
                    <td><?= e($q['question_text']) ?></td>
                    <td class="text-center" style="text-transform: capitalize;"><?= e($q['question_type']) ?></td>
                    <td class="text-center"><?= $metric['total_votes'] ?></td>
                    <td class="text-center" style="font-weight: 600;">
                        <?= $isRating ? number_format($metric['avg_score'], 2) . '/5' : '—' ?>
                    </td>
                    <td class="text-center" style="font-weight: 700; color: #15803d;">
                        <?= $isRating ? $metric['perf_index'] . '% ' . getPerformanceLabel($metric['perf_index']) : '—' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Rating Distribution Table -->
    <div class="block-title">
        <span>Rating Distribution</span>
        <span class="block-subtitle">Number of responses per rating</span>
    </div>
    <table class="tbl-report">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">#</th>
                <th style="width: 39%;">Question</th>
                <th style="width: 11%;" class="text-center">5 - Excellent</th>
                <th style="width: 11%;" class="text-center">4 - Good</th>
                <th style="width: 11%;" class="text-center">3 - Average</th>
                <th style="width: 11%;" class="text-center">2 - Fair</th>
                <th style="width: 11%;" class="text-center">1 - Poor</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $idx =>$q): ?>
                <?php 
                    $qid = (int)$q['question_id'];$metric = $questionData[$qid];
                    if ($q['question_type'] !== 'rating') continue;
                ?>
                <tr>
                    <td class="text-center" style="font-weight: 700;">Q<?= $idx + 1 ?></td>
                    <td><?= e($q['question_text']) ?></td>
                    <?php for ($pt = 5; $pt >= 1; $pt--): ?>
                        <?php 
                            $cnt = $metric['distribution'][$pt] ?? 0;
                            $pct =$metric['total_votes'] > 0 ? round(($cnt / $metric['total_votes']) * 100) : 0;
                        ?>
                        <td class="text-center">
                            <?= $cnt ?> <span style="font-size: 8.5px; color: #64748b;">(<?= $pct ?>%)</span>
                        </td>
                    <?php endfor; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Summary & Insights -->
    <div class="block-title">
        <span>Summary & Insights</span>
    </div>
    <div class="insights-card">
        <ul>
            <?php if ($totalRatedQuestions > 0 &&$overallPerformanceIndex >= 90): ?>
                <li>Every question received high ratings, giving an overall performance index of <strong><?= $overallPerformanceIndex ?>%</strong>.</li>
            <?php elseif ($totalRatedQuestions > 0): ?>
                <li>The evaluated survey recorded an overall performance index of <strong><?= $overallPerformanceIndex ?>%</strong> (<?= $performanceBadge ?>).</li>
            <?php endif; ?>

            <li>Institutional curriculum and infrastructure parameters are positively scored by respondents.</li>

            <?php if (!$hasWrittenComments): ?>
                <li>Responses are quantitative (rating) only; no written comments were collected in this form.</li>
            <?php else: ?>
                <li>Qualitative observations and suggestions were recorded and archived.</li>
            <?php endif; ?>
        </ul>
        <div class="read-note">
            <strong>How to read this report.</strong> Rating scale: 5 = Excellent, 4 = Good, 3 = Average, 2 = Fair, 1 = Poor. Score Index = average rating / maximum rating &times; 100. Performance Index = mean of all question score indices. Responses are anonymous and reported in aggregate.
        </div>
    </div>

    <!-- Sign-Off Block -->
    <div class="signoff-container">
        <div class="signoff-cell">
            <div class="signoff-lbl">Prepared By</div>
            <div>CampusFeed (auto-generated)</div>
            <div style="color: #64748b; margin-top: 2px;">Date: <?= date('d M Y') ?></div>
        </div>
        <div class="signoff-cell">
            <div class="signoff-lbl">IQAC / Authority Sign-Off</div>
            <div style="margin-bottom: 2px;">Name: _________________________________</div>
            <div style="margin-bottom: 2px;">Signature & Seal: ________________________</div>
            <div>Date: _________________________________</div>
        </div>
    </div>

    <!-- Footer Note -->
    <div class="doc-footer">
        <span>CampusFeed Form #<?= (int)$form['feedback_form_id'] ?></span>
        <span>Confidential for institutional use</span>
        <span>Page 1 of 1</span>
    </div>

</div>

</body>
</html>