<?php
// ============================================================
// VISUALLAB — api/auto-close-studies.php
// Called internally by studies.php on page load.
// Closes any published study whose deadline has passed.
// Falls back to created_at if published_at is NULL.
// ============================================================
ob_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$db = get_db();

// Fetch all published studies
$stmt = $db->prepare("
    SELECT id, survey_duration, published_at, created_at
    FROM studies
    WHERE status = 'published'
");
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$closed = [];
$now    = time();

foreach ($rows as $row) {
    $duration = (int)$row['survey_duration'];
    if ($duration <= 0) continue;

    // Use published_at if set, otherwise fall back to created_at
    $base_date = !empty($row['published_at']) ? $row['published_at'] : $row['created_at'];
    $base_ts   = strtotime($base_date);
    if (!$base_ts) continue;

    $deadline_ts = $base_ts + ($duration * 86400);

    if ($now > $deadline_ts) {
        $upd = $db->prepare("UPDATE studies SET status = 'closed' WHERE id = ?");
        $upd->bind_param('i', $row['id']);
        $upd->execute();
        $upd->close();
        $closed[] = $row['id'];
    }
}

echo json_encode(['success' => true, 'closed' => $closed]);
exit;