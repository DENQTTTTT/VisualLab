<?php
// ============================================================
// API — DELETE AD
// POST JSON → { csrf_token, ad_id }
// Deletes DB row + image file, verifies ownership via study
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

$user_id = current_user_id();
$db      = get_db();
$ad_id   = (int)($data['ad_id'] ?? 0);

if ($ad_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid ad ID.']);
    exit;
}

// ── Fetch ad + verify ownership via study ─────────────────
$stmt = $db->prepare("
    SELECT a.id, a.image_path
    FROM advertisements a
    JOIN studies s ON s.id = a.study_id
    WHERE a.id = ? AND s.user_id = ?
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
    exit;
}
$stmt->bind_param('ii', $ad_id, $user_id);
$stmt->execute();
$ad = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$ad) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ad not found or access denied.']);
    exit;
}

// ── Delete DB row ──────────────────────────────────────────
$del = $db->prepare("DELETE FROM advertisements WHERE id = ?");
if (!$del) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
    exit;
}
$del->bind_param('i', $ad_id);
if (!$del->execute()) {
    $err = $db->error;
    $del->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB execute error: ' . $err]);
    exit;
}
$del->close();

// ── Delete file from disk ──────────────────────────────────
$disk_path = UPLOAD_DIR . basename($ad['image_path']);
if (file_exists($disk_path)) {
    @unlink($disk_path);
}

echo json_encode(['success' => true, 'message' => 'Ad deleted.']);
exit;