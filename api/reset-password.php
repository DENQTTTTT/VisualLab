<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$token            = isset($data['token'])            ? trim($data['token'])            : '';
$password         = isset($data['password'])         ? $data['password']               : '';
$confirm_password = isset($data['confirm_password']) ? $data['confirm_password']       : '';

// Validate inputs
if (empty($token) || empty($password) || empty($confirm_password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
    exit;
}

if ($password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
    exit;
}

$db = get_db();

// Validate token
$stmt = $db->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();
$reset = $result->fetch_assoc();
$stmt->close();

if (!$reset) {
    echo json_encode(['success' => false, 'message' => 'This reset link is invalid or has expired.']);
    exit;
}

// Update password
$hashed = password_hash($password, PASSWORD_BCRYPT);
$stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed, $reset['email']);
$stmt->execute();
$stmt->close();

// Mark token as used
$stmt = $db->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'message' => 'Password reset successfully.']);
exit;