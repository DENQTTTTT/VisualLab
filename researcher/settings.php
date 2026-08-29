<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$active_page = 'dashboard';
$user_id     = current_user_id();
$user_name   = current_user_name();
$user_email  = current_user_email();
$user_pic    = current_user_picture();
$csrf        = csrf_token();

// Fetch member since date
$db   = get_db();
$stmt = $db->prepare("SELECT created_at FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$row         = $stmt->get_result()->fetch_assoc();
$member_since = $row ? format_date($row['created_at']) : '—';
$stmt->close();

$flash = get_flash();

// Avatar initials fallback
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($user_name)))));
$initials  = substr($initials, 0, 2);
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
<title>Settings — VisuaLab</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
:root {
    --green:  #69B900;
    --red:    #E8220A;
    --bg:     #000000;
    --card:   #0e0e0e;
    --border: #1a1a1a;
    --muted:  #444;
    --vl-sidebar-w: 260px;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; }
body {
    font-family: 'Inter', sans-serif;
    background: var(--bg);
    color: #fff;
    min-height: 100vh;
}

/* ── Layout ── */
.vl-layout {
    display: flex;
    min-height: 100vh;
}
.vl-main {
    margin-left: var(--vl-sidebar-w);
    flex: 1;
    padding: 40px 48px;
    max-width: 900px;
    animation: fadeUp .45s ease both;
}
@keyframes fadeUp {
    from { opacity: 0; transform: translateY(18px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── Page header ── */
.page-header { margin-bottom: 36px; }
.page-header h1 { font-size: 28px; font-weight: 700; letter-spacing: -.4px; }
.page-header p  { color: var(--muted); font-size: 14px; margin-top: 4px; }

/* ── Flash ── */
.flash {
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 24px;
    border: 1px solid transparent;
}
.flash.success { background: rgba(105,185,0,.12); border-color: rgba(105,185,0,.3); color: var(--green); }
.flash.error   { background: rgba(232,34,10,.12);  border-color: rgba(232,34,10,.3);  color: var(--red); }

/* ── Section card ── */
.settings-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 28px 32px;
    margin-bottom: 24px;
}
.settings-card-title {
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 6px;
}
.settings-card-sub {
    font-size: 13px;
    color: var(--muted);
    margin-bottom: 24px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border);
}

/* ── Toggle switch ── */
.toggle-switch {
    position: relative;
    display: inline-block;
    width: 46px;
    height: 26px;
}
.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.toggle-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background: #2a2a2a;
    border: 1px solid #333;
    border-radius: 34px;
    transition: background .2s, border-color .2s;
}
.toggle-slider::before {
    content: '';
    position: absolute;
    width: 18px;
    height: 18px;
    left: 3px;
    bottom: 3px;
    background: #666;
    border-radius: 50%;
    transition: transform .2s, background .2s;
}
.toggle-switch input:checked + .toggle-slider { background: rgba(105,185,0,.2); border-color: rgba(105,185,0,.4); }
.toggle-switch input:checked + .toggle-slider::before { transform: translateX(20px); background: var(--green); }

/* ── Avatar section ── */
.avatar-row {
    display: flex;
    align-items: center;
    gap: 24px;
}
.avatar-wrap {
    position: relative;
    width: 88px;
    height: 88px;
    flex-shrink: 0;
    cursor: pointer;
}
.avatar-wrap:hover .avatar-overlay { opacity: 1; }
.avatar-img, .avatar-initials {
    width: 88px;
    height: 88px;
    border-radius: 50%;
    object-fit: cover;
    display: block;
    border: 2px solid var(--border);
}
.avatar-initials {
    background: #1a1a1a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 700;
    color: var(--green);
    letter-spacing: 1px;
}
.avatar-overlay {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background: rgba(0,0,0,.65);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity .2s;
}
.avatar-overlay svg { width: 22px; height: 22px; stroke: #fff; }
.avatar-info { flex: 1; }
.avatar-info p { font-size: 13px; color: var(--muted); line-height: 1.6; margin-bottom: 14px; }
.avatar-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.btn-upload {
    background: var(--green);
    color: #000;
    border: none;
    border-radius: 8px;
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: opacity .2s;
    display: flex; align-items: center; gap: 7px;
}
.btn-upload:hover { opacity: .85; }
.btn-upload:disabled { opacity: .5; cursor: not-allowed; }
.btn-remove {
    background: transparent;
    color: var(--red);
    border: 1px solid rgba(232,34,10,.35);
    border-radius: 8px;
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: background .2s;
}
.btn-remove:hover { background: rgba(232,34,10,.08); }

/* Preview strip */
.avatar-preview-strip {
    margin-top: 14px;
    display: none;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    background: #111;
    border: 1px solid var(--border);
    border-radius: 10px;
}
.avatar-preview-strip.show { display: flex; }
.avatar-preview-strip img { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; }
.preview-name { font-size: 13px; color: var(--muted); }
.preview-name strong { color: #fff; display: block; font-size: 13px; }

/* ── Account info ── */
.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
@media (max-width: 580px) { .info-grid { grid-template-columns: 1fr; } }
.info-field label {
    display: block;
    font-size: 11px;
    font-weight: 600;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .7px;
    margin-bottom: 6px;
}
.info-field .info-val {
    background: #111;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 11px 14px;
    font-size: 14px;
    color: #ccc;
}

/* ── Change password form ── */
.pw-grid {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.form-field { display: flex; flex-direction: column; gap: 6px; }
.form-field label {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .6px;
}

/* ── Password wrap + toggle ── */
.pw-wrap {
    position: relative;
}
.pw-wrap input {
    background: #111;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 11px 44px 11px 14px;
    font-size: 14px;
    color: #fff;
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: border-color .2s;
    width: 100%;
}
.pw-wrap input:focus { border-color: var(--green); }
.pw-wrap input.error-input { border-color: var(--red); }
.pw-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--muted);
    transition: color 0.2s;
}
.pw-toggle:hover { color: #fff; }
.pw-toggle svg { width: 17px; height: 17px; display: block; }
.pw-toggle .icon-hide { display: none; }
.pw-toggle.showing .icon-show { display: none; }
.pw-toggle.showing .icon-hide { display: block; }

.field-hint { font-size: 12px; color: var(--muted); margin-top: 2px; }
.field-error { font-size: 12px; color: var(--red); margin-top: 3px; display: none; }
.field-error.show { display: block; }

.pw-footer {
    margin-top: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.pw-requirements {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.5;
}
.btn-save-pw {
    background: var(--green);
    color: #000;
    border: none;
    border-radius: 8px;
    padding: 10px 24px;
    font-size: 14px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: opacity .2s;
    white-space: nowrap;
}
.btn-save-pw:hover { opacity: .85; }
.btn-save-pw:disabled { opacity: .5; cursor: not-allowed; }

/* ── Strength bar ── */
.pw-strength { margin-top: 6px; }
.strength-bar {
    height: 3px;
    border-radius: 2px;
    background: var(--border);
    overflow: hidden;
    margin-bottom: 4px;
}
.strength-fill {
    height: 100%;
    border-radius: 2px;
    width: 0%;
    transition: width .3s, background .3s;
}
.strength-label { font-size: 11px; color: var(--muted); }

/* ── Responsive ── */
@media (max-width: 1280px) {
    .vl-main { margin-left: 72px; }
}
@media (max-width: 640px) {
    .vl-main { margin-left: 0; padding: 24px 20px; }
    .avatar-row { flex-direction: column; align-items: flex-start; }
    .settings-card { padding: 20px; }
    .pw-footer { flex-direction: column; align-items: flex-start; }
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
html.vl-light .toggle-switch input:checked + .toggle-slider { background: rgba(105,185,0,.2); border-color: rgba(105,185,0,.4); }
html.vl-light .toggle-switch input:checked + .toggle-slider::before { background: var(--green); }

/* Rate bar */
html.vl-light .rate-bar             { background: #e0e0e0; }

/* Stat deltas */
html.vl-light .stat-delta.flat .d-val { color: #888; }
html.vl-light .d-sub                { color: #888; }

/* What's Next sidebar (create-study step 2) */
html.vl-light .whats-next           { background: #f8f8f8; border-color: #e0e0e0; }
html.vl-light .wn-dot.todo          { background: #e8e8e8; border-color: #ddd; color: #aaa; }
html.vl-light .wn-dot.done          { background: var(--green); }
html.vl-light .wn-text p            { color: #888; }
html.vl-light .wn-item.current .wn-text p { color: #111; }

/* Modal overlay */
html.vl-light .modal-overlay        { background: #0e0e0e; }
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

/* Settings page */
html.vl-light .info-val             { background: #f0f0f0; border-color: #e0e0e0; color: #555; }
html.vl-light .pw-wrap input        { background: #f0f0f0; border-color: #e0e0e0; color: #111; }
html.vl-light .pw-wrap input:focus  { border-color: var(--green); }
html.vl-light .pw-requirements      { color: #888; }
html.vl-light .strength-bar         { background: #e0e0e0; }
html.vl-light .strength-label       { color: #888; }
html.vl-light .field-hint           { color: #888; }
html.vl-light .avatar-info p        { color: #888; }
html.vl-light .preview-name strong  { color: #111; }
html.vl-light .preview-name         { color: #888; }
html.vl-light .avatar-preview-strip { background: #f5f5f5; border-color: #e0e0e0; }
html.vl-light .pw-toggle            { color: #888; }
html.vl-light .pw-toggle:hover      { color: #333; }

/* Dashboard */
html.vl-light .exp-thumb-ph         { background: #f0f0f0; }
html.vl-light .exp-thumb-ph svg     { color: #ccc; }
html.vl-light .exp-footer           { border-top-color: #f0f0f0; }
html.vl-light .date-filter-btn      { background: #f0f0f0; border-color: #e0e0e0; color: #888; }
html.vl-light .date-filter-btn:hover { border-color: #ccc; color: #555; }
html.vl-light .date-filter-btn.open { background: #e8e8e8; border-color: #ccc; color: #111; }
html.vl-light .date-filter-dropdown { background: #fff; border-color: #e0e0e0; box-shadow: 0 8px 32px rgba(0,0,0,0.10); }
html.vl-light .date-opt             { color: #888; }
html.vl-light .date-opt:hover       { background: rgba(0,0,0,0.04); color: #333; }
html.vl-light .date-opt.selected    { color: #111; }
html.vl-light .date-filter-chevron  { color: #aaa; }
html.vl-light .meta-val             { color: #111; }

/* Page header in light mode */
html.vl-light .page-header h1       { color: #111; }
html.vl-light .page-header p        { color: #888; }
</style>
</head>
<body>
<div class="vl-layout">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="vl-main">
        <div class="page-header">
            <h1>Settings</h1>
            <p>Manage your account settings</p>
        </div>

        <?php if ($flash): ?>
        <div class="flash <?= clean($flash['type']) ?>">
            <?= clean($flash['msg']) ?>
        </div>
        <?php endif; ?>

        <!-- ── Section 1: Profile Picture ── -->
        <div class="settings-card">
            <div class="settings-card-title">Profile Picture</div>
            <div class="settings-card-sub">Click your avatar or the button below to upload a new photo.</div>

            <input type="file" id="picInput" accept="image/jpeg,image/png,image/webp" style="display:none">

            <div class="avatar-row">
                <div class="avatar-wrap" id="avatarWrap" title="Click to change photo">
                    <?php if ($user_pic): ?>
                        <img class="avatar-img" id="avatarImg"
                             src="<?= BASE_URL . '/' . clean($user_pic) ?>"
                             alt="Profile picture">
                    <?php else: ?>
                        <div class="avatar-initials" id="avatarInitials"><?= clean($initials) ?></div>
                        <img class="avatar-img" id="avatarImg" src="" alt="" style="display:none">
                    <?php endif; ?>
                    <div class="avatar-overlay">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                    </div>
                </div>
                <div class="avatar-info">
                    <p>JPG, PNG or WEBP. Max 2MB. Square images work best.</p>
                    <div class="avatar-actions">
                        <button class="btn-upload" id="btnUpload" type="button">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            Upload Photo
                        </button>
                    </div>
                </div>
            </div>

            <div class="avatar-preview-strip" id="previewStrip">
                <img id="previewImg" src="" alt="Preview">
                <div class="preview-name">
                    <strong>Preview</strong>
                    <span id="previewFilename">—</span>
                </div>
                <div style="margin-left:auto; display:flex; gap:8px;">
                    <button class="btn-upload" id="btnConfirmUpload" type="button">Save Photo</button>
                    <button class="btn-remove" id="btnCancelUpload" type="button">Cancel</button>
                </div>
            </div>
        </div>

        <!-- ── Section 2: Account Information ── -->
        <div class="settings-card">
            <div class="settings-card-title">Account Information</div>
            <div class="settings-card-sub">Your account details. Contact support to update your name or email.</div>

            <div class="info-grid">
                <div class="info-field">
                    <label>Full Name</label>
                    <div class="info-val"><?= clean($user_name) ?></div>
                </div>
                <div class="info-field">
                    <label>Email Address</label>
                    <div class="info-val"><?= clean($user_email) ?></div>
                </div>
                <div class="info-field">
                    <label>Member Since</label>
                    <div class="info-val"><?= clean($member_since) ?></div>
                </div>
                <div class="info-field">
                    <label>Account Type</label>
                    <div class="info-val">Researcher</div>
                </div>
            </div>
        </div>

        <!-- ── Section 3: Appearance ── -->
        <div class="settings-card">
            <div class="settings-card-title">Appearance</div>
            <div class="settings-card-sub">Choose your preferred display theme. Saved per browser.</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;">
                <div>
                    <div style="font-size:14px;font-weight:600;margin-bottom:4px;transition:color 0.3s;" id="themeLabel">Dark Mode</div>
                    <div style="font-size:13px;color:var(--muted);line-height:1.5;">Toggle between light and dark interface.</div>
                </div>
                <label class="toggle-switch" style="flex-shrink:0;">
                    <input type="checkbox" id="settingsThemeToggle">
                    <span class="toggle-slider"></span>
                </label>
            </div>
        </div>

        <!-- ── Section 4: Change Password ── -->
        <div class="settings-card">
            <div class="settings-card-title">Change Password</div>
            <div class="settings-card-sub">Choose a strong password of at least 8 characters.</div>

            <div class="pw-grid" id="pwForm">

                <div class="form-field">
                    <label>Current Password</label>
                    <div class="pw-wrap">
                        <input type="password" id="pwCurrent" placeholder="Enter current password" autocomplete="current-password">
                        <button type="button" class="pw-toggle" data-target="pwCurrent" aria-label="Toggle password visibility">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    <span class="field-error" id="errCurrent"></span>
                </div>

                <div class="form-field">
                    <label>New Password</label>
                    <div class="pw-wrap">
                        <input type="password" id="pwNew" placeholder="At least 8 characters" autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-target="pwNew" aria-label="Toggle password visibility">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    <div class="pw-strength" id="strengthWrap" style="display:none">
                        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                        <span class="strength-label" id="strengthLabel"></span>
                    </div>
                    <span class="field-error" id="errNew"></span>
                </div>

                <div class="form-field">
                    <label>Confirm New Password</label>
                    <div class="pw-wrap">
                        <input type="password" id="pwConfirm" placeholder="Repeat new password" autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-target="pwConfirm" aria-label="Toggle password visibility">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    <span class="field-error" id="errConfirm"></span>
                </div>

            </div>

            <div class="pw-footer">
                <span class="pw-requirements">Password must be at least 8 characters long.</span>
                <button class="btn-save-pw" id="btnSavePw" type="button">Update Password</button>
            </div>
        </div>
    </main>
</div>

<script>
window.VL = {
    baseUrl:    '<?= BASE_URL ?>',
    logoutUrl:  '<?= BASE_URL ?>/auth/logout.php',
    csrfToken:  '<?= $csrf ?>',
    hasPicture: <?= $user_pic ? 'true' : 'false' ?>
};
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
(function () {
    'use strict';

    /* ── DOM refs ── */
    const picInput       = document.getElementById('picInput');
    const avatarWrap     = document.getElementById('avatarWrap');
    const avatarImg      = document.getElementById('avatarImg');
    const avatarInitials = document.getElementById('avatarInitials');
    const btnUpload      = document.getElementById('btnUpload');
    const previewStrip   = document.getElementById('previewStrip');
    const previewImg     = document.getElementById('previewImg');
    const previewFilename= document.getElementById('previewFilename');
    const btnConfirm     = document.getElementById('btnConfirmUpload');
    const btnCancel      = document.getElementById('btnCancelUpload');

    let selectedFile = null;

    function triggerPicker() { picInput.click(); }
    avatarWrap.addEventListener('click', triggerPicker);
    btnUpload.addEventListener('click',  triggerPicker);

    picInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) {
            Swal.fire({ title: 'Invalid file', text: 'Please upload a JPG, PNG or WEBP image.', icon: 'error',
                background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({ title: 'File too large', text: 'Maximum size is 2 MB.', icon: 'error',
                background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
            return;
        }

        selectedFile = file;
        const reader = new FileReader();
        reader.onload = function (e) {
            previewImg.src = e.target.result;
            previewFilename.textContent = file.name;
            previewStrip.classList.add('show');
        };
        reader.readAsDataURL(file);
    });

    btnCancel.addEventListener('click', function () {
        selectedFile = null;
        picInput.value = '';
        previewStrip.classList.remove('show');
    });

    btnConfirm.addEventListener('click', async function () {
        if (!selectedFile) return;
        btnConfirm.disabled = true;
        btnConfirm.textContent = 'Saving…';

        const fd = new FormData();
        fd.append('profile_picture', selectedFile);
        fd.append('csrf_token', window.VL.csrfToken);

        try {
            const res  = await fetch(window.VL.baseUrl + '/api/update-profile.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                Swal.fire({ title: 'Photo updated!', text: 'Your profile picture has been saved.', icon: 'success',
                    background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' })
                .then(() => location.reload());
            } else {
                Swal.fire({ title: 'Upload failed', text: data.message || 'Please try again.', icon: 'error',
                    background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
                btnConfirm.disabled = false;
                btnConfirm.textContent = 'Save Photo';
            }
        } catch (err) {
            Swal.fire({ title: 'Error', text: 'Network error. Please try again.', icon: 'error',
                background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
            btnConfirm.disabled = false;
            btnConfirm.textContent = 'Save Photo';
        }
    });

    /* ── Password strength ── */
    const pwNew        = document.getElementById('pwNew');
    const strengthWrap = document.getElementById('strengthWrap');
    const strengthFill = document.getElementById('strengthFill');
    const strengthLabel= document.getElementById('strengthLabel');
    const errNew       = document.getElementById('errNew');
    const errCurrent   = document.getElementById('errCurrent');
    const errConfirm   = document.getElementById('errConfirm');

    function calcStrength(pw) {
        let score = 0;
        if (pw.length >= 8)  score++;
        if (pw.length >= 12) score++;
        if (/[A-Z]/.test(pw)) score++;
        if (/[0-9]/.test(pw)) score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        return score;
    }

    pwNew.addEventListener('input', function () {
        const val = this.value;
        if (!val) { strengthWrap.style.display = 'none'; return; }
        strengthWrap.style.display = 'block';
        const score = calcStrength(val);
        const pct   = Math.min(score / 5 * 100, 100);
        strengthFill.style.width = pct + '%';
        if (score <= 1) { strengthFill.style.background = '#E8220A'; strengthLabel.textContent = 'Weak'; }
        else if (score <= 3) { strengthFill.style.background = '#f5a623'; strengthLabel.textContent = 'Fair'; }
        else { strengthFill.style.background = '#69B900'; strengthLabel.textContent = 'Strong'; }
    });

    /* ── Save password ── */
    document.getElementById('btnSavePw').addEventListener('click', async function () {
        const current = document.getElementById('pwCurrent').value.trim();
        const newPw   = document.getElementById('pwNew').value.trim();
        const confirm = document.getElementById('pwConfirm').value.trim();

        [errCurrent, errNew, errConfirm].forEach(e => { e.classList.remove('show'); e.textContent = ''; });
        [document.getElementById('pwCurrent'), document.getElementById('pwNew'), document.getElementById('pwConfirm')]
            .forEach(i => i.classList.remove('error-input'));

        let valid = true;
        if (!current) {
            errCurrent.textContent = 'Please enter your current password.';
            errCurrent.classList.add('show');
            document.getElementById('pwCurrent').classList.add('error-input');
            valid = false;
        }
        if (newPw.length < 8) {
            errNew.textContent = 'New password must be at least 8 characters.';
            errNew.classList.add('show');
            document.getElementById('pwNew').classList.add('error-input');
            valid = false;
        }
        if (newPw === current && newPw) {
            errNew.textContent = 'New password must differ from your current password.';
            errNew.classList.add('show');
            document.getElementById('pwNew').classList.add('error-input');
            valid = false;
        }
        if (newPw !== confirm) {
            errConfirm.textContent = 'Passwords do not match.';
            errConfirm.classList.add('show');
            document.getElementById('pwConfirm').classList.add('error-input');
            valid = false;
        }
        if (!valid) return;

        const btn = this;
        btn.disabled = true;
        btn.textContent = 'Saving…';

        try {
            const res  = await fetch(window.VL.baseUrl + '/api/change-password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    current_password: current,
                    new_password:     newPw,
                    confirm_password: confirm,
                    csrf_token:       window.VL.csrfToken
                })
            });
            const data = await res.json();
            if (data.success) {
                Swal.fire({ title: 'Password updated!', text: 'Your password has been changed successfully.', icon: 'success',
                    background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
                document.getElementById('pwCurrent').value = '';
                document.getElementById('pwNew').value     = '';
                document.getElementById('pwConfirm').value = '';
                strengthWrap.style.display = 'none';
            } else {
                Swal.fire({ title: 'Error', text: data.message || 'Could not update password.', icon: 'error',
                    background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
            }
        } catch (err) {
            Swal.fire({ title: 'Error', text: 'Network error. Please try again.', icon: 'error',
                background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
        }

        btn.disabled = false;
        btn.textContent = 'Update Password';
    });

    /* ── Show/Hide password toggles ── */
    document.querySelectorAll('.pw-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const input = document.getElementById(this.dataset.target);
            const isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            this.classList.toggle('showing', !isText);
        });
    });

    // ── Appearance / theme toggle ──────────────────────────────
    (function() {
        const toggle = document.getElementById('settingsThemeToggle');
        const label  = document.getElementById('themeLabel');
        if (!toggle) return;

        function syncLabel(isLight) {
            if (label) label.textContent = isLight ? 'Light Mode' : 'Dark Mode';
        }

        const saved = localStorage.getItem('vl_theme') || 'dark';
        toggle.checked = (saved === 'light');
        syncLabel(saved === 'light');

        toggle.addEventListener('change', function () {
            const next = this.checked ? 'light' : 'dark';
            localStorage.setItem('vl_theme', next);
            document.documentElement.classList.toggle('vl-light', this.checked);
            syncLabel(this.checked);
        });
    })();

})();
</script>
</body>
</html>