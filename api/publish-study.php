<?php
// ============================================================
// API — PUBLISH STUDY
// POST JSON → validates readiness, sets status = published
// Body: { csrf_token, study_id }
// BUG FIX: already-published studies now return HTTP 200 with
//   success:true so the JS doesn't throw on !res.ok.
//   create-study.js handles the "already published" message
//   gracefully by redirecting to dashboard.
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

// ── Fetch study ────────────────────────────────────────────
$stmt = $db->prepare("SELECT * FROM studies WHERE id = ? AND user_id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $db->error]);
    exit;
}
$stmt->bind_param('ii', $study_id, $user_id);
$stmt->execute();
$study = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$study) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found or access denied.']);
    exit;
}

$public_url = BASE_URL . '/respondent/splash.php?token=' . $study['public_token'];

if ($study['status'] === 'published') {
    echo json_encode([
        'success'      => true,
        'study_id'     => $study_id,
        'public_token' => $study['public_token'],
        'public_url'   => $public_url,
        'message'      => 'Study is already published.',
    ]);
    exit;
}

// ── Pre-publish checks ─────────────────────────────────────
if (empty(trim((string)$study['title']))) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Study must have a title before publishing.']);
    exit;
}

$ad_stmt = $db->prepare("SELECT design_label FROM advertisements WHERE study_id = ?");
if (!$ad_stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $db->error]);
    exit;
}
$ad_stmt->bind_param('i', $study_id);
$ad_stmt->execute();
$ad_rows   = $ad_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$ad_stmt->close();
$ad_labels = array_column($ad_rows, 'design_label');

if (!in_array('A', $ad_labels, true) || !in_array('B', $ad_labels, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'You must upload at least Variant A and Variant B before publishing.']);
    exit;
}

$q_stmt = $db->prepare("SELECT COUNT(*) FROM questions WHERE study_id = ? AND is_enabled = 1");
if (!$q_stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $db->error]);
    exit;
}
$q_stmt->bind_param('i', $study_id);
$q_stmt->execute();
$q_stmt->bind_result($q_count);
$q_stmt->fetch();
$q_stmt->close();

if ((int)$q_count === 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'You must have at least one enabled question before publishing.']);
    exit;
}

// ── Set status = published + published_at = NOW() ──────────
$upd = $db->prepare("UPDATE studies SET status = 'published', published_at = NOW() WHERE id = ? AND user_id = ?");
if (!$upd) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
    exit;
}
$upd->bind_param('ii', $study_id, $user_id);
if (!$upd->execute()) {
    $err = $db->error;
    $upd->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB execute error: ' . $err]);
    exit;
}
$upd->close();

echo json_encode([
    'success'      => true,
    'study_id'     => $study_id,
    'public_token' => $study['public_token'],
    'public_url'   => $public_url,
    'message'      => 'Study published successfully.',
]);
exit;