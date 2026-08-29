<?php
ob_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$token         = trim($_GET['token']         ?? '');
$resume_token  = trim($_GET['session_token'] ?? '');

if (strlen($token) !== 32 || !ctype_xdigit($token)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid token.']);
    exit;
}

$db = get_db();

// ── 1. Fetch study ──────────────────────────────────────────
$stmt = $db->prepare("
    SELECT id, user_id, title, description, language,
           survey_duration, response_target, status, public_token,
           randomize_ad_order, randomize_options, published_at, created_at
    FROM studies
    WHERE public_token = ? AND status = 'published'
    LIMIT 1
");
$stmt->bind_param('s', $token);
$stmt->execute();
$study = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$study) {
    http_response_code(404);
    echo json_encode(['success' => false, 'reason' => 'not_found', 'message' => 'Study not found or not available.']);
    exit;
}

$study_id           = (int)$study['id'];
$randomize_ad_order = (int)$study['randomize_ad_order'];
$randomize_options  = (int)$study['randomize_options'];

// ── 2. Deadline check — auto-close if expired ───────────────
// Falls back to created_at when published_at is NULL (legacy rows).
$survey_duration = (int)$study['survey_duration'];
if ($survey_duration > 0) {
    $base_date   = !empty($study['published_at']) ? $study['published_at'] : $study['created_at'];
    $base_ts     = strtotime($base_date);
    $deadline_ts = $base_ts + ($survey_duration * 86400);

    if (time() > $deadline_ts) {
        $close = $db->prepare("UPDATE studies SET status = 'closed' WHERE id = ?");
        $close->bind_param('i', $study_id);
        $close->execute();
        $close->close();

        http_response_code(403);
        echo json_encode([
            'success' => false,
            'reason'  => 'expired',
            'message' => 'This survey has ended.',
        ]);
        exit;
    }
}

// ── 3. Check response target ────────────────────────────────
$stmt = $db->prepare("SELECT COUNT(*) AS c FROM respondents WHERE study_id = ? AND is_submitted = 1");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$resp_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

if ($resp_count >= (int)$study['response_target']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'reason' => 'full', 'message' => 'This study has reached its response limit.']);
    exit;
}

// ── 4. Resume existing session OR create new respondent ─────
$respondent_id    = null;
$session_token    = null;
$randomized_order = null;
$is_resume        = false;

if ($resume_token !== '' && ctype_xdigit($resume_token)) {
    $stmt = $db->prepare("
        SELECT id, session_token, randomized_order
        FROM respondents
        WHERE session_token = ? AND study_id = ? AND is_submitted = 0
        LIMIT 1
    ");
    $stmt->bind_param('si', $resume_token, $study_id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $respondent_id    = (int)$existing['id'];
        $session_token    = $existing['session_token'];
        $randomized_order = $existing['randomized_order'];
        $is_resume        = true;
    }
}

if (!$is_resume) {
    // ── 4a. Fetch ads ────────────────────────────────────────
    $stmt = $db->prepare("SELECT design_label, image_path FROM advertisements WHERE study_id = ? ORDER BY design_label");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $ads_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Only shuffle if randomize_ad_order = 1
    if ($randomize_ad_order) {
        $count = count($ads_raw);
        for ($i = $count - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$ads_raw[$i], $ads_raw[$j]] = [$ads_raw[$j], $ads_raw[$i]];
        }
    }

    $randomized_order = implode(',', array_column($ads_raw, 'design_label'));

    // ── 4b. Insert new respondent ────────────────────────────
    $session_token = bin2hex(random_bytes(16));

    $stmt = $db->prepare("
        INSERT INTO respondents (study_id, session_token, randomized_order, is_submitted, created_at)
        VALUES (?, ?, ?, 0, NOW())
    ");
    $stmt->bind_param('iss', $study_id, $session_token, $randomized_order);
    $stmt->execute();
    $respondent_id = (int)$stmt->insert_id;
    $stmt->close();

} else {
    // ── 4a (resume). Re-fetch ads in saved order ─────────────
    $stmt = $db->prepare("SELECT design_label, image_path FROM advertisements WHERE study_id = ? ORDER BY design_label");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $ads_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $ads_indexed = [];
    foreach ($ads_raw as $a) {
        $ads_indexed[$a['design_label']] = $a;
    }

    $order_labels = explode(',', $randomized_order);
    $ads_raw = [];
    foreach ($order_labels as $lbl) {
        if (isset($ads_indexed[$lbl])) {
            $ads_raw[] = $ads_indexed[$lbl];
        }
    }
}

// ── 5. Build ads array ──────────────────────────────────────
$ads = array_map(function($a) {
    return [
        'label'     => $a['design_label'],
        'image_url' => BASE_URL . '/' . ltrim($a['image_path'], '/'),
    ];
}, $ads_raw);

// ── 6. Fetch questions ──────────────────────────────────────
$stmt = $db->prepare("
    SELECT id, section, question_text, question_type, order_index
    FROM questions
    WHERE study_id = ? AND is_enabled = 1
    ORDER BY section, order_index
");
$stmt->bind_param('i', $study_id);
$stmt->execute();
$q_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($q_rows)) {
    $stmt = $db->prepare("
        SELECT id, section, question_text, question_type, order_index
        FROM questions
        WHERE study_id IS NULL AND is_enabled = 1
        ORDER BY section, order_index
    ");
    $stmt->execute();
    $q_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// ── 7. Group questions by section ───────────────────────────
$sections = [
    'perception' => [],
    'cognitive'  => [],
    'emotional'  => [],
    'behavioral' => [],
    'custom'     => [],
];

$all_questions = [];

foreach ($q_rows as $q) {
    $sec = $q['section'];
    if (!isset($sections[$sec])) continue;

    $entry = [
        'id'            => (int)$q['id'],
        'question_text' => $q['question_text'],
        'question_type' => $q['question_type'],
        'order_index'   => (int)$q['order_index'],
        'section'       => $sec,
    ];

    $sections[$sec][]  = $entry;
    $all_questions[]   = $entry;
}

$active_sections = array_values(array_filter(
    ['perception', 'cognitive', 'emotional', 'behavioral', 'custom'],
    function($s) use ($sections) { return count($sections[$s]) > 0; }
));

// ── 8. Respond ──────────────────────────────────────────────
echo json_encode([
    'success'            => true,
    'resumed'            => $is_resume,
    'study'              => [
        'id'                 => $study_id,
        'title'              => $study['title'],
        'description'        => $study['description'],
        'language'           => $study['language'],
        'survey_duration'    => (int)$study['survey_duration'],
    ],
    'ads'                => $ads,
    'questions'          => $all_questions,
    'sections'           => $active_sections,
    'respondent_id'      => $respondent_id,
    'session_token'      => $session_token,
    'randomized_order'   => $randomized_order,
    'randomize_ad_order' => $randomize_ad_order,
    'randomize_options'  => $randomize_options,
]);
exit;