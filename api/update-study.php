<?php
// ============================================================
// API — UPDATE STUDY
// POST JSON → updates existing study details
// ============================================================
ob_start();
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/auth.php';
require_login();

ob_clean();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Actual method: ' . $_SERVER['REQUEST_METHOD']]);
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
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token. Refresh the page.']);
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
$own = $db->prepare("SELECT id, public_token FROM studies WHERE id = ? AND user_id = ?");
if (!$own) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $db->error]);
    exit;
}
$own->bind_param('ii', $study_id, $user_id);
$own->execute();
$existing = $own->get_result()->fetch_assoc();
$own->close();

if (!$existing) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found or access denied.']);
    exit;
}

// ── Validate ───────────────────────────────────────────────
$title = trim($data['title'] ?? '');
if ($title === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Experiment title is required.']);
    exit;
}
if (mb_strlen($title) > 100) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Title must be 100 characters or less.']);
    exit;
}

$description     = trim($data['description']     ?? '');
$category        = trim($data['category']        ?? 'Marketing');
$experiment_goal = trim($data['experiment_goal'] ?? 'Engagement');
$language        = trim($data['language']        ?? 'English');

$survey_duration = (int) preg_replace('/[^0-9]/', '', (string)($data['survey_duration'] ?? '7'));
if ($survey_duration <= 0) $survey_duration = 7;

$response_target = (int) preg_replace('/[^0-9]/', '', (string)($data['response_target'] ?? '300'));
$response_target = max(1, $response_target);

// ── Randomize toggles ──────────────────────────────────────
$randomize_ad_order = isset($data['randomize_ad_order']) ? (int)(bool)$data['randomize_ad_order'] : 1;
$randomize_options  = isset($data['randomize_options'])  ? (int)(bool)$data['randomize_options']  : 1;

$ta_raw = $data['target_audience'] ?? '';
if (is_array($ta_raw)) {
    $target_audience = json_encode(array_values(array_filter(array_map('trim', $ta_raw))));
} else {
    $decoded = json_decode((string)$ta_raw, true);
    $target_audience = is_array($decoded)
        ? json_encode(array_values($decoded))
        : (string)$ta_raw;
}

$allowed_categories = ['Marketing','Branding','Content','Product','Design','Others'];
$allowed_goals      = ['Engagement','Conversion Rate','Sales','Lead Generation','Others'];
$allowed_languages  = ['English','Filipino'];
if (!in_array($category,        $allowed_categories, true)) $category        = 'Marketing';
if (!in_array($experiment_goal, $allowed_goals,      true)) $experiment_goal = 'Engagement';
if (!in_array($language,        $allowed_languages,  true)) $language        = 'English';

// ── Update ─────────────────────────────────────────────────
$stmt = $db->prepare("
    UPDATE studies
    SET title               = ?,
        description         = ?,
        target_audience     = ?,
        category            = ?,
        experiment_goal     = ?,
        response_target     = ?,
        survey_duration     = ?,
        language            = ?,
        randomize_ad_order  = ?,
        randomize_options   = ?
    WHERE id = ? AND user_id = ?
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
    exit;
}

// Type string (12 params):
// s → title, description, target_audience, category, experiment_goal
// i → response_target, survey_duration
// s → language
// i → randomize_ad_order, randomize_options, study_id, user_id
$stmt->bind_param(
    'sssssiisiiii',
    $title,
    $description,
    $target_audience,
    $category,
    $experiment_goal,
    $response_target,
    $survey_duration,
    $language,
    $randomize_ad_order,
    $randomize_options,
    $study_id,
    $user_id
);

error_log("randomize_ad_order: $randomize_ad_order, randomize_options: $randomize_options");

if (!$stmt->execute()) {
    $err = $db->error;
    $stmt->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB execute error: ' . $err]);
    exit;
}
$stmt->close();

echo json_encode([
    'success'      => true,
    'study_id'     => $study_id,
    'public_token' => $existing['public_token'],
    'message'      => 'Study updated.'
]);
exit;