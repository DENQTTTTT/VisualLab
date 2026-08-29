<?php
// ============================================================
// API — UPLOAD AD IMAGE
// POST multipart/form-data
// Fields: csrf_token, study_id, label (A/B/C/D), image (file)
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

// CSRF from POST field (multipart — no JSON body)
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

$user_id  = current_user_id();
$db       = get_db();
$study_id = (int)($_POST['study_id'] ?? 0);
$label    = strtoupper(trim($_POST['label'] ?? ''));

if ($study_id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid study ID.']);
    exit;
}
if (!in_array($label, ['A','B','C','D'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid design label. Must be A, B, C, or D.']);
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

// ── File upload check ──────────────────────────────────────
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    $upload_errors = [
        1 => 'File exceeds server upload limit (upload_max_filesize in php.ini).',
        2 => 'File exceeds form MAX_FILE_SIZE.',
        3 => 'File only partially uploaded.',
        4 => 'No file uploaded.',
        6 => 'Missing temp folder.',
        7 => 'Failed to write to disk.',
        8 => 'Upload stopped by PHP extension.',
    ];
    $code = (int)($_FILES['image']['error'] ?? 4);
    $msg  = $upload_errors[$code] ?? 'Unknown upload error (code ' . $code . ').';
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

$file     = $_FILES['image'];
$tmp_path = $file['tmp_name'];
$filename = $file['name'];
$filesize = (int)$file['size'];

// Size
if ($filesize > MAX_FILE_SIZE) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'File size exceeds 2MB limit. Your file: ' . round($filesize/1048576, 2) . 'MB.']);
    exit;
}

// MIME — server-side finfo, not client-declared
$finfo     = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($tmp_path);
if (!in_array($mime_type, ALLOWED_TYPES, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, and WEBP files are allowed. Detected: ' . $mime_type]);
    exit;
}

// Extension
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXT, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid file extension: .' . $ext]);
    exit;
}

// ── Ensure upload dir exists ───────────────────────────────
if (!is_dir(UPLOAD_DIR)) {
    if (!mkdir(UPLOAD_DIR, 0755, true)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not create upload directory: ' . UPLOAD_DIR]);
        exit;
    }
}
if (!is_writable(UPLOAD_DIR)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload directory is not writable: ' . UPLOAD_DIR]);
    exit;
}

// ── Build filename ─────────────────────────────────────────
$safe_name = 'study_' . $study_id . '_' . $label . '_' . uniqid('', true) . '.' . $ext;
$dest_path = UPLOAD_DIR . $safe_name;
$image_path = 'uploads/ads/' . $safe_name;

// ── Delete existing ad for this label if any ──────────────
$old_fetch = $db->prepare("SELECT id, image_path FROM advertisements WHERE study_id = ? AND design_label = ?");
if ($old_fetch) {
    $old_fetch->bind_param('is', $study_id, $label);
    $old_fetch->execute();
    $old = $old_fetch->get_result()->fetch_assoc();
    $old_fetch->close();

    if ($old) {
        $old_disk = UPLOAD_DIR . basename($old['image_path']);
        if (file_exists($old_disk)) @unlink($old_disk);

        $del = $db->prepare("DELETE FROM advertisements WHERE id = ?");
        $del->bind_param('i', $old['id']);
        $del->execute();
        $del->close();
    }
}

// ── Move uploaded file ─────────────────────────────────────
if (!move_uploaded_file($tmp_path, $dest_path)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file to: ' . $dest_path]);
    exit;
}

// ── Insert DB row ──────────────────────────────────────────
$stmt = $db->prepare("
    INSERT INTO advertisements (study_id, design_label, image_path, created_at)
    VALUES (?, ?, ?, NOW())
");
if (!$stmt) {
    @unlink($dest_path);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $db->error]);
    exit;
}

$stmt->bind_param('iss', $study_id, $label, $image_path);
if (!$stmt->execute()) {
    $err = $db->error;
    $stmt->close();
    @unlink($dest_path);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB execute error: ' . $err]);
    exit;
}

$ad_id = (int) $stmt->insert_id;
$stmt->close();

echo json_encode([
    'success'    => true,
    'ad_id'      => $ad_id,
    'image_path' => $image_path,
    'image_url'  => BASE_URL . '/' . $image_path,
    'message'    => 'Image uploaded successfully.'
]);
exit;