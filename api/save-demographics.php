<?php
ob_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Parse JSON body
$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request body.']);
    exit;
}

$respondent_id  = isset($body['respondent_id'])  ? (int)$body['respondent_id']        : 0;
$session_token  = isset($body['session_token'])  ? trim($body['session_token'])        : '';
$age            = isset($body['age'])            ? (int)$body['age']                   : 0;
$gender         = isset($body['gender'])         ? trim($body['gender'])               : '';
$monthly_income = isset($body['monthly_income']) ? trim($body['monthly_income'])       : '';

// ── Validate ────────────────────────────────────────────────
if (!$respondent_id || !$session_token) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing respondent ID or session token.']);
    exit;
}

if ($age < 1 || $age > 120) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid age (1–120).']);
    exit;
}

$allowed_genders = ['Male', 'Female', 'Non-binary', 'Prefer not to say'];
if (!in_array($gender, $allowed_genders, true)) {
    echo json_encode(['success' => false, 'message' => 'Please select a valid gender option.']);
    exit;
}

$allowed_incomes = [
    '₱5,000 and below',
    '₱5,001 – ₱10,000',
    '₱10,001 – ₱15,000',
    '₱15,001 – ₱20,000',
    '₱20,001 and above',
    'Prefer not to say',
];
if (!in_array($monthly_income, $allowed_incomes, true)) {
    echo json_encode(['success' => false, 'message' => 'Please select a valid income range.']);
    exit;
}

// ── Verify session ───────────────────────────────────────────
$db   = get_db();
$stmt = $db->prepare("
    SELECT id FROM respondents
    WHERE id = ? AND session_token = ?
    LIMIT 1
");
$stmt->bind_param('is', $respondent_id, $session_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please restart the survey.']);
    exit;
}

// ── Save demographics ────────────────────────────────────────
$stmt = $db->prepare("
    UPDATE respondents
    SET age = ?, gender = ?, monthly_income = ?
    WHERE id = ?
");
$stmt->bind_param('issi', $age, $gender, $monthly_income, $respondent_id);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'message' => 'Demographics saved.']);
exit;