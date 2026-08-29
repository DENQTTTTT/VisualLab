<?php
// ============================================================
// VISUALLAB — API: export-csv.php
// GET ?study_id=X
// Streams a CSV file of all responses for a study
// Researcher only
// ============================================================
ob_start();
require_once __DIR__ . '/../includes/auth.php';
require_login();
ob_clean();

$user_id  = current_user_id();
$db       = get_db();
$study_id = (int)($_GET['study_id'] ?? $_GET['id'] ?? 0);

if ($study_id <= 0) {
    http_response_code(422);
    die('Invalid study ID.');
}

// Ownership check + get study title
$stmt = $db->prepare("SELECT id, title FROM studies WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $study_id, $user_id);
$stmt->execute();
$study = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$study) {
    http_response_code(404);
    die('Study not found.');
}

// Fetch all enabled questions for this study (for column headers)
$stmt = $db->prepare("
    SELECT id, section, question_text, question_type, order_index
    FROM questions
    WHERE (study_id = ? OR study_id IS NULL) AND is_enabled = 1
    ORDER BY section, order_index
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch all submitted respondents
$stmt = $db->prepare("
    SELECT id, session_token, randomized_order, age, gender, monthly_income, submitted_at
    FROM respondents
    WHERE study_id = ? AND is_submitted = 1
    ORDER BY submitted_at ASC
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$respondents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch all responses for this study — index by respondent_id + question_id
$stmt = $db->prepare("
    SELECT rs.respondent_id, rs.question_id, rs.answer
    FROM responses rs
    INNER JOIN respondents rp ON rp.id = rs.respondent_id
    WHERE rp.study_id = ? AND rp.is_submitted = 1
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$resp_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Build response lookup [respondent_id][question_id] = answer
$resp_map = [];
foreach ($resp_rows as $r) {
    $resp_map[$r['respondent_id']][$r['question_id']] = $r['answer'];
}

// Stream CSV headers
$safe_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $study['title']);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="visuallab_' . $safe_title . '_responses.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fwrite($out, "\xEF\xBB\xBF");

// Header row
$headers = ['Respondent #', 'Submitted At', 'Ad Order Shown', 'Age', 'Gender', 'Monthly Income'];
foreach ($questions as $q) {
    $section = ucfirst($q['section']);
    $short   = mb_substr($q['question_text'], 0, 50);
    $headers[] = "[{$section}] {$short}";
}
fputcsv($out, $headers);

// Data rows
foreach ($respondents as $i => $rp) {
    $row = [
        $i + 1,
        $rp['submitted_at'],
        $rp['randomized_order'],
        $rp['age']            ?? '',
        $rp['gender']         ?? '',
        $rp['monthly_income'] ?? '',
    ];
    foreach ($questions as $q) {
        $row[] = $resp_map[$rp['id']][$q['id']] ?? '';
    }
    fputcsv($out, $row);
}

fclose($out);
exit;