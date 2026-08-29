<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$db      = get_db();
$user_id = current_user_id();

// ── Auto-close expired published studies before rendering ─────
// Falls back to created_at when published_at is NULL (legacy rows).
(function() use ($db) {
    $stmt = $db->prepare("
        SELECT id, survey_duration, published_at, created_at
        FROM studies
        WHERE status = 'published'
    ");
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $now = time();
    foreach ($rows as $row) {
        $duration = (int)$row['survey_duration'];
        if ($duration <= 0) continue;
        $base_date   = !empty($row['published_at']) ? $row['published_at'] : $row['created_at'];
        $base_ts     = strtotime($base_date);
        if (!$base_ts) continue;
        $deadline_ts = $base_ts + ($duration * 86400);
        if ($now > $deadline_ts) {
            $upd = $db->prepare("UPDATE studies SET status = 'closed' WHERE id = ?");
            $upd->bind_param('i', $row['id']);
            $upd->execute();
            $upd->close();
        }
    }
})();

$filter   = $_GET['filter'] ?? 'all';
$sort     = $_GET['sort']   ?? 'newest';
$search   = trim($_GET['q'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(1, min(20, (int)($_GET['per'] ?? 5)));

$valid_filters = ['all', 'active', 'published', 'draft', 'closed', 'archived'];
$valid_sorts   = ['newest', 'oldest'];
if (!in_array($filter, $valid_filters, true)) $filter = 'all';
if (!in_array($sort,   $valid_sorts,   true)) $sort   = 'newest';

$active_page = ($filter === 'published') ? 'published' : 'surveys';

// ── TOP STATS ─────────────────────────────────────────────────
$stmt = $db->prepare("
    SELECT
        SUM(status='published') AS active_count,
        SUM(status='draft')     AS draft_count,
        SUM(status='closed')    AS closed_count,
        SUM(status='archived')  AS archived_count,
        COALESCE(SUM(
            (SELECT COUNT(*) FROM respondents r
             WHERE r.study_id = s.id AND r.is_submitted = 1)
        ), 0) AS total_responses
    FROM studies s WHERE s.user_id = ?
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$active_count    = (int)($stats['active_count']    ?? 0);
$draft_count     = (int)($stats['draft_count']     ?? 0);
$closed_count    = (int)($stats['closed_count']    ?? 0);
$total_responses = (int)($stats['total_responses'] ?? 0);

// ── BUILD WHERE ───────────────────────────────────────────────
$where_parts = ['s.user_id = ?'];
$params      = [$user_id];
$types       = 'i';

if ($filter === 'active' || $filter === 'published') {
    $where_parts[] = "s.status = 'published'";
} elseif ($filter === 'draft') {
    $where_parts[] = "s.status = 'draft'";
} elseif ($filter === 'closed') {
    $where_parts[] = "s.status = 'closed'";
} elseif ($filter === 'archived') {
    $where_parts[] = "s.status = 'archived'";
}

if ($search !== '') {
    $where_parts[] = 's.title LIKE ?';
    $params[]      = '%' . $search . '%';
    $types        .= 's';
}

$where_sql = implode(' AND ', $where_parts);
$order_sql = $sort === 'oldest' ? 'ORDER BY s.created_at ASC' : 'ORDER BY s.created_at DESC';

// ── COUNT ─────────────────────────────────────────────────────
$cnt = $db->prepare("SELECT COUNT(*) AS c FROM studies s WHERE {$where_sql}");
$cnt->bind_param($types, ...$params);
$cnt->execute();
$total_count = (int)$cnt->get_result()->fetch_assoc()['c'];
$cnt->close();

$total_pages = max(1, (int)ceil($total_count / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

// ── FETCH ─────────────────────────────────────────────────────
$p2     = array_merge($params, [$per_page, $offset]);
$types2 = $types . 'ii';

$stmt = $db->prepare("
    SELECT s.*,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1) AS response_count,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1
           AND r.submitted_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)) AS resp_yesterday,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1
           AND r.submitted_at >= DATE_SUB(NOW(), INTERVAL 2 DAY)
           AND r.submitted_at <  DATE_SUB(NOW(), INTERVAL 1 DAY)) AS resp_day_before,
        (SELECT a.image_path FROM advertisements a
         WHERE a.study_id = s.id ORDER BY a.id ASC LIMIT 1) AS thumb
    FROM studies s
    WHERE {$where_sql}
    {$order_sql}
    LIMIT ? OFFSET ?
");
$stmt->bind_param($types2, ...$p2);
$stmt->execute();
$studies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($studies as &$s) {
    $s['completion_rate'] = 0;
    if ((int)$s['response_target'] > 0) {
        $s['completion_rate'] = min(100, round((int)$s['response_count'] / (int)$s['response_target'] * 100));
    }
    $s['end_date_fmt'] = '—';
    $s['days_left']    = '';
    if (!empty($s['survey_duration'])) {
        $dur = (int) preg_replace('/[^0-9]/', '', (string)$s['survey_duration']);
        if ($dur > 0) {
            $end               = (new DateTime($s['created_at']))->modify("+{$dur} days");
            $diff              = (new DateTime())->diff($end);
            $s['end_date_fmt'] = $end->format('M j, Y');
            $s['days_left']    = $diff->invert ? 'Ended' : $diff->days . ' day' . ($diff->days === 1 ? '' : 's') . ' left';
        }
    }
    $yesterday  = (int)$s['resp_yesterday'];
    $day_before = (int)$s['resp_day_before'];
    if ($day_before > 0) {
        $pct             = round(($yesterday - $day_before) / $day_before * 100);
        $s['delta_text'] = ($pct >= 0 ? '+' : '') . $pct . '% vs yesterday';
        $s['delta_up']   = $pct >= 0;
    } elseif ($yesterday > 0) {
        $s['delta_text'] = '+100% vs yesterday';
        $s['delta_up']   = true;
    } else {
        $s['delta_text'] = '0% vs yesterday';
        $s['delta_up']   = true;
    }
    $s['public_url'] = BASE_URL . '/respondent/splash.php?token=' . $s['public_token'];
}
unset($s);

$csrf = csrf_token();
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
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Publish Experiments — VisualAB</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root{--green:#69B900;--red:#E8220A;--bg:#000;--card:#0e0e0e;--border:#1a1a1a;--muted:#444;--text:#fff;--vl-sidebar-w:260px;}
html,body{height:100%;font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);overflow:hidden;}
a{color:inherit;text-decoration:none;}
button{font-family:inherit;cursor:pointer;border:none;background:none;}
.vl-page{display:flex;height:100vh;overflow:hidden;}
.vl-main{margin-left:var(--vl-sidebar-w);flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden;min-width:0;}
.page-hd-bar{display:flex;align-items:center;justify-content:space-between;padding:16px 28px 12px;flex-shrink:0;gap:16px;border-bottom:1px solid #141414;}
.page-hd-bar h1{font-size:20px;font-weight:900;letter-spacing:-0.03em;margin-bottom:2px;}
.page-hd-bar p{font-size:11.5px;color:var(--muted);}
.btn-new-exp{display:inline-flex;align-items:center;gap:7px;height:34px;padding:0 16px;background:var(--green);color:#fff;font-size:12px;font-weight:700;border-radius:7px;white-space:nowrap;flex-shrink:0;transition:opacity .2s,transform .15s;}
.btn-new-exp:hover{opacity:.88;transform:translateY(-1px);}
.stats-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;padding:14px 28px;flex-shrink:0;}
.strip-card{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:14px 18px;transition:border-color .2s;}
.strip-card:hover{border-color:#242424;}
.strip-label{font-size:10px;color:var(--muted);font-weight:500;text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px;}
.strip-val{font-size:26px;font-weight:900;letter-spacing:-0.04em;line-height:1;color:#fff;}
.strip-sub{font-size:10px;color:#2a2a2a;margin-top:4px;}
.filter-bar{display:flex;align-items:center;gap:10px;padding:12px 28px 10px;flex-shrink:0;flex-wrap:wrap;}
.search-wrap{position:relative;width:220px;flex-shrink:0;}
.search-wrap input{width:100%;background:#0a0a0a;border:1px solid #1c1c1c;border-radius:7px;padding:7px 32px 7px 12px;font-size:12px;color:#fff;outline:none;font-family:'Inter',sans-serif;transition:border-color .2s;}
.search-wrap input::placeholder{color:#2a2a2a;}
.search-wrap input:focus{border-color:#2c2c2c;}
.search-icon{position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#2a2a2a;pointer-events:none;display:flex;}
.search-icon svg{display:block;width:13px;height:13px;}
.filter-tabs{display:flex;gap:2px;background:#0a0a0a;border:1px solid #1a1a1a;border-radius:7px;padding:3px;}
.filter-tab{padding:5px 12px;border-radius:5px;font-size:11.5px;font-weight:600;color:#333;cursor:pointer;transition:background .15s,color .15s;white-space:nowrap;border:none;background:none;font-family:'Inter',sans-serif;}
.filter-tab:hover{color:#777;}
.filter-tab.active{background:#1a1a1a;color:#fff;}
.filter-spacer{flex:1;}
.sort-wrap{position:relative;flex-shrink:0;}
.sort-select{background:#0a0a0a;border:1px solid #1a1a1a;border-radius:7px;padding:7px 28px 7px 12px;font-size:12px;color:#555;outline:none;appearance:none;-webkit-appearance:none;font-family:'Inter',sans-serif;cursor:pointer;transition:border-color .2s,color .2s;}
.sort-select:hover,.sort-select:focus{border-color:#282828;color:#aaa;}
.sort-wrap::after{content:'';position:absolute;right:10px;top:50%;transform:translateY(-50%);border-left:4px solid transparent;border-right:4px solid transparent;border-top:5px solid #333;pointer-events:none;}
.content-scroll{flex:1;overflow-y:auto;padding:4px 28px 40px;}
.content-scroll::-webkit-scrollbar{width:4px;}
.content-scroll::-webkit-scrollbar-track{background:transparent;}
.content-scroll::-webkit-scrollbar-thumb{background:#1a1a1a;border-radius:2px;}
.study-list{display:flex;flex-direction:column;gap:8px;padding-top:8px;}
.study-row{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:14px 16px;display:flex;align-items:center;gap:16px;transition:border-color .2s;animation:fadeUp .35s ease both;}
.study-row:hover{border-color:#282828;}
@keyframes fadeUp{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:translateY(0);}}
.study-thumb{width:64px;height:80px;border-radius:6px;background:#141414;border:1px solid #1e1e1e;overflow:hidden;flex-shrink:0;}
.study-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
.study-thumb-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;}
.study-thumb-ph svg{display:block;color:#1e1e1e;width:20px;height:20px;}
.study-info{flex:1;min-width:0;}
.study-title{font-size:13.5px;font-weight:700;color:#fff;margin-bottom:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer;transition:color .15s;}
.study-title:hover{color:var(--green);}
.study-meta-row{display:flex;align-items:center;gap:7px;margin-bottom:4px;flex-wrap:wrap;}
.study-status{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:2px 7px;border-radius:4px;}
.status-dot{width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;}
.study-status.published{color:var(--green);}
.study-status.draft{color:#F59E0B;}
.study-status.closed{color:#6B7280;}
.study-status.archived{color:#444;}
.study-pub-date{font-size:10.5px;color:#2a2a2a;}
.study-end-row{font-size:10.5px;color:#2a2a2a;margin-top:2px;}
.days-badge{color:#555;font-weight:600;}
.study-stat{flex-shrink:0;min-width:110px;}
.study-stat-label{font-size:10px;color:var(--muted);font-weight:500;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;}
.study-stat-val{font-size:22px;font-weight:900;letter-spacing:-0.03em;color:var(--green);line-height:1;margin-bottom:4px;transition:color .3s;}
.study-stat-delta{font-size:10.5px;font-weight:600;}
.study-stat-delta.up{color:var(--green);}
.study-stat-delta.down{color:var(--red);}
@keyframes statFlash{0%{color:#fff;}100%{color:var(--green);}}
.study-stat-val.flashing{animation:statFlash .6s ease;}
@keyframes compFlash{0%{color:#fff;}100%{color:#fff;}}
.study-completion-val.flashing{animation:compFlash .6s ease;}
.study-completion{flex-shrink:0;min-width:100px;}
.study-completion-label{font-size:10px;color:var(--muted);font-weight:500;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;}
.study-completion-val{font-size:22px;font-weight:900;letter-spacing:-0.03em;color:#fff;margin-bottom:6px;transition:color .3s;}
.rate-bar{height:3px;background:#1a1a1a;border-radius:2px;}
.rate-fill{height:100%;border-radius:2px;background:var(--green);transition:width .6s ease;}
.study-actions{display:flex;align-items:center;gap:6px;flex-shrink:0;}
.act-btn{height:30px;padding:0 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:background .15s,color .15s,opacity .15s;white-space:nowrap;text-decoration:none;}
.act-btn svg{display:block;width:12px;height:12px;flex-shrink:0;}
.act-btn.copy{background:#141414;border:1px solid #1e1e1e;color:#666;}
.act-btn.copy:hover{background:#1c1c1c;color:#fff;}
.act-btn.dl{background:#141414;border:1px solid #1e1e1e;color:#666;}
.act-btn.dl:hover{background:#1c1c1c;color:#fff;}
.act-btn.primary{background:var(--green);color:#fff;border:none;}
.act-btn.primary:hover{opacity:.85;}
.act-btn.icon-only{width:30px;padding:0;justify-content:center;background:#141414;border:1px solid #1e1e1e;color:#444;}
.act-btn.icon-only:hover{background:#1c1c1c;color:#888;}
.empty-state{background:var(--card);border:1px dashed #1e1e1e;border-radius:10px;padding:72px 20px;text-align:center;margin-top:8px;}
.empty-state svg{display:block;margin:0 auto 14px;color:#222;width:36px;height:36px;}
.empty-state h3{font-size:14px;font-weight:700;margin-bottom:7px;}
.empty-state p{font-size:12px;color:var(--muted);margin-bottom:22px;line-height:1.6;}
.btn-green-solid{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;background:var(--green);color:#fff;font-size:12px;font-weight:700;border-radius:7px;transition:opacity .15s,transform .15s;}
.btn-green-solid:hover{opacity:.88;transform:translateY(-1px);}
.pagination{display:flex;align-items:center;justify-content:space-between;padding:14px 0 0;flex-wrap:wrap;gap:8px;}
.page-info{font-size:11.5px;color:var(--muted);}
.page-btns{display:flex;align-items:center;gap:4px;}
.page-btn{width:30px;height:30px;border-radius:6px;background:#0e0e0e;border:1px solid #1a1a1a;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:#444;cursor:pointer;transition:background .15s,color .15s,border-color .15s;font-family:'Inter',sans-serif;text-decoration:none;}
.page-btn:hover{background:#141414;color:#aaa;border-color:#242424;}
.page-btn.active{background:var(--green);color:#fff;border-color:var(--green);}
.page-btn.disabled{opacity:.3;pointer-events:none;}
.per-wrap{display:flex;align-items:center;gap:6px;}
.per-label{font-size:11px;color:var(--muted);}
.per-select{background:#0a0a0a;border:1px solid #1a1a1a;border-radius:6px;padding:4px 8px;font-size:11.5px;color:#555;outline:none;font-family:'Inter',sans-serif;appearance:none;cursor:pointer;}
/* Context menu */
.ctx-menu{position:fixed;background:#111;border:1px solid #1e1e1e;border-radius:8px;padding:5px;z-index:9999;min-width:170px;box-shadow:0 8px 32px rgba(0,0,0,.9);opacity:0;pointer-events:none;transform:scale(.97) translateY(-4px);transition:opacity .15s,transform .15s;}
.ctx-menu.open{opacity:1;pointer-events:all;transform:scale(1) translateY(0);}
.ctx-item{display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:5px;font-size:12px;font-weight:500;color:#666;cursor:pointer;transition:background .12s,color .12s;white-space:nowrap;}
.ctx-item:hover{background:rgba(255,255,255,.05);color:#ccc;}
.ctx-item.danger{color:#555;}
.ctx-item.danger:hover{background:rgba(232,34,10,.08);color:var(--red);}
.ctx-item svg{display:block;width:13px;height:13px;flex-shrink:0;}
.ctx-divider{height:1px;background:#1e1e1e;margin:4px 0;}
@media(max-width:1280px){.vl-main{margin-left:72px;}.stats-strip{grid-template-columns:repeat(2,1fr);}}
@media(max-width:860px){.page-hd-bar,.stats-strip,.filter-bar,.content-scroll{padding-left:20px;padding-right:20px;}.study-stat,.study-completion{display:none;}}
@media(max-width:640px){.vl-main{margin-left:0;}.page-hd-bar,.stats-strip,.filter-bar,.content-scroll{padding-left:14px;padding-right:14px;}.stats-strip{grid-template-columns:1fr 1fr;}.filter-tabs{display:none;}.act-btn.copy,.act-btn.dl{display:none;}}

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
html.vl-light .sort-wrap::after     { border-top-color: #aaa; }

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

/* studies.php specific */
html.vl-light .page-hd-bar          { border-bottom-color: #e0e0e0; }
html.vl-light .page-hd-bar h1       { color: #111; }
html.vl-light .page-hd-bar p        { color: #888; }
html.vl-light .strip-val            { color: #111; }
html.vl-light .strip-sub            { color: #aaa; }
html.vl-light .study-row:hover      { border-color: #d0d0d0; }
html.vl-light .study-thumb          { background: #f0f0f0; border-color: #e0e0e0; }
html.vl-light .study-thumb-ph svg   { color: #ccc; }
html.vl-light .study-pub-date,
html.vl-light .study-end-row        { color: #aaa; }
html.vl-light .days-badge           { color: #888; }
html.vl-light .empty-state          { background: #fff; border-color: #e0e0e0; }
html.vl-light .empty-state svg      { color: #ccc; }
html.vl-light .empty-state p        { color: #888; }
</style>
</head>
<body>
<div class="vl-page">
<?php include __DIR__ . '/../components/sidebar.php'; ?>
<div class="vl-main">

<div class="page-hd-bar">
    <div><h1>Publish Experiments</h1><p>Manage and monitor your published survey experiments.</p></div>
    <a href="<?= BASE_URL ?>/researcher/create-study.php" class="btn-new-exp">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New Experiment
    </a>
</div>

<div class="stats-strip">
    <div class="strip-card"><div class="strip-label">Active Experiments</div><div class="strip-val"><?= $active_count ?></div><div class="strip-sub">Currently published</div></div>
    <div class="strip-card"><div class="strip-label">Total Responses</div><div class="strip-val" id="stripTotalResponses"><?= number_format($total_responses) ?></div><div class="strip-sub">Across all experiments</div></div>
    <div class="strip-card"><div class="strip-label">Drafts</div><div class="strip-val"><?= $draft_count ?></div><div class="strip-sub">Unpublished experiments</div></div>
    <div class="strip-card"><div class="strip-label">Closed Surveys</div><div class="strip-val"><?= $closed_count ?></div><div class="strip-sub">No longer accepting responses</div></div>
</div>

<div class="filter-bar">
    <div class="search-wrap">
        <input type="text" id="searchBox" value="<?= htmlspecialchars($search) ?>" placeholder="Search Experiment" autocomplete="off">
        <span class="search-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
    </div>
    <div class="filter-tabs">
        <?php
        $tabs       = ['all' => 'All', 'active' => 'Active', 'draft' => 'Draft', 'closed' => 'Closed', 'archived' => 'Archive'];
        $active_tab = ($filter === 'published') ? 'active' : $filter;
        foreach ($tabs as $val => $lbl): ?>
            <button class="filter-tab <?= $active_tab === $val ? 'active' : '' ?>" onclick="applyFilter('<?= $val ?>')"><?= $lbl ?></button>
        <?php endforeach; ?>
    </div>
    <div class="filter-spacer"></div>
    <div class="sort-wrap">
        <select class="sort-select" onchange="applySort(this.value)">
            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest First</option>
            <option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Oldest First</option>
        </select>
    </div>
</div>

<div class="content-scroll">
    <?php if (empty($studies)): ?>
        <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            <h3>No experiments found</h3>
            <p><?= $search ? 'No experiments match "' . htmlspecialchars($search) . '".' : 'Create your first A/B experiment to get started.' ?></p>
            <?php if (!$search): ?>
                <a href="<?= BASE_URL ?>/researcher/create-study.php" class="btn-green-solid">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" style="display:block"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Create Experiment
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="study-list">
            <?php foreach ($studies as $i => $s):
                $status_class = match($s['status']) { 'published' => 'published', 'draft' => 'draft', 'closed' => 'closed', default => 'archived' };
                $status_label = match($s['status']) { 'published' => 'Active', 'draft' => 'Draft', 'closed' => 'Closed', default => 'Archived' };
                $click_url = ($s['status'] === 'draft')
                    ? BASE_URL . '/researcher/create-study.php?id=' . (int)$s['id']
                    : BASE_URL . '/researcher/analytics.php?id='    . (int)$s['id'];
            ?>
            <div class="study-row" style="animation-delay:<?= $i * 0.04 ?>s" data-id="<?= (int)$s['id'] ?>">
                <div class="study-thumb">
                    <?php if (!empty($s['thumb'])): ?>
                        <img src="<?= BASE_URL . '/' . ltrim(htmlspecialchars($s['thumb']), '/') ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <div class="study-thumb-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
                    <?php endif; ?>
                </div>
                <div class="study-info">
                    <div class="study-title" onclick="window.location.href='<?= $click_url ?>'"><?= htmlspecialchars($s['title']) ?></div>
                    <div class="study-meta-row">
                        <span class="study-status <?= $status_class ?>"><span class="status-dot"></span><?= $status_label ?></span>
                    </div>
                    <div class="study-pub-date">Created on <?= date('M j, Y', strtotime($s['created_at'])) ?></div>
                    <?php if ($s['end_date_fmt'] !== '—'): ?>
                    <div class="study-end-row">
                        Ends <?= $s['end_date_fmt'] ?>
                        <?php if ($s['days_left']): ?>
                            <span class="days-badge">( <?= htmlspecialchars($s['days_left']) ?> )</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="study-stat">
                    <div class="study-stat-label">Responses</div>
                    <div class="study-stat-val"
                         data-stat-count="<?= (int)$s['id'] ?>"
                         data-current="<?= (int)$s['response_count'] ?>"><?= number_format((int)$s['response_count']) ?></div>
                    <div class="study-stat-delta <?= $s['delta_up'] ? 'up' : 'down' ?>"
                         data-stat-delta="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['delta_text']) ?></div>
                </div>
                <div class="study-completion">
                    <div class="study-completion-label">Completion</div>
                    <div class="study-completion-val"
                         data-stat-completion="<?= (int)$s['id'] ?>"><?= $s['completion_rate'] ?>%</div>
                    <div class="rate-bar">
                        <div class="rate-fill"
                             data-stat-bar="<?= (int)$s['id'] ?>"
                             style="width:<?= $s['completion_rate'] ?>%"></div>
                    </div>
                </div>

                <div class="study-actions">
                    <?php if ($s['status'] === 'published'): ?>
                    <button class="act-btn copy" onclick="copyLink('<?= htmlspecialchars($s['public_url'], ENT_QUOTES) ?>', this)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        Copy link
                    </button>
                    <?php endif; ?>
                    <button class="act-btn dl" onclick="exportCsv(<?= (int)$s['id'] ?>)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Download CSV
                    </button>
                    <?php if ($s['status'] === 'draft'): ?>
                        <a href="<?= BASE_URL ?>/researcher/create-study.php?id=<?= (int)$s['id'] ?>" class="act-btn primary">Continue Setup</a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/researcher/analytics.php?id=<?= (int)$s['id'] ?>" class="act-btn primary">View Analytics</a>
                    <?php endif; ?>
                    <button class="act-btn icon-only"
                            onclick="showCtx(event, <?= (int)$s['id'] ?>, '<?= $s['status'] ?>', '<?= htmlspecialchars($s['public_url'], ENT_QUOTES) ?>')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="5" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/><circle cx="12" cy="19" r="1.2" fill="currentColor"/></svg>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="pagination">
            <div class="page-info">
                Showing <?= number_format($offset + 1) ?> to <?= number_format(min($offset + $per_page, $total_count)) ?>
                of <?= number_format($total_count) ?> experiments
            </div>
            <div class="page-btns">
                <?php $base = '?filter='.urlencode($filter).'&sort='.urlencode($sort).'&q='.urlencode($search).'&per='.$per_page.'&page='; ?>
                <a href="<?= $base.max(1,$page-1) ?>" class="page-btn <?= $page<=1?'disabled':'' ?>">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
                </a>
                <?php
                $sp = max(1, $page-2);
                $ep = min($total_pages, $sp+4);
                $sp = max(1, $ep-4);
                for ($p = $sp; $p <= $ep; $p++): ?>
                    <a href="<?= $base.$p ?>" class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a href="<?= $base.min($total_pages,$page+1) ?>" class="page-btn <?= $page>=$total_pages?'disabled':'' ?>">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <div class="per-wrap">
                <span class="per-label">Rows per page</span>
                <select class="per-select" onchange="applyPerPage(this.value)">
                    <?php foreach([5,10,20] as $n): ?>
                        <option value="<?= $n ?>" <?= $per_page===$n?'selected':'' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    <?php endif; ?>
</div><!-- .content-scroll -->
</div><!-- .vl-main -->
</div><!-- .vl-page -->

<!-- Context menu OUTSIDE .vl-page -->
<div class="ctx-menu" id="ctxMenu">
    <div class="ctx-item" id="ctxEdit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        Edit Study
    </div>
    <div class="ctx-item" id="ctxAnalytics">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        View Analytics
    </div>
    <div class="ctx-item" id="ctxCopy">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
        Copy Link
    </div>
    <div class="ctx-item" id="ctxExport">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export CSV
    </div>
    <div class="ctx-item" id="ctxClose">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        Close Survey
    </div>
    <div class="ctx-item" id="ctxReopen">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 8 12 12 14 14"/><path d="M3.05 11a9 9 0 1 1 .5 4"/><polyline points="3 15 3.05 11 7 11"/></svg>
        Reopen Survey
    </div>
    <div class="ctx-divider"></div>
    <div class="ctx-item" id="ctxArchive">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
        <span id="ctxArchiveLabel">Archive</span>
    </div>
    <div class="ctx-item danger" id="ctxDelete">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
        Delete
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
window.VL = {
    baseUrl:  '<?= BASE_URL ?>',
    logoutUrl:'<?= BASE_URL ?>/auth/logout.php',
    csrf:     '<?= $csrf ?>'
};

// ── URL helpers ──────────────────────────────────────────────
function buildUrl(params) {
    const url = new URL(window.location.href);
    Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, String(v)));
    return url.toString();
}
function applyFilter(f)  { window.location.href = buildUrl({ filter: f, page: 1 }); }
function applySort(s)    { window.location.href = buildUrl({ sort: s,   page: 1 }); }
function applyPerPage(n) { window.location.href = buildUrl({ per: n,    page: 1 }); }

// Debounced search
let _st;
document.getElementById('searchBox').addEventListener('input', function () {
    clearTimeout(_st);
    const q = this.value;
    _st = setTimeout(() => window.location.href = buildUrl({ q, page: 1 }), 420);
});

// ── Utility ──────────────────────────────────────────────────
function copyLink(url, btn) {
    function onCopied() {
        if (!btn) return;
        const orig = btn.innerHTML;
        btn.textContent = 'Copied!';
        setTimeout(() => { btn.innerHTML = orig; }, 2000);
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(onCopied).catch(() => fallback());
    } else {
        fallback();
    }
    function fallback() {
        const t = document.createElement('textarea');
        t.value = url;
        t.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
        document.body.appendChild(t);
        t.focus(); t.select();
        try { document.execCommand('copy'); onCopied(); }
        catch(e) { Swal.fire({ title:'Copy failed', text:'Please copy the link manually:\n'+url, background:'#0e0e0e', color:'#fff' }); }
        document.body.removeChild(t);
    }
}

function exportCsv(id) {
    window.open(VL.baseUrl + '/api/export-csv.php?study_id=' + id, '_blank');
}

// ── Real-time stats poller ───────────────────────────────────
let _lastTotalResponses = <?= (int)$total_responses ?>;

async function pollStats() {
    try {
        const res  = await fetch(VL.baseUrl + '/api/get-study-stats.php', { cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.success) return;

        let newTotal = 0;

        Object.entries(data.studies).forEach(([id, s]) => {
            const countEl = document.querySelector('[data-stat-count="' + id + '"]');
            if (countEl) {
                const prev = parseInt(countEl.dataset.current, 10);
                if (s.response_count !== prev) {
                    countEl.dataset.current = s.response_count;
                    countEl.textContent     = s.response_count.toLocaleString();
                    countEl.classList.remove('flashing');
                    void countEl.offsetWidth;
                    countEl.classList.add('flashing');
                    setTimeout(() => countEl.classList.remove('flashing'), 700);
                }
            }

            const deltaEl = document.querySelector('[data-stat-delta="' + id + '"]');
            if (deltaEl) {
                deltaEl.textContent = s.delta_text;
                deltaEl.className   = 'study-stat-delta ' + (s.delta_up ? 'up' : 'down');
            }

            const compEl = document.querySelector('[data-stat-completion="' + id + '"]');
            if (compEl) compEl.textContent = s.completion_rate + '%';

            const barEl = document.querySelector('[data-stat-bar="' + id + '"]');
            if (barEl) barEl.style.width = s.completion_rate + '%';

            newTotal += s.response_count;
        });

        const stripEl = document.getElementById('stripTotalResponses');
        if (stripEl && newTotal !== _lastTotalResponses) {
            _lastTotalResponses = newTotal;
            stripEl.textContent = newTotal.toLocaleString();
        }

    } catch (e) {
        // Silent fail
    }
}

setTimeout(() => {
    pollStats();
    setInterval(pollStats, 10000);
}, 10000);

// ── Shared status updater ─────────────────────────────────────
async function updateStudyStatus(id, status, confirmOpts) {
    const conf = await Swal.fire({
        ...confirmOpts,
        showCancelButton: true,
        cancelButtonColor: '#1a1a1a',
        cancelButtonText: 'Cancel',
        background: '#0e0e0e',
        color: '#fff',
    });
    if (!conf.isConfirmed) return;
    try {
        const res  = await fetch(VL.baseUrl + '/api/update-study-status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ study_id: id, status, csrf_token: VL.csrf }),
        });
        const data = await res.json();
        if (data.success) {
            const url = new URL(window.location.href);
            url.searchParams.set('filter', 'all');
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        } else {
            Swal.fire({ title: 'Error', text: data.message || 'Failed to update status.', icon: 'error', background: '#0e0e0e', color: '#fff' });
        }
    } catch (e) {
        Swal.fire({ title: 'Network Error', text: 'Could not connect.', icon: 'error', background: '#0e0e0e', color: '#fff' });
    }
}

// ── Context menu ─────────────────────────────────────────────
const ctxMenu = document.getElementById('ctxMenu');
let _ctxId = 0, _ctxStatus = '', _ctxUrl = '';

function showCtx(e, id, status, url) {
    e.stopPropagation();
    if (ctxMenu.classList.contains('open') && _ctxId === id) {
        ctxMenu.classList.remove('open');
        return;
    }
    _ctxId     = id;
    _ctxStatus = status;
    _ctxUrl    = url;

    document.getElementById('ctxAnalytics').style.display =
        (status === 'published' || status === 'closed' || status === 'archived') ? 'flex' : 'none';
    document.getElementById('ctxCopy').style.display =
        status === 'published' ? 'flex' : 'none';
    document.getElementById('ctxClose').style.display =
        status === 'published' ? 'flex' : 'none';
    document.getElementById('ctxReopen').style.display =
        status === 'closed' ? 'flex' : 'none';
    document.getElementById('ctxArchiveLabel').textContent =
        status === 'archived' ? 'Unarchive' : 'Archive';

    const rect  = e.currentTarget.getBoundingClientRect();
    const menuW = 175, menuH = 320;
    let left = rect.right - menuW;
    let top  = rect.bottom + 5;
    if (left < 8)                              left = 8;
    if (left + menuW > window.innerWidth - 8)  left = window.innerWidth - menuW - 8;
    if (top  + menuH > window.innerHeight - 8) top  = rect.top - menuH - 5;

    ctxMenu.style.left   = left + 'px';
    ctxMenu.style.top    = top  + 'px';
    ctxMenu.style.right  = 'auto';
    ctxMenu.style.bottom = 'auto';
    ctxMenu.classList.add('open');
}

document.addEventListener('click', () => ctxMenu.classList.remove('open'));
document.addEventListener('keydown', e => { if (e.key === 'Escape') ctxMenu.classList.remove('open'); });

document.getElementById('ctxEdit').addEventListener('click', () => {
    window.location.href = VL.baseUrl + '/researcher/create-study.php?id=' + _ctxId;
});
document.getElementById('ctxAnalytics').addEventListener('click', () => {
    window.location.href = VL.baseUrl + '/researcher/analytics.php?id=' + _ctxId;
});
document.getElementById('ctxCopy').addEventListener('click', () => {
    copyLink(_ctxUrl, null);
    Swal.fire({ title: 'Copied!', text: 'Survey link copied to clipboard.', icon: 'success', timer: 1500, showConfirmButton: false, background: '#0e0e0e', color: '#fff' });
});
document.getElementById('ctxExport').addEventListener('click', () => {
    ctxMenu.classList.remove('open');
    exportCsv(_ctxId);
});
document.getElementById('ctxClose').addEventListener('click', () => {
    ctxMenu.classList.remove('open');
    updateStudyStatus(_ctxId, 'closed', {
        title: 'Close this survey?',
        text: 'Respondents will no longer be able to submit responses. You can still view analytics and reopen it later.',
        icon: 'warning',
        confirmButtonColor: '#6B7280',
        confirmButtonText: 'Yes, Close Survey',
    });
});
document.getElementById('ctxReopen').addEventListener('click', () => {
    ctxMenu.classList.remove('open');
    updateStudyStatus(_ctxId, 'published', {
        title: 'Reopen this survey?',
        text: 'Respondents will be able to submit responses again.',
        icon: 'question',
        confirmButtonColor: '#69B900',
        confirmButtonText: 'Yes, Reopen Survey',
    });
});
document.getElementById('ctxArchive').addEventListener('click', async () => {
    ctxMenu.classList.remove('open');
    const isArchived = _ctxStatus === 'archived';
    const newStatus  = isArchived ? 'published' : 'archived';
    const label      = isArchived ? 'Unarchive' : 'Archive';
    updateStudyStatus(_ctxId, newStatus, {
        title: label + ' this study?',
        text: isArchived
            ? 'This study will be restored and made live again.'
            : 'This study will be archived and hidden from respondents.',
        icon: 'warning',
        confirmButtonColor: '#69B900',
        confirmButtonText: 'Yes, ' + label.toLowerCase(),
    });
});
document.getElementById('ctxDelete').addEventListener('click', async () => {
    ctxMenu.classList.remove('open');
    const conf = await Swal.fire({
        title: 'Delete this study?',
        text: 'All ads and responses will be permanently removed. This cannot be undone.',
        icon: 'warning', showCancelButton: true,
        confirmButtonColor: '#E8220A', cancelButtonColor: '#1a1a1a',
        confirmButtonText: 'Yes, Delete', cancelButtonText: 'Cancel',
        background: '#0e0e0e', color: '#fff',
    });
    if (!conf.isConfirmed) return;
    try {
        const res  = await fetch(VL.baseUrl + '/api/delete-study.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ study_id: _ctxId, csrf_token: VL.csrf }),
        });
        const data = await res.json();
        if (data.success) {
            const row = document.querySelector('.study-row[data-id="' + _ctxId + '"]');
            if (row) {
                row.style.transition = 'opacity .3s,transform .3s';
                row.style.opacity    = '0';
                row.style.transform  = 'translateY(-4px)';
                setTimeout(() => row.remove(), 320);
            }
            Swal.fire({ title: 'Deleted!', icon: 'success', timer: 1500, showConfirmButton: false, background: '#0e0e0e', color: '#fff' });
        } else {
            Swal.fire({ title: 'Error', text: data.message || 'Failed.', icon: 'error', background: '#0e0e0e', color: '#fff' });
        }
    } catch (e) {
        Swal.fire({ title: 'Network Error', text: 'Could not connect.', icon: 'error', background: '#0e0e0e', color: '#fff' });
    }
});

// Logout confirm
document.querySelector('#vlLogoutBtn')?.addEventListener('click', function (e) {
    e.preventDefault();
    const href = this.href;
    Swal.fire({
        title: 'Log out?', text: 'You will be returned to the login page.',
        icon: 'warning', showCancelButton: true,
        confirmButtonColor: '#E8220A', cancelButtonColor: '#1a1a1a',
        confirmButtonText: 'Yes, log out', cancelButtonText: 'Cancel',
        background: '#0e0e0e', color: '#fff',
    }).then(r => { if (r.isConfirmed) window.location.href = href; });
});
</script>
</body>
</html>