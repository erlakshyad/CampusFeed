<?php

// Load application configuration.
require_once __DIR__ . '/../config/app.php';

// Load database connection.
require_once __DIR__ . '/../config/database.php';

// Load helper functions.
require_once __DIR__ . '/../includes/functions.php';

// Load session and authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Allow root admin, admin, and department incharge roles safely
if (function_exists('requireRole')) {
    requireRole(['root_admin', 'admin', 'department_incharge']);
}
$currentUser = currentUser();

$form_id = isset($_GET['form_id']) ? (int)$_GET['form_id'] : 0;
$feedback_type_id = isset($_GET['feedback_type_id']) ? (int)$_GET['feedback_type_id'] : 0;
$dept_id = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : 0;

if (($currentUser['role'] ?? '') === 'department_incharge') {
    $dept_id = (int)($currentUser['department_id'] ?? 0);
}

// If form_id is not provided but feedback_type_id is (Root Admin category click), find the latest form for this type
if ($form_id <= 0 &&$feedback_type_id > 0) {
    $findForm =$pdo->prepare('SELECT feedback_form_id FROM FEEDBACK_FORMS WHERE feedback_type_id = ? ORDER BY feedback_form_id DESC LIMIT 1');
    $findForm->execute([$feedback_type_id]);
    $form_id = (int)$findForm->fetchColumn();
}

if ($form_id <= 0) {
    header('Location: ' . BASE_URL . '/admin/reports.php');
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
        die('Feedback form not found.');
    }

    // Fetch Department Details if scoped
    $department = null;
    if ($dept_id > 0) {
        $deptStmt =$pdo->prepare('SELECT * FROM `DEPARTMENTS` WHERE department_id = :dept_id LIMIT 1');
        $deptStmt->execute([':dept_id' =>$dept_id]);
        $department =$deptStmt->fetch(PDO::FETCH_ASSOC);
    }

    // 2. Fetch total unique submissions (scoped by department if specified)
    if ($dept_id > 0) {
        $submissionsCountStmt =$pdo->prepare(
            'SELECT COUNT(DISTINCT fs.submission_id)
            FROM `FEEDBACK_SUBMISSIONS` fs
            JOIN `FEEDBACK_FORM_ACTIVATIONS` ffa ON fs.activation_id = ffa.activation_id
            WHERE ffa.feedback_form_id = :id AND fs.department_id = :dept_id AND fs.submission_status = "submitted"'
        );
        $submissionsCountStmt->execute([':id' => $form_id, ':dept_id' =>$dept_id]);
    } else {
        $submissionsCountStmt =$pdo->prepare(
            'SELECT COUNT(DISTINCT fs.submission_id)
            FROM `FEEDBACK_SUBMISSIONS` fs
            JOIN `FEEDBACK_FORM_ACTIVATIONS` ffa ON fs.activation_id = ffa.activation_id
            WHERE ffa.feedback_form_id = :id AND fs.submission_status = "submitted"'
        );
        $submissionsCountStmt->execute([':id' =>$form_id]);
    }
    $totalSubmissions = (int)$submissionsCountStmt->fetchColumn();

    // 3. Fetch questions
    $qStmt =$pdo->prepare(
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
    $qStmt->execute([':id' =>$form_id]);
    $questions =$qStmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Compute metrics, distribution, and predominant response label (5-Tier Scale)
    $questionData = [];$totalWeightedScoreSum = 0.0;
    $totalRatedQuestions = 0;
    $overallRatingSum = 0.0;
    $hasWrittenComments = false;
    $allMaxRating = true;

    foreach ($questions as$q) {
        $qid = (int)$q['question_id'];
        $scaleId = (int)$q['rating_scale_id'];

        if ($q['question_type'] === 'rating') {
            if ($dept_id > 0) {
                $optStmt =$pdo->prepare(
                    'SELECT 
                        rso.option_id,
                        rso.option_label,
                        rso.display_order,
                        COALESCE(ssov.point_value, (6 - rso.display_order)) AS point_value,
                        COUNT(CASE WHEN fs.submission_id IS NOT NULL THEN fr.response_id END) AS vote_count
                    FROM `RATING_SCALE_OPTIONS` rso
                    LEFT JOIN `SCORING_SCHEME_OPTION_VALUES` ssov 
                        ON ssov.option_id = rso.option_id 
                       AND ssov.scoring_scheme_id = :scheme_id
                    LEFT JOIN `FEEDBACK_RESPONSES` fr 
                        ON fr.rating_option_id = rso.option_id 
                       AND fr.question_id = :qid
                    LEFT JOIN `FEEDBACK_SUBMISSIONS` fs 
                        ON fs.submission_id = fr.submission_id 
                       AND fs.department_id = :dept_id
                       AND fs.submission_status = "submitted"
                    WHERE rso.rating_scale_id = :scale_id
                    GROUP BY rso.option_id, rso.option_label, rso.display_order, ssov.point_value
                    ORDER BY rso.display_order DESC'
                );
                $optStmt->execute([
                    ':scheme_id' => (int)$form['scoring_scheme_id'],
                    ':qid'       => $qid,
                    ':dept_id'   => $dept_id,
                    ':scale_id'  => $scaleId
                ]);
            } else {
                $optStmt =$pdo->prepare(
                    'SELECT 
                        rso.option_id,
                        rso.option_label,
                        rso.display_order,
                        COALESCE(ssov.point_value, (6 - rso.display_order)) AS point_value,
                        COUNT(CASE WHEN fs.submission_id IS NOT NULL THEN fr.response_id END) AS vote_count
                    FROM `RATING_SCALE_OPTIONS` rso
                    LEFT JOIN `SCORING_SCHEME_OPTION_VALUES` ssov 
                        ON ssov.option_id = rso.option_id 
                       AND ssov.scoring_scheme_id = :scheme_id
                    LEFT JOIN `FEEDBACK_RESPONSES` fr 
                        ON fr.rating_option_id = rso.option_id 
                       AND fr.question_id = :qid
                    LEFT JOIN `FEEDBACK_SUBMISSIONS` fs 
                        ON fs.submission_id = fr.submission_id 
                       AND fs.submission_status = "submitted"
                    WHERE rso.rating_scale_id = :scale_id
                    GROUP BY rso.option_id, rso.option_label, rso.display_order, ssov.point_value
                    ORDER BY rso.display_order DESC'
                );
                $optStmt->execute([
                    ':scheme_id' => (int)$form['scoring_scheme_id'],
                    ':qid'       => $qid,
                    ':scale_id'  => $scaleId
                ]);
            }
            $options =$optStmt->fetchAll(PDO::FETCH_ASSOC);

            $questionVotes = 0;
            $questionPoints = 0.0;
            $maxPoint = 5.0;
            $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

            foreach ($options as$opt) {
                $votes = (int)$opt['vote_count'];
                $pt = (int)round((float)$opt['point_value']);
                $questionVotes +=$votes;
                $questionPoints += ($votes * (float)$opt['point_value']);

                if (isset($distribution[$pt])) {$distribution[$pt] +=$votes;
                }
            }

            $avgScore =$questionVotes > 0 ? ($questionPoints / $questionVotes) : 0.0;
            $perfIndex = ($maxPoint > 0 &&$avgScore > 0) ? (($avgScore / $maxPoint) * 100) : 0.0;

            if ($questionVotes > 0) {
                $totalWeightedScoreSum +=$perfIndex;
                $totalRatedQuestions++;
                $overallRatingSum +=$avgScore;
                if ($avgScore < 5.0) {$allMaxRating = false;
                }
            }

            // 5-Tier Response Label Determination
            $dominantLabel = 'No Responses';
            if ($questionVotes > 0) {
                if ($avgScore >= 4.5)$dominantLabel = 'Excellent';
                elseif ($avgScore >= 3.5)$dominantLabel = 'Very Good';
                elseif ($avgScore >= 2.8)$dominantLabel = 'Good';
                elseif ($avgScore >= 2.0)$dominantLabel = 'Fair';
                else $dominantLabel = 'Poor';
            }

            $questionData[$qid] = [
                'options'        => $options,
                'distribution'   => $distribution,
                'total_votes'    => $questionVotes,
                'avg_score'      => round($avgScore, 2),
                'perf_index'     => round($perfIndex, 1), 'dominant_label' =>$dominantLabel
            ];
        } else {
            if ($dept_id > 0) {
                $txtStmt =$pdo->prepare(
                    'SELECT fr.response_text
                    FROM `FEEDBACK_RESPONSES` fr
                    INNER JOIN `FEEDBACK_SUBMISSIONS` fs 
                        ON fs.submission_id = fr.submission_id 
                       AND fs.department_id = :dept_id
                       AND fs.submission_status = "submitted"
                    WHERE fr.question_id = :qid AND fr.response_text IS NOT NULL AND TRIM(fr.response_text) != ""'
                );
                $txtStmt->execute([':qid' => $qid, ':dept_id' =>$dept_id]);
            } else {
                $txtStmt =$pdo->prepare(
                    'SELECT fr.response_text
                    FROM `FEEDBACK_RESPONSES` fr
                    INNER JOIN `FEEDBACK_SUBMISSIONS` fs 
                        ON fs.submission_id = fr.submission_id 
                       AND fs.submission_status = "submitted"
                    WHERE fr.question_id = :qid AND fr.response_text IS NOT NULL AND TRIM(fr.response_text) != ""'
                );
                $txtStmt->execute([':qid' =>$qid]);
            }
            $textResponses =$txtStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($textResponses)) {$hasWrittenComments = true;
            }

            $questionData[$qid] = [
                'text_responses' => $textResponses,
                'total_votes'    => count($textResponses),
                'dominant_label' => count($textResponses) > 0 ? 'Recorded' : 'None'
            ];
        }
    }

    $overallPerformanceIndex =$totalRatedQuestions > 0 ? round($totalWeightedScoreSum / $totalRatedQuestions, 1) : 0.0;
    $overallAverageRating =$totalRatedQuestions > 0 ? round($overallRatingSum / $totalRatedQuestions, 2) : 0.0;

    // Official 5-Tier Performance Scale Mapping function
    function getPerformanceLabel($index) {
        if ($index >= 80) return 'Excellent';
        if ($index >= 65) return 'Very Good';
        if ($index >= 50) return 'Good';
        if ($index >= 35) return 'Fair';
        return 'Poor';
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
            margin: 10mm 14mm 8mm 14mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
            background-color: #f1f5f9;
            margin: 0;
            padding: 24px 0;
            font-size: 11px;
            line-height: 1.4;
        }
        .report-page {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            border-radius: 6px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
        .no-print {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 18px;
            max-width: 820px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            font-size: 11.5px;
            padding: 6px 14px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
        }
        .btn-primary {
            background-color: #1e40af;
            color: #ffffff;
            border: 1px solid #1e40af;
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
        }
        .btn-outline {
            background-color: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-outline:hover {
            background-color: #f8fafc;
        }
        
        /* Official Insignia & Header */
        .doc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #8b2616;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .header-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .inst-logo {
            height: 52px;
            width: auto;
            object-fit: contain;
            display: block;
        }
        .inst-title {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            color: #992e1e;
            letter-spacing: 0.4px;
            margin: 0;
            line-height: 1.2;
        }
        .inst-subtitle {
            font-size: 11px;
            font-weight: 600;
            color: #4b5563;
            margin: 2px 0 0 0;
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
            padding: 2px 8px;
            border-radius: 3px;
            margin-top: 4px;
            font-size: 9px;
        }
        
        /* 8-Card Metric Grid */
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
            background-color: #fffbeb;
            border-left: 3px solid #f59e0b;
            padding: 6px 10px;
            font-size: 9.5px;
            color: #334155;
            margin-bottom: 10px;
            border-top: 1px solid #fef3c7;
            border-right: 1px solid #fef3c7;
            border-bottom: 1px solid #fef3c7;
            border-radius: 0 4px 4px 0;
        }

        /* 5-Tier Benchmark Bar */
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
            font-size: 7.5px;
            color: #64748b;
        }

        /* Tables & Submissions */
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

        /* 5-Tier Question Response Badges */
        .resp-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.2px;
            color: #ffffff;
        }
        .badge-excellent { background-color: #16a34a; }
        .badge-very-good { background-color: #0284c7; }
        .badge-good { background-color: #0ea5e9; }
        .badge-fair { background-color: #f59e0b; }
        .badge-poor { background-color: #dc2626; }

        /* Summary & Insights */
        .insights-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 7px 12px;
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
            line-height: 1.35;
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
            padding: 8px 12px;
            min-height: 70px;
            font-size: 9.5px;
        }
        .signoff-lbl {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f172a;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }
        .signoff-field {
            margin-bottom: 4px;
            color: #334155;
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
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .report-page {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<!-- Toolbar (hidden on print) -->
<div class="no-print">
    <div>
        <strong style="color: #0f172a;">CampusFeed Report Viewer</strong>
        <span style="color: #64748b; font-size: 11px; margin-left: 6px;">Institutional Print-Ready Preview</span>
    </div>
    <div style="display: flex; gap: 8px;">
        <?php if (($currentUser['role'] ?? '') === 'department_incharge'): ?>
            <a href="<?= e(BASE_URL) ?>/department/reports.php" class="btn btn-outline">Back to Reports</a>
        <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/admin/reports.php" class="btn btn-outline">Back to Reports</a>
        <?php endif; ?>
        <button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
    </div>
</div>

<div class="report-page">

    <!-- Official Header with Emblem -->
    <div class="doc-header">
        <div class="header-brand">
            <img src="<?= e(BASE_URL) ?>/assets/gpa-logo.png" alt="Govt. Polytechnic Amravati" class="inst-logo">
            <div>
                <h1 class="inst-title">GOVERNMENT POLYTECHNIC, AMRAVATI</h1>
                <p class="inst-subtitle">An Autonomous Institute of Govt. of Maharashtra.</p>
                <?php if ($department): ?>
                    <p style="font-size: 10px; font-weight: 700; color: #1e40af; margin: 3px 0 0 0;">Department Scope: <?= e($department['department_name']) ?> (<?= e($department['department_code']) ?>)</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="header-meta">
            <div><strong>GENERATED</strong></div>
            <div><?= date('d M Y, h:i A') ?></div>
            <div class="badge-status">STATUS: <?= e($form['status']) ?></div>
        </div>
    </div>

    <!-- 8-Card Metric Grid -->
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

    <!-- Sample Size Warning -->
    <?php if ($totalSubmissions < 5): ?>
        <div class="sample-warning">
            <strong>Sample size notice.</strong> This report is based on <?= $totalSubmissions ?> submission<?= $totalSubmissions === 1 ? '' : 's' ?>. Scores are indicative only; a larger number of responses is recommended before drawing conclusions or taking decisions.
        </div>
    <?php endif; ?>

    <!-- 5-Tier Performance Scale Track -->
    <div class="section-bar">
        <div class="section-bar-header">
            <span>Overall Performance (5-Tier Scale)</span>
            <span style="font-weight: normal; color: #64748b;">Index scale: 0-100% &nbsp; <strong><?= $overallPerformanceIndex ?>%</strong></span>
        </div>
        <div class="scale-track">
            <div style="background-color: #dc2626;" title="Poor (0-35%)"></div>
            <div style="background-color: #f59e0b;" title="Fair (35-50%)"></div>
            <div style="background-color: #0ea5e9;" title="Good (50-65%)"></div>
            <div style="background-color: #0284c7;" title="Very Good (65-80%)"></div>
            <div style="background-color: #16a34a;" title="Excellent (80-100%)"></div>
        </div>
        <div class="scale-legend">
            <span>Poor (0-35%)</span>
            <span>Fair (35-50%)</span>
            <span>Good (50-65%)</span>
            <span>Very Good (65-80%)</span>
            <span>Excellent (80-100%)</span>
        </div>
    </div>

    <!-- Question Response Table -->
    <div class="block-title">
        <span>Recorded Question Responses</span>
        <span class="block-subtitle"><?= count($questions) ?> questions evaluated</span>
    </div>
    <table class="tbl-report">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">#</th>
                <th style="width: 74%;">Question</th>
                <th style="width: 20%;" class="text-center">Response (5-Tier)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $idx =>$q): ?>
                <?php 
                    $qid = (int)$q['question_id'];
                    $metric =$questionData[$qid];$label = $metric['dominant_label'] ?? 'N/A';$badgeClass = 'badge-good';
                    if ($label === 'Excellent')$badgeClass = 'badge-excellent';
                    elseif ($label === 'Very Good')$badgeClass = 'badge-very-good';
                    elseif ($label === 'Good')$badgeClass = 'badge-good';
                    elseif ($label === 'Fair')$badgeClass = 'badge-fair';
                    elseif ($label === 'Poor')$badgeClass = 'badge-poor';
                ?>
                <tr>
                    <td class="text-center" style="font-weight: 700;"><?= $idx + 1 ?></td>
                    <td>
                        <?= e($q['question_text']) ?>
                        <span style="color: #ef4444; font-weight: bold;">*</span>
                    </td>
                    <td class="text-center">
                        <span class="resp-badge <?= $badgeClass ?>">
                            <?= e($label) ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Detailed Question Performance -->
    <div class="block-title">
        <span>Detailed Question-Wise Performance</span>
        <span class="block-subtitle">Quantitative Metrics</span>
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

    <!-- Rating Distribution Matrix -->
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
                <th style="width: 11%;" class="text-center">3 - Satisfactory</th>
                <th style="width: 11%;" class="text-center">2 - Average</th>
                <th style="width: 11%;" class="text-center">1 - Needs Improvement</th>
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
            <?php if ($totalRatedQuestions > 0 && $allMaxRating &&$totalSubmissions > 0): ?>
                <li>Every question received the maximum rating of 5/5, giving an overall performance index of <strong><?= $overallPerformanceIndex ?>%</strong> (Excellent).</li>
            <?php elseif ($totalRatedQuestions > 0): ?>
                <li>The surveyed group recorded an overall performance index of <strong><?= $overallPerformanceIndex ?>%</strong> (<?= $performanceBadge ?>).</li>
            <?php endif; ?>

            <li>Institutional curriculum and infrastructure parameters are evaluated across the 5-tier academic rubric.</li>

            <?php if (!$hasWrittenComments): ?>
                <li>Responses are quantitative (rating) only; no written comments were collected in this form.</li>
            <?php else: ?>
                <li>Qualitative observations and suggestions were recorded and archived.</li>
            <?php endif; ?>
        </ul>
        <div class="read-note">
            <strong>How to read this report (5-Tier Scale).</strong> Rating scale: 5 = Excellent, 4 = Good, 3 = Satisfactory, 2 = Average, 1 = Needs Improvement. Score Index = average rating / maximum rating &times; 100. Performance Index = mean of all question score indices. Responses are anonymous and reported in aggregate.
        </div>
    </div>

    <!-- Sign-off Block -->
    <div class="signoff-container">
        <div class="signoff-cell">
            <div class="signoff-lbl">Prepared By</div>
            <div class="signoff-field">CampusFeed (auto-generated)</div>
            <div style="color: #64748b; margin-top: 4px;">Date: <?= date('d M Y') ?></div>
        </div>
        <div class="signoff-cell">
            <div class="signoff-lbl">Head of Department</div>
            <div class="signoff-field">Department: <?= $department ? e($department['department_name']) : '___________________' ?></div>
            <div class="signoff-field">Date: _________________________________</div>
            <div class="signoff-field">Signature: _________________________________</div>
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