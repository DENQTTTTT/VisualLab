<?php
// ============================================================
// API — CREATE STUDY
// POST JSON → inserts new study draft, returns study_id
// ============================================================

// Prevent any stray output before headers
ob_start();

require_once __DIR__ . '/../includes/auth.php';
require_login();

// Kill any buffered output that would corrupt JSON
ob_clean();
header('Content-Type: application/json; charset=utf-8');

// ── Method check ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Read + decode body ─────────────────────────────────────
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid or missing JSON body. Received: ' . substr($raw, 0, 100)]);
    exit;
}

// ── CSRF ───────────────────────────────────────────────────
if (!verify_csrf($data['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token. Try refreshing the page.']);
    exit;
}

$user_id = current_user_id();
$db      = get_db();

// ── Validate inputs ────────────────────────────────────────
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

// survey_duration: strip non-digits (handles "7 days" or plain "7")
$survey_duration = (int) preg_replace('/[^0-9]/', '', (string)($data['survey_duration'] ?? '7'));
if ($survey_duration <= 0) $survey_duration = 7;

$response_target = (int) preg_replace('/[^0-9]/', '', (string)($data['response_target'] ?? '300'));
$response_target = max(1, $response_target);
$randomize_ad_order = isset($data['randomize_ad_order']) ? (int)(bool)$data['randomize_ad_order'] : 1;
$randomize_options  = isset($data['randomize_options'])  ? (int)(bool)$data['randomize_options']  : 1;

// target_audience — JS sends JSON array string e.g. '["Gen Z","Students"]'
$ta_raw = $data['target_audience'] ?? '';
if (is_array($ta_raw)) {
    $target_audience = json_encode(array_values(array_filter(array_map('trim', $ta_raw))));
} else {
    $decoded = json_decode((string)$ta_raw, true);
    $target_audience = is_array($decoded)
        ? json_encode(array_values($decoded))
        : (string)$ta_raw;
}

// Enum guards — never trust client values
$allowed_categories = ['Marketing','Branding','Content','Product','Design','Others'];
$allowed_goals      = ['Engagement','Conversion Rate','Sales','Lead Generation','Others'];
$allowed_languages  = ['English','Filipino'];
if (!in_array($category,        $allowed_categories, true)) $category        = 'Marketing';
if (!in_array($experiment_goal, $allowed_goals,      true)) $experiment_goal = 'Engagement';
if (!in_array($language,        $allowed_languages,  true)) $language        = 'English';

// ── Generate unique public_token ───────────────────────────
$public_token = '';
$attempts = 0;
do {
    $public_token = bin2hex(random_bytes(16)); // 32-char hex
    $chk = $db->prepare("SELECT id FROM studies WHERE public_token = ?");
    if (!$chk) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
        exit;
    }
    $chk->bind_param('s', $public_token);
    $chk->execute();
    $chk->store_result();
    $exists = $chk->num_rows > 0;
    $chk->close();
    $attempts++;
} while ($exists && $attempts < 10);

// ── Prepare INSERT ─────────────────────────────────────────
// NEW INSERT
$stmt = $db->prepare("
    INSERT INTO studies
        (user_id, title, description, target_audience, category,
         experiment_goal, response_target, survey_duration, language,
         status, public_token, randomize_ad_order, randomize_options, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?, ?, ?, NOW())
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
    exit;
}

// Type string breakdown (10 params):
// i  → user_id
// s  → title
// s  → description
// s  → target_audience
// s  → category
// s  → experiment_goal
// i  → response_target
// i  → survey_duration
// s  → language
// s  → public_token
$stmt->bind_param(
    'isssssiissii',
    $user_id,
    $title,
    $description,
    $target_audience,
    $category,
    $experiment_goal,
    $response_target,
    $survey_duration,
    $language,
    $public_token,
    $randomize_ad_order,
    $randomize_options
);
error_log("randomize_ad_order: $randomize_ad_order, randomize_options: $randomize_options");
if (!$stmt->execute()) {
    $err = $db->error;
    $stmt->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB execute error: ' . $err]);
    exit;
}

$study_id = (int) $stmt->insert_id;
$stmt->close();

echo json_encode([
    'success'      => true,
    'study_id'     => $study_id,
    'public_token' => $public_token,
    'message'      => 'Study created.'
]);
exit;