<?php
// ============================================================
// API — GENERATE QR
// GET ?study_id=X
// Returns the public survey URL string for QRCode.js to render
// QR image itself is generated CLIENT-SIDE by QRCode.js
// ============================================================
ob_start();

require_once __DIR__ . '/../includes/auth.php';
require_login();

ob_clean();
header('Content-Type: application/json; charset=utf-8');

$user_id  = current_user_id();
$db       = get_db();
$study_id = (int)($_GET['study_id'] ?? 0);

if ($study_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid study ID.']);
    exit;
}

// ── Ownership check + fetch token ─────────────────────────
$stmt = $db->prepare("
    SELECT id, public_token, status, title
    FROM studies
    WHERE id = ? AND user_id = ?
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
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

// Generate token if missing (shouldn't normally happen — created on study insert)
if (empty($study['public_token'])) {
    $new_token = generate_token(); // bin2hex(random_bytes(16)) from helpers.php
    $upd = $db->prepare("UPDATE studies SET public_token = ? WHERE id = ? AND user_id = ?");
    if ($upd) {
        $upd->bind_param('sii', $new_token, $study_id, $user_id);
        $upd->execute();
        $upd->close();
        $study['public_token'] = $new_token;
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not generate token: ' . $db->error]);
        exit;
    }
}

$public_url = BASE_URL . '/respondent/splash.php?token=' . $study['public_token'];

echo json_encode([
    'success'      => true,
    'study_id'     => (int) $study['id'],
    'public_token' => $study['public_token'],
    'url'          => $public_url,
    'title'        => $study['title'],
    'status'       => $study['status']
]);
exit;