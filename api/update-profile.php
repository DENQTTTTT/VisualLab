<?php
ob_start();
require_once __DIR__ . '/../includes/auth.php';
ob_clean();
header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

/* CSRF */
$csrf = $_POST['csrf_token'] ?? '';
if (!verify_csrf($csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

/* File check */
if (empty($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
    exit;
}

$file = $_FILES['profile_picture'];

/* Size */
if ($file['size'] > MAX_FILE_SIZE) {
    echo json_encode(['success' => false, 'message' => 'File exceeds the 5 MB limit.']);
    exit;
}

/* MIME via finfo */
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);
if (!in_array($mime, ALLOWED_TYPES, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Use JPG, PNG or WEBP.']);
    exit;
}

/* Extension */
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXT, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file extension.']);
    exit;
}

/*
 * UPLOAD_DIR = /path/to/visuallab/includes/../uploads/ads/
 * realpath()  resolves to /path/to/visuallab/uploads/ads
 * dirname()   gives      /path/to/visuallab/uploads
 * + /profile/            /path/to/visuallab/uploads/profile/
 */
$uploads_base = dirname(realpath(UPLOAD_DIR));
$profile_dir  = $uploads_base . DIRECTORY_SEPARATOR . 'profile' . DIRECTORY_SEPARATOR;

if (!is_dir($profile_dir)) {
    mkdir($profile_dir, 0755, true);
}

if (!is_dir($profile_dir)) {
    echo json_encode(['success' => false, 'message' => 'Could not create uploads/profile/ folder. Check XAMPP permissions.']);
    exit;
}

$user_id  = current_user_id();
$filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
$dest     = $profile_dir . $filename;
$rel_path = 'uploads/profile/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file. Check folder permissions.']);
    exit;
}

/* Delete old picture from disk */
$old_pic = current_user_picture(); // reads $_SESSION['picture']
if (!empty($old_pic)) {
    $old_abs = $uploads_base . DIRECTORY_SEPARATOR
             . str_replace('/', DIRECTORY_SEPARATOR, ltrim($old_pic, '/'));
    // $old_pic is like "uploads/profile/user_1_xxx.jpg"
    // so $old_abs = .../visuallab/uploads/profile/user_1_xxx.jpg
    if (file_exists($old_abs)) {
        @unlink($old_abs);
    }
}

/*
 * update_profile_picture() in auth.php:
 *   - runs UPDATE users SET profile_picture = ? WHERE id = ?
 *   - sets $_SESSION['picture'] = $path   ← the key current_user_picture() reads
 * So one call handles both DB + session correctly.
 */
$ok = update_profile_picture($user_id, $rel_path);

if (!$ok) {
    echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    exit;
}

echo json_encode([
    'success' => true,
    'path'    => $rel_path,
    'message' => 'Profile picture updated successfully.'
]);