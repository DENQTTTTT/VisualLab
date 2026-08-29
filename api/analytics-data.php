<?php
// ============================================================
// VISUALLAB — API: analytics-data.php
// GET ?study_id=X&question_id=Y (optional question_id)
// Returns chart-ready data for a specific question or overview
// Researcher only
// ============================================================
ob_start();
require_once __DIR__ . '/../includes/auth.php';
require_login();
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$user_id     = current_user_id();
$db          = get_db();
$study_id    = (int)($_GET['study_id']    ?? 0);
$question_id = (int)($_GET['question_id'] ?? 0);

if ($study_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid study ID.']);
    exit;
}

// Ownership check
$stmt = $db->prepare("
    SELECT s.id, s.title, s.created_at, s.survey_duration, s.response_target, s.status
    FROM studies s
    WHERE s.id = ? AND s.user_id = ?
");
$stmt->bind_param('ii', $study_id, $user_id);
$stmt->execute();
$study = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$study) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found.']);
    exit;
}

// Total respondents
$stmt = $db->prepare("SELECT COUNT(*) AS c FROM respondents WHERE study_id = ? AND is_submitted = 1");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$total_respondents = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Ads/variants for this study
$stmt = $db->prepare("SELECT design_label, image_path FROM advertisements WHERE study_id = ? ORDER BY design_label");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$ads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$variant_labels = array_column($ads, 'design_label');

// If specific question requested
if ($question_id > 0) {
    $stmt = $db->prepare("
        SELECT id, section, question_text, question_type
        FROM questions WHERE id = ? AND is_enabled = 1
    ");
    $stmt->bind_param('i', $question_id);
    $stmt->execute();
    $question = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$question) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Question not found.']);
        exit;
    }

    // Get answer distribution for this question
    $stmt = $db->prepare("
        SELECT rs.answer, COUNT(*) AS count
        FROM responses rs
        INNER JOIN respondents rp ON rp.id = rs.respondent_id
        WHERE rp.study_id = ? AND rp.is_submitted = 1 AND rs.question_id = ?
        GROUP BY rs.answer
    ");
    $stmt->bind_param('ii', $study_id, $question_id);
    $stmt->execute();
    $answer_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if ($question['question_type'] === 'variant_selection') {
        $dist = ['A'=>0,'B'=>0,'C'=>0,'D'=>0];
        foreach ($answer_rows as $r) { if (isset($dist[$r['answer']])) $dist[$r['answer']] = (int)$r['count']; }
    } else {
        $dist = ['1'=>0,'2'=>0,'3'=>0,'4'=>0,'5'=>0];
        foreach ($answer_rows as $r) { if (isset($dist[$r['answer']])) $dist[$r['answer']] = (int)$r['count']; }
    }

    $total_q = array_sum($dist);
    $chart_data = [];
    foreach ($dist as $label => $count) {
        $chart_data[] = [
            'label'   => $question['question_type'] === 'variant_selection' ? 'Variant ' . $label : 'Rating ' . $label,
            'count'   => $count,
            'percent' => $total_q > 0 ? round($count / $total_q * 100) : 0,
        ];
    }

    echo json_encode([
        'success'    => true,
        'question'   => $question,
        'chart_data' => $chart_data,
        'total'      => $total_q,
    ]);
    exit;
}

// ── Overview — variant performance across ALL variant_selection questions ──
$stmt = $db->prepare("
    SELECT rs.answer AS variant, COUNT(*) AS count
    FROM responses rs
    INNER JOIN respondents rp ON rp.id = rs.respondent_id
    INNER JOIN questions q ON q.id = rs.question_id
    WHERE rp.study_id = ?
      AND rp.is_submitted = 1
      AND q.question_type = 'variant_selection'
    GROUP BY rs.answer
    ORDER BY rs.answer
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$overview_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$variant_counts = [];
foreach ($variant_labels as $lbl) $variant_counts[$lbl] = 0;
foreach ($overview_rows as $r) {
    if (isset($variant_counts[$r['variant']])) {
        $variant_counts[$r['variant']] = (int)$r['count'];
    }
}
$total_variant = array_sum($variant_counts);

$overview_chart = [];
foreach ($variant_counts as $lbl => $cnt) {
    $overview_chart[] = [
        'label'   => 'Variant ' . $lbl,
        'count'   => $cnt,
        'percent' => $total_variant > 0 ? round($cnt / $total_variant * 100) : 0,
    ];
}

// End date
$end_date = null;
if (!empty($study['survey_duration'])) {
    $dur = (int)preg_replace('/[^0-9]/', '', $study['survey_duration']);
    if ($dur > 0) {
        $end_date = (new DateTime($study['created_at']))->modify("+{$dur} days")->format('Y-m-d');
    }
}

echo json_encode([
    'success'            => true,
    'study'              => [
        'id'              => (int)$study['id'],
        'title'           => $study['title'],
        'status'          => $study['status'],
        'start_date'      => (new DateTime($study['created_at']))->format('Y-m-d'),
        'end_date'        => $end_date,
        'response_target' => (int)$study['response_target'],
        'variant_count'   => count($ads),
    ],
    'total_respondents'  => $total_respondents,
    'overview_chart'     => $overview_chart,
    'variant_counts'     => $variant_counts,
    'total_variant'      => $total_variant,
]);
exit;