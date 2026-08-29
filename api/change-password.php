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

/* Parse JSON body */
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid request body.']);
    exit;
}

/* CSRF */
$csrf = $data['csrf_token'] ?? '';
if (!verify_csrf($csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

$current_password = trim($data['current_password'] ?? '');
$new_password     = trim($data['new_password']     ?? '');
$confirm_password = trim($data['confirm_password'] ?? '');

/* Server-side validation */
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (strlen($new_password) < 8) {
    echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters.']);
    exit;
}

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
    exit;
}

if ($new_password === $current_password) {
    echo json_encode(['success' => false, 'message' => 'New password must differ from your current password.']);
    exit;
}

/*
 * update_password() in auth.php:
 *   - fetches current hash from DB
 *   - password_verify() against current_password
 *   - password_hash() the new one
 *   - runs UPDATE users SET password = ?
 *   Returns ['success' => bool, 'message' => string]
 */
$result = update_password(current_user_id(), $current_password, $new_password);

echo json_encode($result);