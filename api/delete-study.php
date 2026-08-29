<?php
// ============================================================
// VISUALLAB — API: delete-study.php
// POST JSON — permanently deletes a study + all related data
// Body: { study_id, csrf_token }
// Returns: { success, message }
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

// Ownership check
$stmt = $db->prepare("SELECT id FROM studies WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $study_id, $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    $stmt->close();
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Study not found or access denied.']);
    exit;
}
$stmt->close();

// Delete ad image files from disk first
$stmt = $db->prepare("SELECT image_path FROM advertisements WHERE study_id = ?");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$ad_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($ad_rows as $ad) {
    if (!empty($ad['image_path'])) {
        delete_ad_image($ad['image_path']);
    }
}

// Delete all related records in correct FK order
// responses → respondents → questions (custom) → advertisements → studies
$db->begin_transaction();

try {
    // Delete responses for this study's respondents
    $stmt = $db->prepare("
        DELETE rs FROM responses rs
        INNER JOIN respondents rp ON rp.id = rs.respondent_id
        WHERE rp.study_id = ?
    ");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $stmt->close();

    // Delete respondents
    $stmt = $db->prepare("DELETE FROM respondents WHERE study_id = ?");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $stmt->close();

    // Delete custom questions for this study
    $stmt = $db->prepare("DELETE FROM questions WHERE study_id = ?");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $stmt->close();

    // Delete advertisements
    $stmt = $db->prepare("DELETE FROM advertisements WHERE study_id = ?");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $stmt->close();

    // Delete the study itself
    $stmt = $db->prepare("DELETE FROM studies WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $study_id, $user_id);
    $stmt->execute();
    $stmt->close();

    $db->commit();

    echo json_encode(['success' => true, 'message' => 'Study deleted successfully.']);

} catch (Exception $e) {
    $db->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()]);
}
exit;