<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$db      = get_db();
$user_id = current_user_id();

$study_id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$study     = null;
$ads       = [];
$questions = [];

if ($study_id > 0) {
    $stmt = $db->prepare("SELECT * FROM studies WHERE id=? AND user_id=?");
    $stmt->bind_param('ii', $study_id, $user_id);
    $stmt->execute();
    $study = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$study) { header('Location: ' . BASE_URL . '/researcher/dashboard.php'); exit; }

    $stmt = $db->prepare("SELECT * FROM advertisements WHERE study_id=? ORDER BY design_label ASC");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $ads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $db->prepare("SELECT * FROM questions WHERE study_id=? ORDER BY section, order_index");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// ── Determine starting step ──────────────────────────────────
$start_step = 1;
if ($study) {
    if (!empty($ads))       $start_step = 3;
    if (!empty($questions)) $start_step = 4;
    if ($study['status'] === 'published') $start_step = 4;
    if (count($ads) < 2)    $start_step = 2;
    if (!$study['title'])   $start_step = 1;
}

// Ads map by label
$ads_map = [];
foreach ($ads as $ad) $ads_map[$ad['design_label']] = $ad;

// Questions for JS
$questions_for_js = [];
foreach ($questions as $q) {
    $questions_for_js[] = [
        'id'            => $q['id'],
        'section'       => $q['section'],
        'question_text' => $q['question_text'],
        'question_type' => $q['question_type'],
        'is_enabled'    => (bool)$q['is_enabled'],
        'order_index'   => $q['order_index'],
    ];
}

// Target audience tags
$target_audience_tags = [];
if ($study && !empty($study['target_audience'])) {
    $target_audience_tags = json_decode($study['target_audience'], true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($target_audience_tags)) {
        $target_audience_tags = array_map('trim', explode(',', $study['target_audience']));
    }
}

// Randomize defaults (1 = ON)
$randomize_ad_order = (int)($study['randomize_ad_order'] ?? 1);
$randomize_options  = (int)($study['randomize_options']  ?? 1);

$csrf        = csrf_token();
$active_page = 'surveys';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<script>
(function(){
    var t = localStorage.getItem('vl_theme');
    if (t === 'light') document.documentElement.classList.add('vl-light');
})();
</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Experiment — VisualAB</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after { margin: 0; padding: 0; box-sizing: border-box; }
:root {
    --green: #69B900; --red: #E8220A; --bg: #000000; --card: #0e0e0e;
    --border: #1a1a1a; --muted: #444; --text: #fff; --vl-sidebar-w: 260px;
}
html, body { height: 100%; font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); overflow: hidden; }
a { color: inherit; text-decoration: none; }
button { font-family: inherit; cursor: pointer; border: none; background: none; }
input, textarea, select { font-family: 'Inter', sans-serif; }

.vl-page  { display: flex; height: 100vh; overflow: hidden; }
.vl-main  { margin-left: var(--vl-sidebar-w); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; min-width: 0; }

/* ── TOPBAR ── */
.cs-topbar {
    display: flex; align-items: center; gap: 12px;
    padding: 0 28px; height: 54px;
    background: var(--bg); border-bottom: 1px solid #141414; flex-shrink: 0;
}
.cs-back { display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 50%; border: 1px solid #222; color: #555; flex-shrink: 0; transition: border-color .2s, color .2s; }
.cs-back:hover { border-color: #444; color: #fff; }
.cs-back svg { display: block; width: 15px; height: 15px; }
.cs-title { font-size: 15px; font-weight: 700; color: #fff; letter-spacing: -0.02em; }
.topbar-spacer { flex: 1; }
.btn-save-draft { height: 32px; padding: 0 14px; background: transparent; border: 1px solid #2a2a2a; color: #666; font-size: 12px; font-weight: 600; border-radius: 6px; transition: border-color .2s, color .2s; cursor: pointer; }
.btn-save-draft:hover { border-color: #444; color: #bbb; }
.btn-save-draft:disabled { opacity: .3; cursor: not-allowed; }
.btn-continue { height: 32px; padding: 0 18px; background: var(--green); color: #fff; font-size: 12px; font-weight: 700; border-radius: 6px; transition: opacity .2s, transform .15s; cursor: pointer; }
.btn-continue:hover { opacity: .88; transform: translateY(-1px); }
.btn-continue:disabled { opacity: .4; cursor: not-allowed; transform: none; }

/* ── STEP BAR ── */
.step-bar { display: flex; align-items: center; padding: 14px 28px; flex-shrink: 0; border-bottom: 1px solid #141414; }
.step-item { display: flex; align-items: center; gap: 10px; padding: 8px 14px 8px 0; cursor: pointer; }
.step-item:last-child { padding-right: 0; }
.step-num { width: 30px; height: 30px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; flex-shrink: 0; border: 1.5px solid #222; color: #333; transition: all .2s; }
.step-info { min-width: 0; }
.step-label { font-size: 12px; font-weight: 600; color: #333; line-height: 1.2; transition: color .2s; }
.step-sub { font-size: 10px; color: #2a2a2a; margin-top: 2px; transition: color .2s; }
.step-item.active .step-num { background: var(--green); border-color: var(--green); color: #fff; }
.step-item.active .step-label { color: var(--green); }
.step-item.active .step-sub { color: #558a00; }
.step-item.done .step-num { border-color: #333; color: #555; }
.step-item.done .step-label { color: #555; }
.step-item.done .step-sub { color: #333; }
.step-divider { flex: 1; height: 1px; background: #1a1a1a; margin: 0 8px; max-width: 60px; }

/* ── BODY SCROLL ── */
.cs-body { flex: 1; overflow-y: auto; }
.cs-body::-webkit-scrollbar { width: 4px; }
.cs-body::-webkit-scrollbar-track { background: transparent; }
.cs-body::-webkit-scrollbar-thumb { background: #1a1a1a; border-radius: 2px; }

/* ── STEP PANELS ── */
.step-panel { display: none; padding: 24px 28px 60px; animation: fadeUp .3s ease both; }
.step-panel.active { display: block; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
.step-panel-label { font-size: 11px; font-weight: 600; color: var(--muted); text-align: right; margin-bottom: 16px; letter-spacing: .04em; text-transform: uppercase; }

/* ── FIX: Step 2 no-scroll layout ── */
#step2.active {
    display: flex; flex-direction: column;
    padding-bottom: 24px; overflow: hidden;
    height: 100%;
}
#step2.active .step-panel-label { flex-shrink: 0; }
#step2.active .upload-layout {
    display: flex; gap: 20px; flex: 1; min-height: 0; overflow: hidden;
}
.upload-left {
    flex: 1; display: flex; flex-direction: column; min-height: 0; overflow: hidden;
}
.upload-left .form-card {
    flex: 1; display: flex; flex-direction: column; min-height: 0; margin-bottom: 0;
}
.upload-left .form-card .upload-grid {
    flex: 1; min-height: 0;
    display: grid; grid-template-columns: repeat(2,1fr); grid-template-rows: repeat(2,1fr); gap: 12px;
}
/* Remove fixed aspect-ratio on slots when inside the no-scroll layout */
#step2.active .upload-slot { aspect-ratio: unset; min-height: 0; }

/* ── FORM CARD ── */
.form-card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 22px 24px; margin-bottom: 16px; }
.form-card-title { font-size: 14px; font-weight: 700; color: #fff; margin-bottom: 4px; }
.form-card-sub { font-size: 11.5px; color: var(--muted); margin-bottom: 20px; line-height: 1.5; }

/* ── FORM ELEMENTS ── */
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.form-row.single { grid-template-columns: 1fr; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { font-size: 11.5px; font-weight: 600; color: #888; display: flex; align-items: center; gap: 5px; }
.form-group label .lbl-note { font-weight: 400; color: #333; font-size: 10.5px; }
.form-input, .form-textarea, .form-select { background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 7px; padding: 10px 13px; font-size: 13px; color: #fff; outline: none; width: 100%; transition: border-color .2s; appearance: none; -webkit-appearance: none; }
.form-input::placeholder, .form-textarea::placeholder { color: #2a2a2a; }
.form-input:focus, .form-textarea:focus, .form-select:focus { border-color: #2e2e2e; }
.form-textarea { resize: vertical; min-height: 90px; line-height: 1.55; }
.char-wrap { position: relative; }
.char-count { position: absolute; right: 10px; bottom: 8px; font-size: 10px; color: #2a2a2a; pointer-events: none; transition: color .2s; }
.char-count.warn { color: #F59E0B; }
.select-wrap { position: relative; }
.select-wrap::after { content: ''; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); width: 0; height: 0; border-left: 4px solid transparent; border-right: 4px solid transparent; border-top: 5px solid #444; pointer-events: none; }
.select-wrap .form-select { padding-right: 32px; }

/* Tag input */
.tag-input-wrap { background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 7px; padding: 7px 10px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; min-height: 42px; cursor: text; transition: border-color .2s; }
.tag-input-wrap:focus-within { border-color: #2e2e2e; }
.tag { display: inline-flex; align-items: center; gap: 5px; background: #1a1a1a; border: 1px solid #252525; border-radius: 5px; padding: 3px 8px; font-size: 11.5px; font-weight: 500; color: #bbb; }
.tag-remove { display: flex; align-items: center; justify-content: center; width: 14px; height: 14px; border-radius: 50%; background: #252525; color: #666; cursor: pointer; flex-shrink: 0; transition: background .15s, color .15s; border: none; font-size: 10px; line-height: 1; }
.tag-remove:hover { background: #333; color: #fff; }
.tag-input-field { background: transparent; border: none; outline: none; font-size: 12.5px; color: #fff; flex: 1; min-width: 80px; font-family: 'Inter', sans-serif; padding: 2px; }
.tag-input-field::placeholder { color: #2a2a2a; }
.tag-suggestions { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; }
.tag-sug { background: #111; border: 1px solid #1e1e1e; border-radius: 4px; padding: 3px 9px; font-size: 11px; color: #444; cursor: pointer; transition: border-color .15s, color .15s; }
.tag-sug:hover { border-color: #333; color: #aaa; }
.tag-sug.used { opacity: .3; pointer-events: none; }

/* Number spinner */
.num-input-wrap { display: flex; align-items: center; background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 7px; overflow: hidden; transition: border-color .2s; }
.num-input-wrap:focus-within { border-color: #2e2e2e; }
.num-btn { width: 36px; height: 40px; display: flex; align-items: center; justify-content: center; background: transparent; border: none; color: #444; cursor: pointer; font-size: 16px; transition: background .15s, color .15s; flex-shrink: 0; }
.num-btn:hover { background: #141414; color: #aaa; }
.num-input-field { flex: 1; background: transparent; border: none; outline: none; font-size: 13px; color: #fff; text-align: center; font-family: 'Inter', sans-serif; padding: 0; }
.num-input-field::-webkit-outer-spin-button, .num-input-field::-webkit-inner-spin-button { -webkit-appearance: none; }
.num-input-field[type=number] { -moz-appearance: textfield; }

/* Input with icon */
.input-icon-wrap { position: relative; }
.input-icon-wrap .form-input { padding-left: 36px; }
.input-icon { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #333; pointer-events: none; display: flex; align-items: center; }
.input-icon svg { display: block; width: 14px; height: 14px; }

/* ── STEP 2: UPLOAD ── */
.upload-layout { display: grid; grid-template-columns: 1fr 260px; gap: 20px; }
.upload-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: 12px; }
.upload-slot {
    background: #0a0a0a; border: 1px dashed #1e1e1e; border-radius: 10px;
    aspect-ratio: 3/4; display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    cursor: pointer; transition: border-color .2s, background .2s;
    position: relative; overflow: hidden; min-height: 160px;
}
.upload-slot:hover { border-color: #333; background: #0d0d0d; }
.upload-slot.has-file { border-style: solid; border-color: #1e1e1e; cursor: default; }
.upload-slot.drag-over { border-color: var(--green); background: rgba(105,185,0,.05); }
.upload-slot-label { position: absolute; top: 8px; left: 8px; width: 22px; height: 22px; border-radius: 4px; background: var(--red); color: #fff; font-size: 10px; font-weight: 700; display: flex; align-items: center; justify-content: center; z-index: 2; }
.upload-slot.has-file .upload-slot-label { background: var(--green); }
.upload-placeholder { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 16px; }
.upload-placeholder svg { display: block; color: #222; width: 28px; height: 28px; }
.upload-placeholder p { font-size: 11px; color: #333; text-align: center; line-height: 1.4; }
.upload-placeholder span { font-size: 10px; color: #222; }
.upload-preview-img { width: 100%; height: 100%; object-fit: cover; display: block; position: absolute; inset: 0; }
.upload-file-info { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,.85); padding: 8px 10px; }
.upload-file-name { font-size: 10.5px; font-weight: 600; color: #ccc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.upload-file-size { font-size: 9.5px; color: #444; margin-top: 1px; }
.upload-actions { position: absolute; bottom: 48px; left: 0; right: 0; display: flex; gap: 4px; padding: 0 8px; opacity: 0; transition: opacity .2s; }
.upload-slot.has-file:hover .upload-actions { opacity: 1; }
.upload-action-btn { flex: 1; padding: 5px 6px; border-radius: 5px; font-size: 10px; font-weight: 600; text-align: center; cursor: pointer; border: none; font-family: 'Inter', sans-serif; transition: opacity .15px; }
.upload-action-btn.preview { background: #1a1a1a; color: #888; }
.upload-action-btn.replace { background: #1a1a1a; color: #888; }
.upload-action-btn.delete  { background: rgba(232,34,10,.15); color: var(--red); }
.upload-action-btn:hover { opacity: .8; }

/* What happens next sidebar */
.whats-next { background: #0a0a0a; border: 1px solid var(--border); border-radius: 10px; padding: 20px; width: 240px; flex-shrink: 0; align-self: flex-start; max-height: 100%; overflow-y: auto; }
.whats-next h4 { font-size: 12.5px; font-weight: 700; color: #fff; margin-bottom: 16px; }
.wn-item { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
.wn-dot { width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px; font-size: 9px; font-weight: 700; }
.wn-dot.done   { background: var(--green); color: #fff; }
.wn-dot.todo   { background: #1a1a1a; border: 1px solid #252525; color: #333; }
.wn-dot.active { background: #1a1a1a; border: 1.5px solid var(--green); color: var(--green); }
.wn-text p    { font-size: 11.5px; font-weight: 600; color: #888; line-height: 1.3; }
.wn-text span { font-size: 10px; color: #333; line-height: 1.4; }
.wn-item.current .wn-text p    { color: #fff; }
.wn-item.current .wn-text span { color: var(--muted); }

/* ── STEP 3: QUESTIONS ── */
.questions-layout { display: grid; grid-template-columns: 240px 1fr; gap: 16px; }
.cat-list { display: flex; flex-direction: column; gap: 8px; }
.cat-card { background: #0a0a0a; border: 1px solid #1a1a1a; border-radius: 8px; padding: 14px; cursor: pointer; transition: border-color .2s, background .2s; }
.cat-card:hover { border-color: #282828; background: #0d0d0d; }
.cat-card.active { border-color: var(--green); background: rgba(105,185,0,.04); }
.cat-card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
.cat-card-name { font-size: 12.5px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 7px; }
.cat-card-name svg { display: block; color: #444; width: 14px; height: 14px; flex-shrink: 0; }
.cat-card.active .cat-card-name svg { color: var(--green); }
.cat-count { font-size: 10px; font-weight: 700; background: #141414; border: 1px solid #1e1e1e; border-radius: 4px; padding: 1px 6px; color: #555; min-width: 20px; text-align: center; }
.cat-card.active .cat-count { background: rgba(105,185,0,.12); border-color: rgba(105,185,0,.2); color: var(--green); }
.cat-card-sub { font-size: 10px; color: #333; line-height: 1.45; }
.q-list { display: flex; flex-direction: column; gap: 10px; }
.q-item { background: #0a0a0a; border: 1px solid #1a1a1a; border-radius: 8px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px; transition: border-color .2s; }
.q-item.disabled { opacity: .45; }
.q-num { width: 22px; height: 22px; border-radius: 5px; background: #141414; border: 1px solid #1e1e1e; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; color: #444; flex-shrink: 0; margin-top: 1px; }
.q-body { flex: 1; min-width: 0; }
.q-text { font-size: 12.5px; color: #ccc; line-height: 1.45; margin-bottom: 8px; }
.q-type-chips { display: flex; gap: 5px; flex-wrap: wrap; }
.q-chip { padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; border: 1px solid transparent; }
.q-chip.variant { background: rgba(105,185,0,.1); border-color: rgba(105,185,0,.2); color: var(--green); }
.q-chip.rating  { background: #141414; border-color: #1e1e1e; color: #555; }
.q-toggle { flex-shrink: 0; margin-top: 3px; }
.toggle-switch { position: relative; display: inline-block; width: 34px; height: 19px; }
.toggle-switch input { opacity: 0; width: 0; height: 0; }
.toggle-slider { position: absolute; inset: 0; background: #1e1e1e; border-radius: 19px; cursor: pointer; transition: background .2s; border: 1px solid #2a2a2a; }
.toggle-slider::before { content: ''; position: absolute; height: 13px; width: 13px; left: 2px; bottom: 2px; background: #444; border-radius: 50%; transition: transform .2s, background .2s; }
.toggle-switch input:checked + .toggle-slider { background: rgba(105,185,0,.2); border-color: rgba(105,185,0,.3); }
.toggle-switch input:checked + .toggle-slider::before { transform: translateX(15px); background: var(--green); }
.btn-add-q { display: flex; align-items: center; gap: 7px; padding: 10px 14px; background: #0a0a0a; border: 1px dashed #1e1e1e; border-radius: 8px; font-size: 12px; font-weight: 600; color: #333; cursor: pointer; width: 100%; transition: border-color .2s, color .2s; }
.btn-add-q:hover { border-color: #2c2c2c; color: #888; }
.btn-add-q svg { display: block; width: 14px; height: 14px; }

/* ── STEP 4: PUBLISH ── */
.publish-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.share-card { background: #0a0a0a; border: 1px solid var(--border); border-radius: 10px; padding: 22px 24px; }
.share-card h4 { font-size: 13px; font-weight: 700; color: #fff; margin-bottom: 4px; }
.share-card p { font-size: 11.5px; color: var(--muted); margin-bottom: 20px; line-height: 1.5; }
.qr-wrap { background: #141414; border: 1px solid #1e1e1e; border-radius: 8px; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 12px; margin-bottom: 16px; }
#qrcode { min-width: 120px; min-height: 120px; display: flex; align-items: center; justify-content: center; }
#qrcode canvas, #qrcode img { display: block; max-width: 100%; height: auto; }
.qr-label { font-size: 10px; color: var(--muted); text-align: center; }
.qr-btns { display: flex; gap: 8px; width: 100%; }
.btn-qr { flex: 1; height: 32px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: opacity .15s; }
.btn-qr.download, .btn-qr.share { background: #1a1a1a; border: 1px solid #252525; color: #888; }
.btn-qr svg { display: block; width: 13px; height: 13px; }
.btn-qr:hover { opacity: .8; }
.pub-link-wrap { display: flex; gap: 8px; align-items: center; margin-bottom: 16px; }
.pub-link-input { flex: 1; background: #0a0a0a; border: 1px solid #1a1a1a; border-radius: 6px; padding: 9px 12px; font-size: 11.5px; color: #666; outline: none; font-family: 'Inter', sans-serif; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.btn-copy { height: 36px; padding: 0 14px; background: var(--green); color: #fff; font-size: 11.5px; font-weight: 700; border-radius: 6px; cursor: pointer; border: none; flex-shrink: 0; transition: opacity .15s; font-family: 'Inter', sans-serif; }
.btn-copy:hover { opacity: .88; }
.reach-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.reach-item { background: #141414; border: 1px solid #1e1e1e; border-radius: 8px; padding: 12px 14px; }
.reach-label { font-size: 10px; color: var(--muted); margin-bottom: 4px; display: flex; align-items: center; gap: 5px; }
.reach-label svg { display: block; width: 11px; height: 11px; color: #333; }
.reach-val { font-size: 18px; font-weight: 700; color: #fff; }
.reach-sub { font-size: 10px; color: #2a2a2a; margin-top: 3px; }
.summary-card { background: #0a0a0a; border: 1px solid var(--border); border-radius: 10px; padding: 22px 24px; display: flex; flex-direction: column; gap: 16px; }
.summary-card h4 { font-size: 13px; font-weight: 700; color: #fff; margin-bottom: 4px; }
.ad-thumbs-row { display: flex; gap: 6px; margin-bottom: 4px; flex-wrap: wrap; }
.ad-thumb-mini { width: 44px; height: 60px; border-radius: 5px; background: #141414; border: 1px solid #1e1e1e; overflow: hidden; position: relative; flex-shrink: 0; }
.ad-thumb-mini img { width: 100%; height: 100%; object-fit: cover; display: block; }
.ad-thumb-mini .ad-lbl { position: absolute; top: 3px; left: 3px; width: 14px; height: 14px; border-radius: 3px; background: var(--green); color: #fff; font-size: 8px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
.summary-rows { display: flex; flex-direction: column; gap: 8px; }
.summary-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.summary-key { font-size: 11px; color: var(--muted); }
.summary-val { font-size: 11.5px; font-weight: 600; color: #ccc; text-align: right; max-width: 60%; }
.settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.setting-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; background: #141414; border: 1px solid #1e1e1e; border-radius: 7px; padding: 10px 12px; }
.setting-label { font-size: 11px; font-weight: 500; color: #777; line-height: 1.3; }
.btn-publish { width: 100%; height: 44px; background: var(--green); color: #fff; font-size: 13px; font-weight: 700; border-radius: 8px; cursor: pointer; border: none; font-family: 'Inter', sans-serif; transition: opacity .2s, transform .15s; display: flex; align-items: center; justify-content: center; gap: 8px; }
.btn-publish:hover { opacity: .88; transform: translateY(-1px); }
.btn-publish:disabled { opacity: .4; cursor: not-allowed; transform: none; }
.publish-note { font-size: 10.5px; color: #2a2a2a; text-align: center; margin-top: 8px; display: flex; align-items: center; justify-content: center; gap: 5px; }
.publish-note svg { display: block; width: 12px; height: 12px; color: #222; }

/* ── RANDOMIZE TOGGLES (Step 1) ── */
.randomize-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 16px; }
.randomize-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 7px; padding: 12px 14px; }
.randomize-info { display: flex; flex-direction: column; gap: 3px; }
.randomize-info strong { font-size: 11.5px; font-weight: 600; color: #ccc; }
.randomize-info span { font-size: 10px; color: #333; line-height: 1.4; }

/* ── MODAL ── */
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.85); z-index: 500; display: flex; align-items: center; justify-content: center; padding: 20px; opacity: 0; pointer-events: none; transition: opacity .2s; }
.modal-overlay.open { opacity: 1; pointer-events: all; }
.modal { background: #0e0e0e; border: 1px solid #1e1e1e; border-radius: 12px; padding: 24px; width: 100%; max-width: 440px; transform: translateY(12px) scale(.98); transition: transform .2s; }
.modal-overlay.open .modal { transform: translateY(0) scale(1); }
.modal-title { font-size: 14px; font-weight: 700; color: #fff; margin-bottom: 4px; }
.modal-sub { font-size: 12px; color: var(--muted); margin-bottom: 20px; line-height: 1.5; }
.modal-footer { display: flex; gap: 8px; margin-top: 20px; }
.btn-modal-cancel { flex: 1; height: 38px; background: transparent; border: 1px solid #222; color: #555; font-size: 12px; font-weight: 600; border-radius: 7px; cursor: pointer; transition: border-color .2s, color .2s; font-family: 'Inter', sans-serif; }
.btn-modal-cancel:hover { border-color: #333; color: #aaa; }
.btn-modal-add { flex: 1; height: 38px; background: var(--green); color: #fff; font-size: 12px; font-weight: 700; border-radius: 7px; cursor: pointer; border: none; transition: opacity .15s; font-family: 'Inter', sans-serif; }
.btn-modal-add:hover { opacity: .88; }
.form-input.error, .form-textarea.error, .form-select.error { border-color: var(--red) !important; }
.field-err { font-size: 10.5px; color: var(--red); margin-top: 4px; }

/* Responsive */
@media(max-width:1280px) { .vl-main { margin-left: 72px; } }
@media(max-width:900px) {
    #step2.active .upload-layout { flex-direction: column; overflow-y: auto; }
    #step2.active { overflow-y: auto; }
    .whats-next { width: 100%; }
    .questions-layout { grid-template-columns: 1fr; }
    .publish-layout { grid-template-columns: 1fr; }
    .settings-grid { grid-template-columns: 1fr; }
    .randomize-row { grid-template-columns: 1fr; }
}
@media(max-width:640px) {
    .vl-main { margin-left: 0; }
    .step-panel { padding: 16px 16px 48px; }
    .cs-topbar { padding: 0 16px 0 50px; }
    .step-bar { padding: 12px 16px; }
    .step-label, .step-sub { display: none; }
    .upload-grid { grid-template-columns: repeat(2,1fr); }
    .form-row { grid-template-columns: 1fr; }
    .reach-row { grid-template-columns: 1fr; }
    .randomize-row { grid-template-columns: 1fr; }
}

/* ══════════════════════════════════════════
   LIGHT MODE OVERRIDES
   ══════════════════════════════════════════ */
html.vl-light {
    --bg: #f5f5f5; --card: #ffffff; --border: #e0e0e0;
    --muted: #888; --text: #111;
}
html.vl-light body                  { background: #f5f5f5; color: #111; }
html.vl-light .vl-main              { background: #f5f5f5; }

/* Topbars */
html.vl-light .cs-topbar,
html.vl-light .page-hd,
html.vl-light .page-hd-bar,
html.vl-light .topbar,
html.vl-light .step-bar,
html.vl-light .filter-bar           { background: #f5f5f5; border-color: #e0e0e0; }

/* Cards */
html.vl-light .form-card,
html.vl-light .chart-section,
html.vl-light .questions-section,
html.vl-light .demo-card,
html.vl-light .share-card,
html.vl-light .summary-card,
html.vl-light .settings-card,
html.vl-light .stat-card,
html.vl-light .strip-card,
html.vl-light .study-row,
html.vl-light .exp-card,
html.vl-light .study-item,
html.vl-light .cat-card,
html.vl-light .q-item,
html.vl-light .reach-item,
html.vl-light .randomize-item,
html.vl-light .setting-row,
html.vl-light .whats-next           { background: #ffffff; border-color: #e0e0e0; }

/* Panels */
html.vl-light .studies-panel        { background: #f8f8f8; border-color: #e0e0e0; }
html.vl-light .results-panel,
html.vl-light .cs-body,
html.vl-light .analytics-body,
html.vl-light .content-scroll       { background: #f5f5f5; }

/* Study list hover/active */
html.vl-light .study-item:hover,
html.vl-light .study-item.active    { background: #f0f0f0; border-color: #d0d0d0; }
html.vl-light .study-item.active .study-item-title { color: #111; }

/* Headings */
html.vl-light h1, html.vl-light h2,
html.vl-light h3, html.vl-light h4  { color: #111; }
html.vl-light .page-hd h1,
html.vl-light .page-hd-left h1,
html.vl-light .results-title,
html.vl-light .form-card-title,
html.vl-light .settings-card-title,
html.vl-light .section-title,
html.vl-light .cs-title,
html.vl-light .stat-value,
html.vl-light .strip-val,
html.vl-light .study-title,
html.vl-light .exp-title,
html.vl-light .chart-q-text,
html.vl-light .demo-card-title      { color: #111; }

/* Muted text */
html.vl-light .page-hd p,
html.vl-light .page-hd-left p,
html.vl-light .form-card-sub,
html.vl-light .settings-card-sub,
html.vl-light .stat-label,
html.vl-light .strip-label,
html.vl-light .strip-sub,
html.vl-light .chart-q-label,
html.vl-light .meta-chip-key,
html.vl-light .meta-key,
html.vl-light .study-pub-date,
html.vl-light .study-end-row,
html.vl-light .demo-row-label,
html.vl-light .q-row-text,
html.vl-light .q-row-count,
html.vl-light .q-text,
html.vl-light .summary-key,
html.vl-light .summary-val,
html.vl-light .setting-label,
html.vl-light .page-info,
html.vl-light .per-label,
html.vl-light .cat-card-sub,
html.vl-light .wn-text span         { color: #666; }

html.vl-light .meta-chip-val,
html.vl-light .study-stat-val,
html.vl-light .study-completion-val,
html.vl-light .reach-val            { color: #111; }

/* Inputs */
html.vl-light .form-input,
html.vl-light .form-textarea,
html.vl-light .form-select,
html.vl-light .sort-select,
html.vl-light .per-select,
html.vl-light .pub-link-input,
html.vl-light .search-wrap input,
html.vl-light .study-search-wrap input,
html.vl-light .num-input-wrap       { background: #f0f0f0; border-color: #d8d8d8; color: #111; }
html.vl-light .form-input::placeholder,
html.vl-light .form-textarea::placeholder,
html.vl-light .search-wrap input::placeholder,
html.vl-light .study-search-wrap input::placeholder { color: #bbb; }
html.vl-light .num-btn              { color: #888; }
html.vl-light .num-btn:hover        { background: #e8e8e8; color: #333; }
html.vl-light .num-input-field      { color: #111; }
html.vl-light .char-count           { color: #bbb; }
html.vl-light .select-wrap::after   { border-top-color: #aaa; }

/* Step bar */
html.vl-light .step-num             { border-color: #d0d0d0; color: #aaa; }
html.vl-light .step-label           { color: #aaa; }
html.vl-light .step-sub             { color: #bbb; }
html.vl-light .step-item.active .step-label { color: var(--green); }
html.vl-light .step-item.done .step-num     { border-color: #ccc; color: #888; }
html.vl-light .step-item.done .step-label   { color: #888; }
html.vl-light .step-divider         { background: #e0e0e0; }

/* Buttons */
html.vl-light .btn-save-draft       { border-color: #d0d0d0; color: #888; }
html.vl-light .btn-save-draft:hover { border-color: #aaa; color: #333; }
html.vl-light .btn-export,
html.vl-light .btn-card.analytics,
html.vl-light .act-btn.copy,
html.vl-light .act-btn.dl,
html.vl-light .act-btn.icon-only,
html.vl-light .btn-qr.download,
html.vl-light .btn-qr.share,
html.vl-light .chart-type-btn       { background: #f0f0f0; border-color: #d8d8d8; color: #666; }
html.vl-light .btn-export:hover,
html.vl-light .act-btn.copy:hover,
html.vl-light .act-btn.dl:hover,
html.vl-light .act-btn.icon-only:hover,
html.vl-light .chart-type-btn:hover { background: #e8e8e8; color: #111; }
html.vl-light .chart-type-btn.active { background: rgba(105,185,0,0.12); border-color: rgba(105,185,0,0.3); color: var(--green); }
html.vl-light .filter-tabs          { background: #f0f0f0; border-color: #e0e0e0; }
html.vl-light .filter-tab           { color: #aaa; }
html.vl-light .filter-tab.active    { background: #e8e8e8; color: #111; }
html.vl-light .btn-card-icon        { background: #f0f0f0; border-color: #e0e0e0; color: #aaa; }
html.vl-light .btn-card-icon:hover  { background: #e8e8e8; color: #555; }
html.vl-light .page-btn             { background: #f0f0f0; border-color: #e0e0e0; color: #888; }
html.vl-light .page-btn:hover       { background: #e8e8e8; color: #333; }
html.vl-light .btn-add-q            { background: #f8f8f8; border-color: #e0e0e0; color: #aaa; }
html.vl-light .btn-add-q:hover      { border-color: #ccc; color: #555; }
html.vl-light .btn-modal-cancel     { border-color: #d0d0d0; color: #888; }
html.vl-light .btn-modal-cancel:hover { border-color: #aaa; color: #333; }

/* Questions list */
html.vl-light .q-row                { border-bottom-color: #f0f0f0; }
html.vl-light .q-row:hover          { background: #f8f8f8; }
html.vl-light .q-row.active         { background: #f8f8f8; border-left-color: var(--green); }
html.vl-light .q-row-num            { color: #ccc; }
html.vl-light .questions-section-hd { border-bottom-color: #e8e8e8; }
html.vl-light .btn-view-all         { background: #f8f8f8; border-top-color: #e8e8e8; }
html.vl-light .btn-view-all:hover   { background: #f0f0f0; }
html.vl-light .empty-questions      { color: #bbb; }

/* Upload */
html.vl-light .upload-slot          { background: #f8f8f8; border-color: #d8d8d8; }
html.vl-light .upload-slot:hover    { background: #f5f5f5; border-color: #bbb; }
html.vl-light .upload-placeholder svg { color: #ccc; }
html.vl-light .upload-placeholder p { color: #bbb; }
html.vl-light .upload-file-info     { background: rgba(255,255,255,0.9); }
html.vl-light .upload-file-name     { color: #333; }
html.vl-light .upload-file-size     { color: #888; }

/* Tags */
html.vl-light .tag                  { background: #f0f0f0; border-color: #e0e0e0; color: #555; }
html.vl-light .tag-remove           { background: #e8e8e8; color: #999; }
html.vl-light .tag-sug              { background: #f0f0f0; border-color: #e0e0e0; color: #aaa; }
html.vl-light .tag-sug:hover        { border-color: #bbb; color: #555; }

/* Category cards */
html.vl-light .cat-card             { background: #f8f8f8; border-color: #e0e0e0; }
html.vl-light .cat-card:hover       { background: #f5f5f5; border-color: #d0d0d0; }
html.vl-light .cat-card.active      { border-color: var(--green); background: rgba(105,185,0,0.04); }
html.vl-light .cat-count            { background: #ebebeb; border-color: #ddd; color: #888; }
html.vl-light .q-num                { background: #ebebeb; border-color: #ddd; color: #aaa; }
html.vl-light .q-chip.rating        { background: #ebebeb; border-color: #ddd; color: #888; }

/* Demo bars */
html.vl-light .demo-bar-wrap        { background: #ebebeb; }

/* Context menu */
html.vl-light .ctx-menu             { background: #fff; border-color: #e0e0e0; box-shadow: 0 8px 32px rgba(0,0,0,0.10); }
html.vl-light .ctx-item             { color: #888; }
html.vl-light .ctx-item:hover       { background: rgba(0,0,0,0.04); color: #333; }
html.vl-light .ctx-divider          { background: #e8e8e8; }

/* Toggle sliders */
html.vl-light .toggle-slider        { background: #e0e0e0; border-color: #ccc; }
html.vl-light .toggle-slider::before { background: #bbb; }

/* Rate bar */
html.vl-light .rate-bar             { background: #e0e0e0; }

/* Stat deltas */
html.vl-light .stat-delta.flat .d-val { color: #888; }
html.vl-light .d-sub                { color: #888; }

/* What's Next sidebar */
html.vl-light .whats-next           { background: #f8f8f8; border-color: #e0e0e0; }
html.vl-light .wn-dot.todo          { background: #e8e8e8; border-color: #ddd; color: #aaa; }
html.vl-light .wn-dot.done          { background: var(--green); }
html.vl-light .wn-text p            { color: #888; }
html.vl-light .wn-item.current .wn-text p { color: #111; }

/* Modal */
html.vl-light .modal-overlay        { background: rgba(0,0,0,0.5); }
html.vl-light .modal                { background: #fff; border-color: #e0e0e0; }
html.vl-light .modal-title          { color: #111; }
html.vl-light .modal-sub            { color: #888; }

/* Publish page */
html.vl-light .qr-wrap              { background: #f0f0f0; border-color: #e0e0e0; }
html.vl-light .qr-label             { color: #888; }
html.vl-light .pub-link-input       { color: #666; }
html.vl-light .reach-sub            { color: #bbb; }
html.vl-light .reach-label          { color: #888; }
html.vl-light .publish-note         { color: #bbb; }
html.vl-light .publish-note svg     { color: #bbb; }

/* Randomize items */
html.vl-light .randomize-info strong { color: #111; }
html.vl-light .randomize-info span  { color: #888; }

/* Tag input */
html.vl-light .tag-input-wrap       { background: #f0f0f0; border-color: #d8d8d8; }
html.vl-light .tag-input-field      { color: #111; }
html.vl-light .tag-input-field::placeholder { color: #bbb; }

/* SweetAlert2 — always dark regardless of theme */
/* (no overrides needed — Swal ignores CSS variables) */
</style>
</head>
<body>
<div class="vl-page">
<?php include __DIR__ . '/../components/sidebar.php'; ?>

<div class="vl-main">

    <!-- TOPBAR -->
    <div class="cs-topbar">
        <a href="<?= BASE_URL ?>/researcher/studies.php" class="cs-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 8 8 12 12 16"/>
                <line x1="16" y1="12" x2="8" y2="12"/>
            </svg>
        </a>
        <span class="cs-title"><?= $study_id > 0 ? 'Edit Experiment' : 'Create Experiment' ?></span>
        <div class="topbar-spacer"></div>
        <button class="btn-save-draft" id="btnSaveDraft">Save Draft</button>
        <button class="btn-continue"   id="btnContinue">Continue</button>
    </div>

    <!-- STEP BAR -->
    <div class="step-bar">
        <div class="step-item" data-step="1" id="stepTab1">
            <div class="step-num">1</div>
            <div class="step-info"><div class="step-label">Details</div><div class="step-sub">Experiment information</div></div>
        </div>
        <div class="step-divider"></div>
        <div class="step-item" data-step="2" id="stepTab2">
            <div class="step-num">2</div>
            <div class="step-info"><div class="step-label">Upload</div><div class="step-sub">Upload A/B visuals</div></div>
        </div>
        <div class="step-divider"></div>
        <div class="step-item" data-step="3" id="stepTab3">
            <div class="step-num">3</div>
            <div class="step-info"><div class="step-label">Questions</div><div class="step-sub">Build your survey</div></div>
        </div>
        <div class="step-divider"></div>
        <div class="step-item" data-step="4" id="stepTab4">
            <div class="step-num">4</div>
            <div class="step-info"><div class="step-label">Publish</div><div class="step-sub">Share with audience</div></div>
        </div>
    </div>

    <!-- BODY -->
    <div class="cs-body">

        <!-- ══ STEP 1 ══ -->
        <div class="step-panel" id="step1">
            <div class="step-panel-label">Step 1 of 4</div>
            <div class="form-card">
                <div class="form-card-title">Experiment Details</div>
                <div class="form-card-sub">Provide the basic information about your A/B testing experiment.</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="expTitle">Experiment Title *</label>
                        <div class="char-wrap">
                            <input type="text" id="expTitle" class="form-input" maxlength="100"
                                   placeholder="Informative vs Maximalist Ads"
                                   value="<?= htmlspecialchars($study['title'] ?? '') ?>">
                            <span class="char-count" id="titleCount">0 / 100</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="expCategory">Category</label>
                        <div class="select-wrap">
                            <select id="expCategory" class="form-select">
                                <?php foreach (['Marketing','Branding','Content','Product','Design','Others'] as $c): ?>
                                    <option value="<?= $c ?>" <?= ($study['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-row single">
                    <div class="form-group">
                        <label for="expDesc">Description</label>
                        <div class="char-wrap">
                            <textarea id="expDesc" class="form-textarea" maxlength="500"
                                      placeholder="Comparing the effectiveness of minimalist vs maximalist advertisement design..."><?= htmlspecialchars($study['description'] ?? '') ?></textarea>
                            <span class="char-count" id="descCount">0 / 500</span>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="expGoal">Experiment Goal</label>
                        <div class="select-wrap">
                            <select id="expGoal" class="form-select">
                                <?php foreach (['Engagement','Conversion Rate','Sales','Lead Generation','Others'] as $g): ?>
                                    <option value="<?= $g ?>" <?= ($study['experiment_goal'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Target Audience</label>
                        <div class="tag-input-wrap" id="tagWrap">
                            <input type="text" class="tag-input-field" id="tagInput" placeholder="Type and press Enter…">
                        </div>
                        <div class="tag-suggestions">
                            <?php foreach (['Gen Z','Gen Y','Millennials','Gen X','Students','Professionals'] as $sug): ?>
                                <span class="tag-sug" data-tag="<?= $sug ?>"><?= $sug ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Settings -->
            <div class="form-card">
                <div class="form-card-title">Additional Settings</div>
                <div class="form-row" style="grid-template-columns:1fr 1fr 1fr;">
                    <div class="form-group">
                        <label>Number of Responses (Target)</label>
                        <div class="num-input-wrap">
                            <button class="num-btn" id="numMinus" type="button">−</button>
                            <input type="number" id="expResponses" class="num-input-field" min="1"
                                   value="<?= (int)($study['response_target'] ?? 300) ?>">
                            <button class="num-btn" id="numPlus" type="button">+</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Survey Duration</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
                            <div class="select-wrap" style="flex:1;">
                                <select id="expDuration" class="form-select" style="padding-left:36px;">
                                    <?php foreach (['3 days','7 days','14 days','30 days'] as $d): ?>
                                        <option value="<?= $d ?>" <?= ($study['survey_duration'] ?? '7 days') === $d ? 'selected' : '' ?>><?= $d ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Language</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></span>
                            <div class="select-wrap" style="flex:1;">
                                <select id="expLanguage" class="form-select" style="padding-left:36px;">
                                    <option value="English"  <?= ($study['language'] ?? 'English') === 'English'  ? 'selected' : '' ?>>English</option>
                                    <option value="Filipino" <?= ($study['language'] ?? '')         === 'Filipino' ? 'selected' : '' ?>>Filipino</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Randomize Toggles ── -->
                <div class="randomize-row">
                    <div class="randomize-item">
                        <div class="randomize-info">
                            <strong>Randomize Ad Order</strong>
                            <span>Each respondent sees ads in a different order</span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="togRandomizeAds" <?= $randomize_ad_order ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="randomize-item">
                        <div class="randomize-info">
                            <strong>Randomize Answer Options</strong>
                            <span>Shuffle A/B/C/D choices per respondent</span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="togRandomizeOptions" <?= $randomize_options ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ STEP 2 ══ -->
        <div class="step-panel" id="step2">
            <div class="step-panel-label">Step 2 of 4</div>
            <div class="upload-layout">
                <div class="upload-left">
                    <div class="form-card">
                        <div class="form-card-title">Upload A/B Visuals</div>
                        <div class="form-card-sub" style="display:flex;justify-content:space-between;align-items:center;">
                            <span>Upload the visual variants you want to test.</span>
                            <span style="font-size:11px;color:#333;">Maximum of 4 variants</span>
                        </div>
                        <div class="upload-grid" id="uploadGrid"></div>
                    </div>
                </div>
                <div class="whats-next">
                    <h4>What happens next?</h4>
                    <div class="wn-item" id="wn1">
                        <div class="wn-dot todo" id="wn1dot">1</div>
                        <div class="wn-text"><p>Upload complete</p><span>You've uploaded your visual variants successfully.</span></div>
                    </div>
                    <div class="wn-item" id="wn2">
                        <div class="wn-dot todo" id="wn2dot">2</div>
                        <div class="wn-text"><p>Edit your survey</p><span>Add questions to measure cognitive, emotional, and behavioural responses.</span></div>
                    </div>
                    <div class="wn-item" id="wn3">
                        <div class="wn-dot todo" id="wn3dot">3</div>
                        <div class="wn-text"><p>Publish experiment</p><span>Share your experiment with your target audience and collect responses.</span></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ STEP 3 ══ -->
        <div class="step-panel" id="step3">
            <div class="step-panel-label">Step 3 of 4</div>
            <div class="questions-layout">
                <div class="cat-list" id="catList"></div>
                <div>
                    <div class="form-card" style="padding:16px;">
                        <div id="qListWrap" class="q-list"></div>
                        <button class="btn-add-q" id="btnAddQ" style="margin-top:10px;display:none;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            + Add Custom Question
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ STEP 4 ══ -->
        <div class="step-panel" id="step4">
            <div class="step-panel-label">Step 4 of 4</div>
            <div class="publish-layout">
                <!-- Share -->
                <div class="share-card">
                    <h4>Share your experiment</h4>
                    <p>Invite respondents to participate in your visual testing survey.</p>
                    <div class="qr-wrap">
                        <div id="qrcode"></div>
                        <div class="qr-label">Scan to participate</div>
                        <div class="qr-btns">
                            <button class="btn-qr download" id="btnDownloadQR">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                Download QR
                            </button>
                            <button class="btn-qr share" id="btnShareQR">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                Share QR
                            </button>
                        </div>
                    </div>
                    <div style="margin-bottom:6px;">
                        <div style="font-size:10.5px;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;font-weight:500;">Public Link</div>
                        <div class="pub-link-wrap">
                            <input type="text" class="pub-link-input" id="pubLinkInput" readonly>
                            <button class="btn-copy" id="btnCopyLink">Copy</button>
                        </div>
                    </div>
                    <div class="reach-row">
                        <div class="reach-item">
                            <div class="reach-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg> Expected Reach</div>
                            <div class="reach-val">~<span id="reachVal">300</span></div>
                            <div class="reach-sub">Based on your response target</div>
                        </div>
                        <div class="reach-item">
                            <div class="reach-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg> Real-time Responses</div>
                            <div class="reach-val" id="realtimeVal">0</div>
                            <div class="reach-sub">Responses collected so far</div>
                        </div>
                    </div>
                </div>
                <!-- Summary -->
                <div class="summary-card">
                    <div>
                        <h4>Experiment Summary</h4>
                        <div class="ad-thumbs-row" id="summaryThumbs"></div>
                    </div>
                    <div class="summary-rows" id="summaryRows"></div>
                    <div>
                        <div style="font-size:11.5px;font-weight:700;color:#fff;margin-bottom:12px;">Response Settings</div>
                        <div class="settings-grid">
                            <div class="setting-row"><span class="setting-label">Anonymous Responses</span><label class="toggle-switch"><input type="checkbox" id="togAnon" checked><span class="toggle-slider"></span></label></div>
                            <div class="setting-row"><span class="setting-label">Collect Demographics</span><label class="toggle-switch"><input type="checkbox" id="togDemo" checked><span class="toggle-slider"></span></label></div>
                            <div class="setting-row"><span class="setting-label">Mobile Optimization</span><label class="toggle-switch"><input type="checkbox" id="togMobile" checked><span class="toggle-slider"></span></label></div>
                            <div class="setting-row"><span class="setting-label">Real-time Analytics</span><label class="toggle-switch"><input type="checkbox" id="togRealtime" checked><span class="toggle-slider"></span></label></div>
                        </div>
                    </div>
                    <div>
                        <button class="btn-publish" id="btnPublish">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Publish Experiment
                        </button>
                        <div class="publish-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            Your experiment will be sent to all respondents
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /cs-body -->
</div><!-- /vl-main -->
</div><!-- /vl-page -->

<!-- Custom Question Modal -->
<div class="modal-overlay" id="customQModal">
    <div class="modal">
        <div class="modal-title">Add Custom Question</div>
        <div class="modal-sub">Custom questions appear after the standard questions in the survey.</div>
        <div class="form-group" style="margin-bottom:14px;">
            <label for="customQText">Question Text</label>
            <textarea id="customQText" class="form-textarea" maxlength="300" rows="3" placeholder="Enter your question here…"></textarea>
        </div>
        <input type="hidden" name="customQType" value="variant_selection">
        <div class="modal-footer">
            <button class="btn-modal-cancel" id="btnModalCancel">Cancel</button>
            <button class="btn-modal-add"    id="btnModalAdd">Add Question</button>
        </div>
    </div>
</div>

<!-- Hidden file input -->
<input type="file" id="fileInput" accept="image/jpeg,image/png,image/webp" style="display:none;">

<!-- window.VL must come BEFORE create-study.js -->
<script>
window.VL = {
    baseUrl:              '<?= BASE_URL ?>',
    logoutUrl:            '<?= BASE_URL ?>/auth/logout.php',
    csrfToken:            '<?= $csrf ?>',
    studyId:              <?= $study_id ?>,
    startStep:            <?= $start_step ?>,
    existingAds:          <?= json_encode(array_values($ads_map)) ?>,
    study:                <?= json_encode($study ?: new stdClass()) ?>,
    uploadUrl:            '<?= BASE_URL ?>/uploads/ads/',
    existingQuestions:    <?= json_encode($questions_for_js) ?>,
    targetAudienceTags:   <?= json_encode($target_audience_tags) ?>,
    randomizeAdOrder:     <?= $randomize_ad_order ?>,
    randomizeOptions:     <?= $randomize_options ?>
};
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/create-study.js"></script>
</body>
</html>