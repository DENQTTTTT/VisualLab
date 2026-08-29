<?php
// ============================================================
// VISUALLAB — API: get-responses.php
// GET ?study_id=X
// Returns all responses + respondent demographics for a study
// Researcher only
// ============================================================
ob_start();
require_once __DIR__ . '/../includes/auth.php';
require_login();
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$user_id  = current_user_id();
$db       = get_db();
$study_id = (int)($_GET['study_id'] ?? 0);

if ($study_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid study ID.']);
    exit;
}

// Ownership check
$stmt = $db->prepare("SELECT id FROM studies WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $study_id, $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    $stmt->close();
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found.']);
    exit;
}
$stmt->close();

// ── Resolve questions (mirrors fetch-study.php dedup logic) ─
// Study-specific first; fall back to global if none exist.
$stmt = $db->prepare("
    SELECT id, section, question_text, question_type, order_index
    FROM questions
    WHERE study_id = ? AND is_enabled = 1
    ORDER BY section, order_index
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$study_qs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($study_qs)) {
    $stmt = $db->prepare("
        SELECT id, section, question_text, question_type, order_index
        FROM questions
        WHERE study_id IS NULL AND is_enabled = 1
        ORDER BY section, order_index
    ");
    $stmt->execute();
    $study_qs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$valid_q_ids = array_column($study_qs, 'id');

// ── Total submitted respondents ─────────────────────────────
$stmt = $db->prepare("
    SELECT COUNT(*) AS c FROM respondents
    WHERE study_id = ? AND is_submitted = 1
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// ── Variant selection counts (submitted only) ───────────────
$stmt = $db->prepare("
    SELECT rs.answer AS label, COUNT(*) AS count
    FROM responses rs
    INNER JOIN respondents rp ON rp.id = rs.respondent_id
    INNER JOIN questions q    ON q.id  = rs.question_id
    WHERE rp.study_id     = ?
      AND rp.is_submitted = 1
      AND q.question_type = 'variant_selection'
    GROUP BY rs.answer
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$variant_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$variant_counts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
foreach ($variant_rows as $row) {
    if (isset($variant_counts[$row['label']])) {
        $variant_counts[$row['label']] = (int)$row['count'];
    }
}

// ── Per-question distributions (submitted only, no dupes) ───
$questions = [];

if (!empty($valid_q_ids)) {
    $placeholders = implode(',', array_fill(0, count($valid_q_ids), '?'));
    $types        = str_repeat('i', count($valid_q_ids));

    $sql = "
        SELECT q.id, q.section, q.question_text, q.question_type,
               COUNT(rs.id) AS response_count,
               GROUP_CONCAT(rs.answer ORDER BY rs.answer SEPARATOR ',') AS answers
        FROM questions q
        LEFT JOIN (
            SELECT rs2.question_id, rs2.id, rs2.answer
            FROM responses rs2
            INNER JOIN respondents rp2 ON rp2.id = rs2.respondent_id
            WHERE rp2.study_id = ? AND rp2.is_submitted = 1
        ) rs ON rs.question_id = q.id
        WHERE q.id IN ($placeholders)
        GROUP BY q.id, q.section, q.question_text, q.question_type
        ORDER BY q.section, q.order_index
    ";

    $stmt        = $db->prepare($sql);
    $bind_values = array_merge([$study_id], $valid_q_ids);
    $bind_types  = 'i' . $types;
    $bind_refs   = [&$bind_types];
    foreach ($bind_values as $k => $v) {
        $bind_refs[] = &$bind_values[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_refs);
    $stmt->execute();
    $q_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($q_rows as $q) {
        $answers_raw = $q['answers'] ? explode(',', $q['answers']) : [];
        if ($q['question_type'] === 'variant_selection') {
            $dist = ['A'=>0,'B'=>0,'C'=>0,'D'=>0];
            foreach ($answers_raw as $a) { if (isset($dist[$a])) $dist[$a]++; }
        } else {
            $dist = ['1'=>0,'2'=>0,'3'=>0,'4'=>0,'5'=>0];
            foreach ($answers_raw as $a) { if (isset($dist[$a])) $dist[$a]++; }
        }
        $questions[] = [
            'id'             => (int)$q['id'],
            'section'        => $q['section'],
            'question_text'  => $q['question_text'],
            'question_type'  => $q['question_type'],
            'response_count' => (int)$q['response_count'],
            'distribution'   => $dist,
        ];
    }
}

// ── Demographics aggregation ────────────────────────────────
$stmt = $db->prepare("
    SELECT age, gender, monthly_income
    FROM respondents
    WHERE study_id = ? AND is_submitted = 1
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$resp_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$age_groups  = ['18-24'=>0,'25-34'=>0,'35-44'=>0,'45+'=>0];
$genders     = ['Male'=>0,'Female'=>0,'Non-binary'=>0,'Prefer not to say'=>0];
$generations = ['Gen Z'=>0,'Gen Y'=>0,'Gen X'=>0,'Boomer'=>0];

// Income keys MUST match exactly what save-demographics.php accepts
// and what demographics.php dropdowns send.
$incomes = [
    '₱5,000 and below'  => 0,
    '₱5,001 – ₱10,000'  => 0,
    '₱10,001 – ₱15,000' => 0,
    '₱15,001 – ₱20,000' => 0,
    '₱20,001 and above'  => 0,
    'Prefer not to say'  => 0,
];

foreach ($resp_rows as $r) {
    $age = (int)($r['age'] ?? 0);

    if      ($age >= 18 && $age <= 24) $age_groups['18-24']++;
    elseif  ($age >= 25 && $age <= 34) $age_groups['25-34']++;
    elseif  ($age >= 35 && $age <= 44) $age_groups['35-44']++;
    elseif  ($age >= 45)               $age_groups['45+']++;

    if      ($age >= 18 && $age <= 27) $generations['Gen Z']++;
    elseif  ($age >= 28 && $age <= 43) $generations['Gen Y']++;
    elseif  ($age >= 44 && $age <= 59) $generations['Gen X']++;
    elseif  ($age >= 60)               $generations['Boomer']++;

    $g = $r['gender'] ?? 'Prefer not to say';
    if (isset($genders[$g])) $genders[$g]++;

    $inc = $r['monthly_income'] ?? 'Prefer not to say';
    if (isset($incomes[$inc])) {
        $incomes[$inc]++;
    } else {
        // Catch any legacy or unexpected values gracefully
        $incomes[$inc] = ($incomes[$inc] ?? 0) + 1;
    }
}

echo json_encode([
    'success'        => true,
    'total'          => $total,
    'variant_counts' => $variant_counts,
    'questions'      => $questions,
    'demographics'   => [
        'age_groups'  => $age_groups,
        'genders'     => $genders,
        'generations' => $generations,
        'incomes'     => $incomes,
    ],
]);
exit;