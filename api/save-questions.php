<?php
// ============================================================
// API — SAVE QUESTIONS
// POST JSON → replaces all study-specific questions
// Standard questions stored per-study so is_enabled can vary.
// Custom questions also stored with study_id.
// ============================================================
ob_start();

require_once __DIR__ . '/../includes/auth.php';
require_login();

ob_clean();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON.']);
    exit;
}

if (!verify_csrf($data['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

$user_id  = current_user_id();
$db       = get_db();
$study_id = (int)($data['study_id'] ?? 0);

if ($study_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid study ID.']);
    exit;
}

// ── Ownership check ────────────────────────────────────────
$own = $db->prepare("SELECT id FROM studies WHERE id = ? AND user_id = ?");
if (!$own) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $db->error]);
    exit;
}
$own->bind_param('ii', $study_id, $user_id);
$own->execute();
$own->store_result();
$found = $own->num_rows > 0;
$own->close();

if (!$found) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found or access denied.']);
    exit;
}

$questions = $data['questions'] ?? [];
if (!is_array($questions) || count($questions) === 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'No questions provided.']);
    exit;
}

$allowed_sections = ['perception','cognitive','emotional','behavioral','custom'];
$allowed_types    = ['variant_selection','rating_scale'];

// ── Transaction ────────────────────────────────────────────
$db->begin_transaction();

try {
    // 1. Delete all existing study-specific question rows
    $del = $db->prepare("DELETE FROM questions WHERE study_id = ?");
    if (!$del) throw new Exception('Prepare delete failed: ' . $db->error);
    $del->bind_param('i', $study_id);
    if (!$del->execute()) throw new Exception('Delete failed: ' . $db->error);
    $del->close();

    // 2. Insert all questions fresh
    $ins = $db->prepare("
        INSERT INTO questions
            (study_id, section, question_text, question_type,
             is_required, is_enabled, order_index, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    if (!$ins) throw new Exception('Prepare insert failed: ' . $db->error);

    $saved = 0;
    foreach ($questions as $q) {
        $section       = trim((string)($q['section']       ?? 'custom'));
        $question_text = trim((string)($q['question_text'] ?? ''));
        $question_type = trim((string)($q['question_type'] ?? 'variant_selection'));
        $is_required   = isset($q['is_required'])  ? (int)(bool)$q['is_required']  : 1;
        $is_enabled    = isset($q['is_enabled'])   ? (int)(bool)$q['is_enabled']   : 1;
        $order_index   = (int)($q['order_index']  ?? 0);

        if ($question_text === '') continue;
        if (!in_array($section,       $allowed_sections, true)) $section       = 'custom';
        if (!in_array($question_type, $allowed_types,    true)) $question_type = 'variant_selection';

        // Type string (7 params):
        // i → study_id
        // s → section, question_text, question_type
        // i → is_required, is_enabled, order_index
        $ins->bind_param(
            'isssiii',
            $study_id,
            $section,
            $question_text,
            $question_type,
            $is_required,
            $is_enabled,
            $order_index
        );
        if (!$ins->execute()) throw new Exception('Insert failed: ' . $db->error);
        $saved++;
    }
    $ins->close();

    $db->commit();

} catch (Exception $e) {
    $db->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

echo json_encode([
    'success'         => true,
    'questions_saved' => $saved,
    'message'         => $saved . ' questions saved successfully.'
]);
exit;