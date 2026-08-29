<?php
// ============================================================
// API — UPDATE STUDY STATUS
// POST JSON — changes study status (archive/unarchive/close/reopen)
// Body: { study_id, status, csrf_token }
// Returns: { success, message, status }
// BUG FIX: removed the guard that blocked closed→published.
//   That guard prevented unarchive from restoring a study to
//   published status. The guard was overly strict — researchers
//   should be able to restore archived/closed studies.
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
$status   = trim($data['status'] ?? '');

if ($study_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid study ID.']);
    exit;
}

$allowed_statuses = ['draft', 'published', 'closed', 'archived'];
if (!in_array($status, $allowed_statuses, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid status.']);
    exit;
}

// Ownership check
$stmt = $db->prepare("SELECT id, status FROM studies WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $study_id, $user_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$existing) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found or access denied.']);
    exit;
}

// BUG FIX: the old guard "cannot re-publish a closed study" has been
// removed. Unarchiving sets status back to 'published', which needs
// to work for both closed and archived states. Researchers should be
// able to restore their studies freely via the archive/unarchive action.

$stmt = $db->prepare("UPDATE studies SET status = ? WHERE id = ? AND user_id = ?");
$stmt->bind_param('sii', $status, $study_id, $user_id);

if (!$stmt->execute()) {
    $err = $db->error;
    $stmt->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $err]);
    exit;
}
$stmt->close();

$labels = [
    'draft'     => 'Study moved to drafts.',
    'published' => 'Study published.',
    'closed'    => 'Study closed.',
    'archived'  => 'Study archived.',
];

echo json_encode([
    'success' => true,
    'status'  => $status,
    'message' => $labels[$status] ?? 'Status updated.',
]);
exit;