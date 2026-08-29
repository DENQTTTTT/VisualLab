<?php
// ============================================================
// VISUALLAB — API: save-response.php
// POST JSON — saves respondent answers and/or marks submitted
// Two modes:
//   mode=answer   → saves one question answer
//   mode=submit   → marks respondent as submitted (is_submitted=1)
//
// NOTE: Demographics are saved separately via save-demographics.php
//       BEFORE the question sections. Do NOT send demographics here.
// No auth required — public endpoint for respondents
// ============================================================
ob_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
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

$mode          = trim($data['mode']          ?? 'answer');
$respondent_id = (int)($data['respondent_id'] ?? 0);
$session_token = trim($data['session_token']  ?? '');
$db            = get_db();

if ($respondent_id <= 0 || strlen($session_token) !== 32) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid respondent credentials.']);
    exit;
}

// Verify respondent exists and is not already submitted
$stmt = $db->prepare("
    SELECT id, study_id, is_submitted
    FROM respondents
    WHERE id = ? AND session_token = ?
    LIMIT 1
");
$stmt->bind_param('is', $respondent_id, $session_token);
$stmt->execute();
$respondent = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$respondent) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid session.']);
    exit;
}

if ($respondent['is_submitted']) {
    // Already submitted — treat as success so thank-you.php always shows correctly
    echo json_encode(['success' => true, 'message' => 'Already submitted.', 'duplicate' => true]);
    exit;
}

// ── MODE: answer — save one question response ────────────────
if ($mode === 'answer') {
    $question_id = (int)($data['question_id'] ?? 0);
    $answer      = trim($data['answer']       ?? '');

    if ($question_id <= 0 || $answer === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Missing question_id or answer.']);
        exit;
    }

    // Validate answer format against question type
    $stmt = $db->prepare("SELECT question_type FROM questions WHERE id = ?");
    $stmt->bind_param('i', $question_id);
    $stmt->execute();
    $q = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$q) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Question not found.']);
        exit;
    }

    if ($q['question_type'] === 'variant_selection') {
        if (!in_array(strtoupper($answer), ['A','B','C','D'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Answer must be A, B, C, or D.']);
            exit;
        }
        $answer = strtoupper($answer);
    } else {
        $answer = (string)(int)$answer;
        if (!in_array($answer, ['1','2','3','4','5'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Rating must be 1–5.']);
            exit;
        }
    }

    // Upsert — allow re-answer before final submit
    $stmt = $db->prepare("
        INSERT INTO responses (respondent_id, question_id, answer, created_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE answer = VALUES(answer), created_at = NOW()
    ");
    $stmt->bind_param('iis', $respondent_id, $question_id, $answer);

    if (!$stmt->execute()) {
        $err = $db->error;
        $stmt->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $err]);
        exit;
    }
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Answer saved.']);
    exit;
}

// ── MODE: submit — mark respondent as submitted ──────────────
// Demographics were already saved in save-demographics.php before
// the question sections began. This only sets the submitted flag.
if ($mode === 'submit') {
    $stmt = $db->prepare("
        UPDATE respondents
        SET is_submitted = 1,
            submitted_at = NOW()
        WHERE id = ? AND session_token = ? AND is_submitted = 0
    ");
    $stmt->bind_param('is', $respondent_id, $session_token);

    if (!$stmt->execute()) {
        $err = $db->error;
        $stmt->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $err]);
        exit;
    }

    // affected_rows = 0 means already submitted — still return success
    // so thank-you.php never shows an error state
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Survey submitted. Thank you!']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown mode.']);
exit;