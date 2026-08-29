<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    die('<p style="color:red;font-family:monospace;">No token provided. Use ?token=YOUR_PUBLIC_TOKEN</p>');
}

$db   = get_db();

// ── 1. Fetch study raw values ────────────────────────────
$stmt = $db->prepare("SELECT id, title, status, randomize_ad_order, randomize_options FROM studies WHERE public_token = ? LIMIT 1");
$stmt->bind_param('s', $token);
$stmt->execute();
$study = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ── 2. Fetch ads ─────────────────────────────────────────
$ads = [];
if ($study) {
    $stmt = $db->prepare("SELECT design_label, image_path FROM advertisements WHERE study_id = ? ORDER BY design_label");
    $stmt->bind_param('i', $study['id']);
    $stmt->execute();
    $ads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// ── 3. Simulate fetch-study shuffle ──────────────────────
$shuffled_ads = $ads;
if ($study && $study['randomize_ad_order']) {
    $count = count($shuffled_ads);
    for ($i = $count - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$shuffled_ads[$i], $shuffled_ads[$j]] = [$shuffled_ads[$j], $shuffled_ads[$i]];
    }
}
$shuffled_order = implode(', ', array_column($shuffled_ads, 'design_label'));
$fixed_order    = implode(', ', array_column($ads, 'design_label'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VisualLab Debug</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { background: #000; color: #fff; font-family: monospace; padding: 24px; }
h1 { font-size: 16px; color: #69B900; margin-bottom: 20px; }
h2 { font-size: 13px; color: #888; margin: 20px 0 10px; text-transform: uppercase; letter-spacing: .05em; }
.card { background: #0e0e0e; border: 1px solid #1a1a1a; border-radius: 8px; padding: 16px; margin-bottom: 12px; }
.row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #111; }
.row:last-child { border-bottom: none; }
.key { font-size: 12px; color: #555; }
.val { font-size: 13px; font-weight: bold; }
.val.green  { color: #69B900; }
.val.red    { color: #E8220A; }
.val.yellow { color: #F59E0B; }
.val.white  { color: #fff; }
.badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
.badge.on  { background: rgba(105,185,0,.2); border: 1px solid #69B900; color: #69B900; }
.badge.off { background: rgba(232,34,10,.15); border: 1px solid #E8220A; color: #E8220A; }
.order-box { background: #141414; border: 1px solid #252525; border-radius: 6px; padding: 10px 14px; font-size: 14px; letter-spacing: .1em; margin-top: 6px; }
.note { font-size: 11px; color: #444; margin-top: 6px; }
.error { color: #E8220A; font-size: 13px; padding: 16px; background: rgba(232,34,10,.1); border: 1px solid rgba(232,34,10,.3); border-radius: 8px; }
.section-title { font-size: 11px; color: #69B900; margin-bottom: 8px; text-transform: uppercase; letter-spacing: .06em; }
</style>
</head>
<body>

<h1>🔍 VisualLab Debug — Randomize Check</h1>

<?php if (!$study): ?>
<div class="error">❌ Study not found for token: <?= htmlspecialchars($token) ?></div>
<?php else: ?>

<h2>1. Study Info (from DB)</h2>
<div class="card">
    <div class="row">
        <span class="key">Study ID</span>
        <span class="val white"><?= $study['id'] ?></span>
    </div>
    <div class="row">
        <span class="key">Title</span>
        <span class="val white"><?= htmlspecialchars($study['title']) ?></span>
    </div>
    <div class="row">
        <span class="key">Status</span>
        <span class="val <?= $study['status'] === 'published' ? 'green' : 'yellow' ?>"><?= $study['status'] ?></span>
    </div>
    <div class="row">
        <span class="key">randomize_ad_order (DB value)</span>
        <span class="val">
            <span class="badge <?= $study['randomize_ad_order'] ? 'on' : 'off' ?>">
                <?= $study['randomize_ad_order'] ? 'ON (1)' : 'OFF (0)' ?>
            </span>
        </span>
    </div>
    <div class="row">
        <span class="key">randomize_options (DB value)</span>
        <span class="val">
            <span class="badge <?= $study['randomize_options'] ? 'on' : 'off' ?>">
                <?= $study['randomize_options'] ? 'ON (1)' : 'OFF (0)' ?>
            </span>
        </span>
    </div>
</div>

<h2>2. Ads in DB</h2>
<div class="card">
    <div class="section-title">Fixed order (A→B→C→D)</div>
    <div class="order-box"><?= $fixed_order ?: '(no ads found)' ?></div>
    <p class="note">This is what respondents see when randomize_ad_order = OFF</p>
</div>

<h2>3. Simulated Shuffle (randomize_ad_order)</h2>
<div class="card">
    <?php if ($study['randomize_ad_order']): ?>
        <div class="section-title" style="color:#69B900;">randomize_ad_order is ON — shuffle active</div>
        <div class="order-box" style="color:#69B900;"><?= $shuffled_order ?></div>
        <p class="note">This is the order stored in respondents.randomized_order for new respondents</p>
        <p class="note" style="color:#F59E0B;margin-top:8px;">⚠ Refresh the page — order should change each time if shuffle is working</p>
    <?php else: ?>
        <div class="section-title" style="color:#E8220A;">randomize_ad_order is OFF — no shuffle</div>
        <div class="order-box" style="color:#E8220A;"><?= $fixed_order ?></div>
        <p class="note">Turn ON the toggle in researcher settings to enable shuffle</p>
    <?php endif; ?>
</div>

<h2>4. What respondents will see (randomize_options)</h2>
<div class="card">
    <?php if ($study['randomize_options']): ?>
        <div class="section-title" style="color:#69B900;">randomize_options is ON</div>
        <p class="note" style="color:#ccc;font-size:12px;">Variant grid in perception/cognitive/emotional/behavioral/custom pages will use state.ads order (same as randomized_order above)</p>
    <?php else: ?>
        <div class="section-title" style="color:#E8220A;">randomize_options is OFF</div>
        <p class="note" style="color:#ccc;font-size:12px;">Variant grid will always show A → B → C → D regardless of randomized_order</p>
    <?php endif; ?>
</div>

<h2>5. Diagnosis</h2>
<div class="card">
    <?php
    $issues = [];
    if (!$study['randomize_ad_order'] && !$study['randomize_options']) {
        $issues[] = '❌ Both toggles are OFF in the DB — toggle values are not being saved correctly. Check update-study.php or the toggle IDs in create-study.php.';
    } elseif (!$study['randomize_ad_order']) {
        $issues[] = '⚠ randomize_ad_order is OFF — ads will show in fixed order on exposure.php';
    } elseif (!$study['randomize_options']) {
        $issues[] = '⚠ randomize_options is OFF — variant grid will show A→B→C→D on all question pages';
    } else {
        $issues[] = '✅ Both toggles are ON in the DB — randomization should be working.';
        $issues[] = '   If still showing A→B→C→D, the issue is in survey.js sessionStorage (old session cached). Clear sessionStorage or use incognito.';
    }
    foreach ($issues as $issue): ?>
        <p style="font-size:12px;color:#ccc;padding:6px 0;border-bottom:1px solid #111;"><?= $issue ?></p>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<p style="margin-top:24px;font-size:10px;color:#333;">Delete this file after debugging. URL: <?= htmlspecialchars($_SERVER['REQUEST_URI']) ?></p>
</body>
</html>