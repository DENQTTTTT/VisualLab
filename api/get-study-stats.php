<?php
// ============================================================
// VISUALAB — API: get-study-stats.php
// GET (no params needed — returns stats for all studies of
//      the currently logged-in researcher)
// Returns: { success, studies: { [id]: { response_count,
//           completion_rate, delta_text, delta_up } } }
// Lightweight — used for 10s polling in studies.php
// ============================================================
ob_start();
require_once __DIR__ . '/../includes/auth.php';
require_login();
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$user_id = current_user_id();
$db      = get_db();

// Fetch all studies for this user with response counts
$stmt = $db->prepare("
    SELECT
        s.id,
        s.response_target,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1) AS response_count,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1
           AND r.submitted_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)) AS resp_yesterday,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1
           AND r.submitted_at >= DATE_SUB(NOW(), INTERVAL 2 DAY)
           AND r.submitted_at <  DATE_SUB(NOW(), INTERVAL 1 DAY)) AS resp_day_before
    FROM studies s
    WHERE s.user_id = ?
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$studies = [];
foreach ($rows as $s) {
    $response_count  = (int)$s['response_count'];
    $response_target = (int)$s['response_target'];

    // Completion rate
    $completion_rate = 0;
    if ($response_target > 0) {
        $completion_rate = min(100, (int)round($response_count / $response_target * 100));
    }

    // Delta vs yesterday
    $yesterday  = (int)$s['resp_yesterday'];
    $day_before = (int)$s['resp_day_before'];
    if ($day_before > 0) {
        $pct        = round(($yesterday - $day_before) / $day_before * 100);
        $delta_text = ($pct >= 0 ? '+' : '') . $pct . '% vs yesterday';
        $delta_up   = $pct >= 0;
    } elseif ($yesterday > 0) {
        $delta_text = '+100% vs yesterday';
        $delta_up   = true;
    } else {
        $delta_text = '0% vs yesterday';
        $delta_up   = true;
    }

    $studies[(string)$s['id']] = [
        'response_count'  => $response_count,
        'completion_rate' => $completion_rate,
        'delta_text'      => $delta_text,
        'delta_up'        => $delta_up,
    ];
}

echo json_encode(['success' => true, 'studies' => $studies]);
exit;