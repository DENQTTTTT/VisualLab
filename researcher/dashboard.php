<?php
// ============================================================
// VISUALLAB — RESEARCHER DASHBOARD
// ============================================================
require_once __DIR__ . '/../includes/auth.php';
require_login();

$db      = get_db();
$user_id = current_user_id();

$range = (int)($_GET['range'] ?? 30);

function fmt_delta(int|float $curr, int|float $prev): array {
    if ($prev <= 0) return ['text' => $curr > 0 ? '+100%' : '—', 'dir' => $curr > 0 ? 'up' : 'flat'];
    $pct = round(($curr - $prev) / $prev * 100);
    return ['text' => ($pct >= 0 ? '+' : '') . $pct . '%', 'dir' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat')];
}

$stmt = $db->prepare("
    SELECT
        COUNT(*) AS total_studies,
        SUM(s.status = 'published') AS active_studies,
        COALESCE(SUM((SELECT COUNT(*) FROM respondents r WHERE r.study_id=s.id AND r.is_submitted=1)),0) AS total_responses
    FROM studies s WHERE s.user_id=?
");
$stmt->bind_param('i', $user_id); $stmt->execute();
$curr_stats = $stmt->get_result()->fetch_assoc(); $stmt->close();

$total_studies   = (int)($curr_stats['total_studies']   ?? 0);
$active_studies  = (int)($curr_stats['active_studies']  ?? 0);
$total_responses = (int)($curr_stats['total_responses'] ?? 0);

$stmt = $db->prepare("
    SELECT COALESCE(SUM(response_target), 0) AS total_target
    FROM studies
    WHERE user_id = ? AND status != 'draft' AND response_target > 0
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$total_target = (int)($stmt->get_result()->fetch_assoc()['total_target'] ?? 0);
$stmt->close();

$engagement_rate = $total_target > 0
    ? min(100, (int)round($total_responses / $total_target * 100))
    : 0;

$deltas = ['studies'=>['text'=>null,'dir'=>'flat'],'responses'=>['text'=>null,'dir'=>'flat'],'active'=>['text'=>null,'dir'=>'flat'],'engagement'=>['text'=>null,'dir'=>'flat']];

if ($range > 0) {
    $double = $range * 2;
    $stmt = $db->prepare("SELECT COUNT(*) AS c, SUM(status='published') AS a FROM studies WHERE user_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL ? DAY)");
    $stmt->bind_param('ii',$user_id,$range); $stmt->execute(); $w_curr=$stmt->get_result()->fetch_assoc(); $stmt->close();
    $stmt = $db->prepare("SELECT COUNT(*) AS c, SUM(status='published') AS a FROM studies WHERE user_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL ? DAY) AND created_at<DATE_SUB(NOW(),INTERVAL ? DAY)");
    $stmt->bind_param('iii',$user_id,$double,$range); $stmt->execute(); $w_prev=$stmt->get_result()->fetch_assoc(); $stmt->close();
    $stmt = $db->prepare("SELECT COUNT(*) AS c FROM respondents r INNER JOIN studies s ON s.id=r.study_id WHERE s.user_id=? AND r.is_submitted=1 AND r.submitted_at>=DATE_SUB(NOW(),INTERVAL ? DAY)");
    $stmt->bind_param('ii',$user_id,$range); $stmt->execute(); $rc=(int)($stmt->get_result()->fetch_assoc()['c']??0); $stmt->close();
    $stmt = $db->prepare("SELECT COUNT(*) AS c FROM respondents r INNER JOIN studies s ON s.id=r.study_id WHERE s.user_id=? AND r.is_submitted=1 AND r.submitted_at>=DATE_SUB(NOW(),INTERVAL ? DAY) AND r.submitted_at<DATE_SUB(NOW(),INTERVAL ? DAY)");
    $stmt->bind_param('iii',$user_id,$double,$range); $stmt->execute(); $rp=(int)($stmt->get_result()->fetch_assoc()['c']??0); $stmt->close();

    $stmt = $db->prepare("
        SELECT
            COALESCE(SUM(response_target), 0) AS pt,
            COALESCE((
                SELECT SUM(sub_count) FROM (
                    SELECT (SELECT COUNT(*) FROM respondents rr
                            WHERE rr.study_id = s2.id AND rr.is_submitted = 1
                            AND rr.submitted_at < DATE_SUB(NOW(), INTERVAL ? DAY)) AS sub_count
                    FROM studies s2
                    WHERE s2.user_id = ? AND s2.status != 'draft' AND s2.response_target > 0
                ) AS sub_totals
            ), 0) AS ps
        FROM studies s WHERE s.user_id = ? AND s.status != 'draft' AND s.response_target > 0
    ");
    $stmt->bind_param('iii', $range, $user_id, $user_id);
    $stmt->execute();
    $prev_eng_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $prev_target = (int)($prev_eng_row['pt'] ?? 0);
    $prev_subs   = (int)($prev_eng_row['ps'] ?? 0);
    $prev_eng    = $prev_target > 0 ? min(100, (int)round($prev_subs / $prev_target * 100)) : 0;

    $deltas['studies']    = fmt_delta((int)$w_curr['c'],(int)$w_prev['c']);
    $deltas['active']     = fmt_delta((int)$w_curr['a'],(int)$w_prev['a']);
    $deltas['responses']  = fmt_delta($rc,$rp);
    $deltas['engagement'] = fmt_delta($engagement_rate,$prev_eng);
}

$range_labels=[30=>'last month',7=>'last week',90=>'last 3 months',0=>''];
$delta_label=$range_labels[$range]??'last period';

$stmt = $db->prepare("
    SELECT s.id,s.title,s.status,s.survey_duration,s.response_target,s.created_at,
        (SELECT COUNT(*) FROM respondents r WHERE r.study_id=s.id AND r.is_submitted=1) AS response_count,
        (SELECT a.image_path FROM advertisements a WHERE a.study_id=s.id ORDER BY a.id ASC LIMIT 1) AS thumb
    FROM studies s WHERE s.user_id=? ORDER BY s.created_at DESC LIMIT 3
");
$stmt->bind_param('i',$user_id); $stmt->execute();
$recent=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();

foreach ($recent as &$exp) {
    $exp['days_left']='—';
    if (!empty($exp['survey_duration'])) {
        $dur=(int)preg_replace('/[^0-9]/','', $exp['survey_duration']);
        if ($dur>0) {
            $end=(new DateTime($exp['created_at']))->modify("+{$dur} days");
            $diff=(new DateTime())->diff($end);
            $exp['days_left']=$diff->invert?'Ended':$diff->days.' day'.($diff->days===1?'':'s').' left';
        }
    }
    $exp['engagement']=0;
    if ((int)$exp['response_target']>0)
        $exp['engagement']=min(100,round((int)$exp['response_count']/(int)$exp['response_target']*100));
}
unset($exp);

$active_page='dashboard';
$csrf = csrf_token();

function delta_html(array $d, string $label): string {
    if (!$d['text']||$d['text']==='—') return '<div class="stat-delta flat"><span class="d-val">—</span></div>';
    $dir=$d['dir']; $text=htmlspecialchars($d['text']);
    $au='<svg class="d-arrow" viewBox="0 0 10 10" fill="none"><polyline points="2,7 5,3 8,7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $ad='<svg class="d-arrow" viewBox="0 0 10 10" fill="none"><polyline points="2,3 5,7 8,3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $arrow=$dir==='up'?$au:($dir==='down'?$ad:'');
    $sub=$label?"<span class=\"d-sub\">from {$label}</span>":'';
    return "<div class=\"stat-delta {$dir}\">{$arrow}<span class=\"d-val\">{$text}</span>{$sub}</div>";
}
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
<title>Dashboard — VisuaLab</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root{--green:#69B900;--red:#E8220A;--bg:#000000;--card:#0e0e0e;--border:#1a1a1a;--muted:#444;--text:#ffffff;--vl-sidebar-w:260px;}
html,body{height:100%;font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);overflow:hidden;}
a{color:inherit;text-decoration:none;}
button{font-family:inherit;cursor:pointer;border:none;background:none;}
.vl-page{display:flex;height:100vh;overflow:hidden;}
.vl-main{margin-left:var(--vl-sidebar-w);flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden;min-width:0;}
.topbar{display:flex;align-items:center;gap:14px;padding:10px 24px;background:var(--bg);border-bottom:1px solid #141414;flex-shrink:0;height:52px;}
.search-wrap{position:relative;width:260px;flex-shrink:0;}
.search-wrap input{width:100%;background:#0a0a0a;border:1px solid #1c1c1c;border-radius:7px;padding:8px 36px 8px 13px;font-size:12.5px;color:#fff;outline:none;font-family:'Inter',sans-serif;transition:border-color 0.2s;}
.search-wrap input::placeholder{color:#2a2a2a;}
.search-wrap input:focus{border-color:#2c2c2c;}
.search-icon{position:absolute;right:11px;top:50%;transform:translateY(-50%);color:#2c2c2c;pointer-events:none;display:flex;align-items:center;}
.search-icon svg{display:block;width:13px;height:13px;}
.topbar-spacer{flex:1;}
.btn-create{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:34px;padding:0 16px;background:var(--green);color:#fff;font-size:12px;font-weight:700;border-radius:7px;white-space:nowrap;flex-shrink:0;transition:opacity 0.2s,transform 0.15s;letter-spacing:-0.01em;}
.btn-create:hover{opacity:0.88;transform:translateY(-1px);}
.btn-create svg{display:block;}
.page-hd-bar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 28px 16px;flex-shrink:0;position:relative;}
.page-hd-left h1{font-size:34px;font-weight:900;letter-spacing:-0.04em;line-height:1;margin-bottom:6px;text-transform:uppercase;}
.page-hd-left p{font-size:12px;color:var(--muted);line-height:1.5;}
.date-filter-wrap{position:relative;flex-shrink:0;z-index:9999;}
.date-filter-btn{display:flex;align-items:center;gap:8px;background:#0e0e0e;border:1px solid #1e1e1e;border-radius:7px;padding:8px 12px;font-size:12px;color:#555;cursor:pointer;font-family:'Inter',sans-serif;font-weight:500;transition:border-color 0.2s,color 0.2s;white-space:nowrap;user-select:none;min-width:140px;}
.date-filter-btn:hover{border-color:#282828;color:#aaa;}
.date-filter-btn.open{border-color:#2c2c2c;color:#fff;background:#141414;}
.date-filter-btn svg{display:block;flex-shrink:0;}
.date-filter-chevron{margin-left:auto;transition:transform 0.2s;color:#333;}
.date-filter-btn.open .date-filter-chevron{transform:rotate(180deg);}
.date-filter-dropdown{position:absolute;top:calc(100% + 6px);right:0;background:#111;border:1px solid #222;border-radius:8px;padding:6px;min-width:155px;z-index:99999;box-shadow:0 8px 32px rgba(0,0,0,0.95);opacity:0;transform:translateY(-6px) scale(0.97);pointer-events:none;transition:opacity 0.18s ease,transform 0.18s ease;}
.date-filter-dropdown.open{opacity:1;transform:translateY(0) scale(1);pointer-events:all;}
.date-opt{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:5px;font-size:12px;font-weight:500;color:#555;cursor:pointer;transition:background 0.15s,color 0.15s;user-select:none;}
.date-opt:hover{background:rgba(255,255,255,0.05);color:#bbb;}
.date-opt.selected{color:#fff;}
.date-opt::before{content:'';display:inline-block;width:6px;height:6px;border-radius:50%;flex-shrink:0;background:transparent;}
.date-opt.selected::before{background:var(--green);}
.content-scroll{flex:1;overflow-y:auto;padding:0 28px 60px;min-width:0;}
.content-scroll::-webkit-scrollbar{width:4px;}
.content-scroll::-webkit-scrollbar-thumb{background:#1a1a1a;border-radius:2px;}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:32px;}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:20px 22px 18px;min-width:0;transition:border-color 0.2s;}
.stat-card:hover{border-color:#242424;}
.stat-label{font-size:10px;color:var(--muted);font-weight:500;margin-bottom:10px;white-space:nowrap;text-transform:uppercase;letter-spacing:0.04em;}
.stat-value{font-size:38px;font-weight:900;letter-spacing:-0.05em;line-height:1;color:#fff;margin-bottom:10px;}
.stat-delta{display:flex;align-items:center;gap:4px;font-size:10.5px;font-weight:600;line-height:1;}
.d-arrow{display:block;width:10px;height:10px;flex-shrink:0;}
.stat-delta.flat .d-arrow{display:none;}
.stat-delta.up .d-val,.stat-delta.up .d-arrow{color:var(--green);}
.stat-delta.down .d-val,.stat-delta.down .d-arrow{color:var(--red);}
.stat-delta.flat .d-val{color:var(--muted);}
.d-sub{font-weight:400;color:var(--muted);margin-left:2px;}
.section-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;}
.section-title{font-size:13px;font-weight:600;color:#fff;}
.link-viewall{font-size:11.5px;font-weight:600;color:var(--green);opacity:0.75;transition:opacity 0.15s;}
.link-viewall:hover{opacity:1;}
.exp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;}
.exp-card{background:var(--card);border:1px solid var(--border);border-radius:10px;overflow:hidden;display:flex;flex-direction:column;transition:border-color 0.2s,transform 0.2s;}
.exp-card:hover{border-color:#282828;transform:translateY(-2px);}
.exp-thumb{position:relative;width:100%;aspect-ratio:16/9;background:#111;overflow:hidden;flex-shrink:0;}
.exp-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
.exp-thumb-ph{width:100%;height:100%;background:#111;display:flex;align-items:center;justify-content:center;}
.exp-thumb-ph svg{display:block;color:#222;width:26px;height:26px;}
.exp-pill{position:absolute;top:10px;right:10px;padding:3px 8px;border-radius:4px;font-size:9px;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;line-height:1.6;}
.exp-pill.live{background:var(--green);color:#fff;}
.exp-pill.draft{background:#F59E0B;color:#000;}
.exp-pill.closed{background:#1e1e1e;color:#555;}
.exp-body{padding:13px 15px 0;flex:1;}
.exp-title{font-size:12.5px;font-weight:700;color:#fff;margin-bottom:13px;line-height:1.35;overflow:hidden;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;}
.exp-meta{display:grid;grid-template-columns:repeat(3,1fr);padding-bottom:13px;}
.meta-val{font-size:15px;font-weight:700;color:#fff;line-height:1;}
.meta-key{font-size:9px;color:var(--muted);margin-top:3px;}
.exp-footer{border-top:1px solid #141414;padding:9px 13px;display:flex;gap:8px;align-items:center;}
.btn-card{flex:1;padding:7px 10px;border-radius:6px;font-size:11px;font-weight:600;text-align:center;display:block;font-family:'Inter',sans-serif;cursor:pointer;transition:opacity 0.15s,background 0.15s;}
.btn-card.analytics{background:#141414;border:1px solid #222;color:#888;}
.btn-card.analytics:hover{background:#1c1c1c;color:#fff;}
.btn-card.setup{background:#F59E0B;color:#000;border:none;}
.btn-card.setup:hover{opacity:0.86;}
.btn-card-icon{width:32px;height:32px;background:#141414;border:1px solid #222;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#444;flex-shrink:0;cursor:pointer;transition:background 0.15s,color 0.15s;}
.btn-card-icon:hover{background:#1c1c1c;color:#888;}
.btn-card-icon svg{display:block;width:13px;height:13px;}
.empty-state{background:var(--card);border:1px dashed #1e1e1e;border-radius:10px;padding:72px 20px;text-align:center;grid-column:1/-1;}
.empty-state svg{display:block;margin:0 auto 14px;color:#222;width:36px;height:36px;}
.empty-state h3{font-size:14px;font-weight:700;margin-bottom:7px;}
.empty-state p{font-size:12px;color:var(--muted);margin-bottom:22px;line-height:1.6;}
.btn-green{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 18px;background:var(--green);color:#fff;font-size:12px;font-weight:700;border-radius:7px;transition:opacity 0.15s,transform 0.15s;line-height:1;}
.btn-green svg{display:block;flex-shrink:0;}
.btn-green:hover{opacity:0.88;transform:translateY(-1px);}
.ctx-menu{position:fixed;background:#111;border:1px solid #1e1e1e;border-radius:8px;padding:5px;z-index:9999;min-width:165px;box-shadow:0 8px 32px rgba(0,0,0,.9);opacity:0;pointer-events:none;transform:scale(.97) translateY(-4px);transition:opacity .15s,transform .15s;}
.ctx-menu.open{opacity:1;pointer-events:all;transform:scale(1) translateY(0);}
.ctx-item{display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:5px;font-size:12px;font-weight:500;color:#666;cursor:pointer;transition:background .12s,color .12s;white-space:nowrap;}
.ctx-item:hover{background:rgba(255,255,255,.05);color:#ccc;}
.ctx-item.danger{color:#555;}
.ctx-item.danger:hover{background:rgba(232,34,10,.08);color:var(--red);}
.ctx-item svg{display:block;width:13px;height:13px;flex-shrink:0;}
.ctx-divider{height:1px;background:#1e1e1e;margin:4px 0;}
@keyframes fadeUp{from{opacity:0;transform:translateY(8px);}to{opacity:1;transform:translateY(0);}}
.vl-main{animation:fadeUp 0.4s ease 0.1s both;}
.stat-card:nth-child(1){animation:fadeUp 0.4s ease 0.20s both;}
.stat-card:nth-child(2){animation:fadeUp 0.4s ease 0.25s both;}
.stat-card:nth-child(3){animation:fadeUp 0.4s ease 0.30s both;}
.stat-card:nth-child(4){animation:fadeUp 0.4s ease 0.35s both;}
.exp-card:nth-child(1){animation:fadeUp 0.4s ease 0.40s both;}
.exp-card:nth-child(2){animation:fadeUp 0.4s ease 0.45s both;}
.exp-card:nth-child(3){animation:fadeUp 0.4s ease 0.50s both;}
@media(max-width:1280px){.vl-main{margin-left:72px;}.stats-row{grid-template-columns:repeat(2,1fr);}.exp-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:860px){.exp-grid{grid-template-columns:repeat(2,1fr);}.content-scroll{padding:0 20px 50px;}.page-hd-bar{padding:16px 20px 12px;}}
@media(max-width:640px){.vl-main{margin-left:0;}.stats-row{grid-template-columns:repeat(2,1fr);gap:8px;}.exp-grid{grid-template-columns:1fr;}.content-scroll{padding:0 14px 40px;}.page-hd-bar{padding:14px 14px 12px 50px;flex-wrap:wrap;}.page-hd-left h1{font-size:26px;}.topbar{padding:10px 14px 10px 50px;}.search-wrap{width:150px;}}

/* ══════════════════════════════════════════
   LIGHT MODE OVERRIDES
   ══════════════════════════════════════════ */
html.vl-light {
    --bg: #f5f5f5; --card: #ffffff; --border: #e0e0e0;
    --muted: #888; --text: #111;
}
html.vl-light body                  { background: #f5f5f5; color: #111; }
html.vl-light .vl-main              { background: #f5f5f5; }
html.vl-light .cs-topbar,
html.vl-light .page-hd,
html.vl-light .page-hd-bar,
html.vl-light .topbar,
html.vl-light .step-bar,
html.vl-light .filter-bar           { background: #f5f5f5; border-color: #e0e0e0; }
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
html.vl-light .studies-panel        { background: #f8f8f8; border-color: #e0e0e0; }
html.vl-light .results-panel,
html.vl-light .cs-body,
html.vl-light .analytics-body,
html.vl-light .content-scroll       { background: #f5f5f5; }
html.vl-light .study-item:hover,
html.vl-light .study-item.active    { background: #f0f0f0; border-color: #d0d0d0; }
html.vl-light .study-item.active .study-item-title { color: #111; }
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
html.vl-light .form-input,
html.vl-light .form-textarea,
html.vl-light .form-select,
html.vl-light .sort-select,
html.vl-light .per-select,
html.vl-light .pub-link-input,
html.vl-light .search-wrap input,
html.vl-light .study-search-wrap input,
html.vl-light .num-input-wrap       { background: #f0f0f0; border-color: #d8d8d8; color: #111; }
html.vl-light .search-wrap input::placeholder { color: #bbb; }
html.vl-light .btn-export,
html.vl-light .btn-card.analytics,
html.vl-light .act-btn.copy,
html.vl-light .act-btn.dl,
html.vl-light .act-btn.icon-only,
html.vl-light .chart-type-btn       { background: #f0f0f0; border-color: #d8d8d8; color: #666; }
html.vl-light .btn-export:hover,
html.vl-light .act-btn.copy:hover,
html.vl-light .act-btn.dl:hover,
html.vl-light .act-btn.icon-only:hover { background: #e8e8e8; color: #111; }
html.vl-light .btn-card-icon        { background: #f0f0f0; border-color: #e0e0e0; color: #aaa; }
html.vl-light .btn-card-icon:hover  { background: #e8e8e8; color: #555; }
html.vl-light .ctx-menu             { background: #fff; border-color: #e0e0e0; box-shadow: 0 8px 32px rgba(0,0,0,0.10); }
html.vl-light .ctx-item             { color: #888; }
html.vl-light .ctx-item:hover       { background: rgba(0,0,0,0.04); color: #333; }
html.vl-light .ctx-divider          { background: #e8e8e8; }
html.vl-light .stat-delta.flat .d-val { color: #888; }
html.vl-light .d-sub                { color: #888; }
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
html.vl-light .search-wrap input    { background: #f0f0f0; border-color: #d8d8d8; color: #111; }
html.vl-light .topbar               { border-bottom-color: #e0e0e0; }
html.vl-light .stat-card:hover      { border-color: #ccc; }
html.vl-light .exp-card:hover       { border-color: #ccc; }
html.vl-light .exp-pill.closed      { background: #e8e8e8; color: #888; }
html.vl-light .exp-pill.draft       { background: #F59E0B; color: #000; }
html.vl-light .section-title        { color: #111; }
html.vl-light .link-viewall         { opacity: 1; }
html.vl-light .btn-card.analytics   { background: #f0f0f0; border-color: #d8d8d8; color: #555; }
html.vl-light .btn-card.analytics:hover { background: #e8e8e8; color: #111; }
html.vl-light .date-filter-dropdown { background: #fff; border-color: #e0e0e0; }
html.vl-light .exp-footer           { border-top-color: #e8e8e8; }
html.vl-light .empty-state          { border-color: #d0d0d0; }
</style>
</head>
<body>
<div class="vl-page">
    <script>window.VL = { baseUrl:'<?= BASE_URL ?>', logoutUrl:'<?= BASE_URL ?>/auth/logout.php', csrf:'<?= $csrf ?>' };</script>
    <?php include __DIR__ . '/../components/sidebar.php'; ?>
    <div class="vl-main">
        <div class="topbar">
            <div class="search-wrap">
                <input type="text" id="searchInput" placeholder="Search experiments…" autocomplete="off">
                <span class="search-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
            </div>
            <div class="topbar-spacer"></div>
            <a href="<?= BASE_URL ?>/researcher/create-study.php" class="btn-create">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Create Experiment
            </a>
        </div>

        <div class="page-hd-bar">
            <div class="page-hd-left">
                <h1>Experiment Hub</h1>
                <p>Manage visual testing campaigns, analytics, and audience responses.</p>
            </div>
            <div class="date-filter-wrap">
                <div class="date-filter-btn" id="dateFilterBtn">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span id="dateFilterLabel">Last 30 days</span>
                    <svg class="date-filter-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </div>
                <div class="date-filter-dropdown" id="dateFilterDropdown">
                    <div class="date-opt <?= $range===30?'selected':'' ?>" data-value="30" data-label="Last 30 days">Last 30 days</div>
                    <div class="date-opt <?= $range===7 ?'selected':'' ?>"  data-value="7"  data-label="Last 7 days">Last 7 days</div>
                    <div class="date-opt <?= $range===90?'selected':'' ?>" data-value="90" data-label="Last 90 days">Last 90 days</div>
                    <div class="date-opt <?= $range===0 ?'selected':'' ?>"  data-value="0"  data-label="All time">All time</div>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <div class="stats-row">
                <div class="stat-card"><div class="stat-label">Total Experiments</div><div class="stat-value"><?= $total_studies ?></div><?= delta_html($deltas['studies'], $delta_label) ?></div>
                <div class="stat-card"><div class="stat-label">Responses</div><div class="stat-value"><?= number_format($total_responses) ?></div><?= delta_html($deltas['responses'], $delta_label) ?></div>
                <div class="stat-card"><div class="stat-label">Active Studies</div><div class="stat-value"><?= $active_studies ?></div><?= delta_html($deltas['active'], $delta_label) ?></div>
                <div class="stat-card"><div class="stat-label">Engagement Rate</div><div class="stat-value"><?= $engagement_rate ?>%</div><?= delta_html($deltas['engagement'], $delta_label) ?></div>
            </div>

            <div class="section-hd">
                <div class="section-title">Recent Experiments</div>
                <?php if (!empty($recent)): ?>
                    <a href="<?= BASE_URL ?>/researcher/studies.php" class="link-viewall">View all</a>
                <?php endif; ?>
            </div>

            <?php if (empty($recent)): ?>
                <div class="exp-grid">
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        <h3>No experiments yet</h3>
                        <p>Create your first A/B study to start<br>collecting audience responses.</p>
                        <a href="<?= BASE_URL ?>/researcher/create-study.php" class="btn-green">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" style="display:block"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Create Experiment
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="exp-grid" id="expGrid">
                    <?php foreach ($recent as $exp):
                        $pill_class = match($exp['status']){'published'=>'live','closed'=>'closed',default=>'draft'};
                        $pill_txt   = match($exp['status']){'published'=>'Active','closed'=>'Closed',default=>'Draft'};
                        $is_draft   = $exp['status'] === 'draft';
                        $btn_href   = $is_draft
                            ? BASE_URL.'/researcher/create-study.php?id='.(int)$exp['id']
                            : BASE_URL.'/researcher/analytics.php?id='.(int)$exp['id'];
                    ?>
                    <div class="exp-card"
                         data-title="<?= htmlspecialchars(strtolower($exp['title'])) ?>"
                         data-id="<?= (int)$exp['id'] ?>"
                         data-status="<?= htmlspecialchars($exp['status']) ?>">
                        <div class="exp-thumb">
                            <?php if (!empty($exp['thumb'])): ?>
                                <img src="<?= BASE_URL.'/'.ltrim(htmlspecialchars($exp['thumb']),'/') ?>" alt="<?= htmlspecialchars($exp['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="exp-thumb-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
                            <?php endif; ?>
                            <span class="exp-pill <?= $pill_class ?>"><?= $pill_txt ?></span>
                        </div>
                        <div class="exp-body">
                            <div class="exp-title"><?= htmlspecialchars($exp['title']) ?></div>
                            <div class="exp-meta">
                                <div><div class="meta-val"><?= (int)$exp['response_count'] ?></div><div class="meta-key">Responses</div></div>
                                <div><div class="meta-val"><?= $exp['engagement'] ?>%</div><div class="meta-key">Engagements</div></div>
                                <div><div class="meta-val" style="font-size:11px;letter-spacing:-0.01em"><?= htmlspecialchars($exp['days_left']) ?></div><div class="meta-key">Ends</div></div>
                            </div>
                        </div>
                        <div class="exp-footer">
                            <a href="<?= $btn_href ?>" class="btn-card <?= $is_draft?'setup':'analytics' ?>">
                                <?= $is_draft?'Continue Setup':'View Analytics' ?>
                            </a>
                            <button class="btn-card-icon" title="More options"
                                    onclick="showCtx(event, <?= (int)$exp['id'] ?>, '<?= htmlspecialchars($exp['status'], ENT_QUOTES) ?>')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <circle cx="12" cy="5"  r="1.2" fill="currentColor"/>
                                    <circle cx="12" cy="12" r="1.2" fill="currentColor"/>
                                    <circle cx="12" cy="19" r="1.2" fill="currentColor"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Context menu -->
<div class="ctx-menu" id="ctxMenu">
    <div class="ctx-item" id="ctxEdit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        Edit Experiment
    </div>
    <div class="ctx-item" id="ctxAnalytics">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        View Analytics
    </div>
    <div class="ctx-divider"></div>
    <div class="ctx-item danger" id="ctxDelete">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
        Delete
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= BASE_URL ?>/assets/js/dashboard.js"></script>
<script>
// ── Date filter dropdown ──────────────────────────────────
(function(){
    const btn  = document.getElementById('dateFilterBtn');
    const dd   = document.getElementById('dateFilterDropdown');
    const lbl  = document.getElementById('dateFilterLabel');
    const opts = dd?.querySelectorAll('.date-opt');
    if (!btn || !dd) return;
    const sel  = dd.querySelector('.date-opt.selected');
    if (sel) lbl.textContent = sel.dataset.label;
    const open  = () => { btn.classList.add('open');  dd.classList.add('open'); };
    const close = () => { btn.classList.remove('open'); dd.classList.remove('open'); };
    btn.addEventListener('click', e => { e.stopPropagation(); btn.classList.contains('open') ? close() : open(); });
    opts?.forEach(opt => {
        opt.addEventListener('click', () => {
            opts.forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            lbl.textContent = opt.dataset.label;
            close();
            const url = new URL(window.location.href);
            url.searchParams.set('range', opt.dataset.value);
            window.location.href = url.toString();
        });
    });
    document.addEventListener('click', e => { if (!btn.contains(e.target) && !dd.contains(e.target)) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
})();

// ── Search filter ─────────────────────────────────────────
document.getElementById('searchInput')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.exp-card').forEach(card => {
        const t = card.dataset.title || '';
        card.style.display = (!q || t.includes(q)) ? '' : 'none';
    });
});

// ── Context menu ──────────────────────────────────────────
const ctxMenu = document.getElementById('ctxMenu');
let _ctxId = 0, _ctxStatus = '';

function showCtx(e, id, status) {
    e.stopPropagation();
    if (ctxMenu.classList.contains('open') && _ctxId === id) {
        ctxMenu.classList.remove('open');
        return;
    }
    _ctxId     = id;
    _ctxStatus = status;

    document.getElementById('ctxAnalytics').style.display =
        (status === 'published' || status === 'closed' || status === 'archived') ? 'flex' : 'none';

    const rect  = e.currentTarget.getBoundingClientRect();
    const menuW = 170, menuH = 140;
    let left = rect.right - menuW;
    let top  = rect.bottom + 5;
    if (left < 8) left = 8;
    if (left + menuW > window.innerWidth - 8) left = window.innerWidth - menuW - 8;
    if (top + menuH > window.innerHeight - 8) top = rect.top - menuH - 5;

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
document.getElementById('ctxDelete').addEventListener('click', async () => {
    ctxMenu.classList.remove('open');
    const conf = await Swal.fire({
        title:'Delete this experiment?',
        text:'All ads and responses will be permanently removed. This cannot be undone.',
        icon:'warning', showCancelButton:true,
        confirmButtonColor:'#E8220A', cancelButtonColor:'#1a1a1a',
        confirmButtonText:'Yes, Delete', cancelButtonText:'Cancel',
        background:'#0e0e0e', color:'#fff',
    });
    if (!conf.isConfirmed) return;
    try {
        const res  = await fetch(VL.baseUrl + '/api/delete-study.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ study_id: _ctxId, csrf_token: VL.csrf })
        });
        const data = await res.json();
        if (data.success) {
            const card = document.querySelector('.exp-card[data-id="' + _ctxId + '"]');
            if (card) { card.style.transition='opacity .3s,transform .3s'; card.style.opacity='0'; card.style.transform='translateY(-4px)'; setTimeout(()=>card.remove(),320); }
            Swal.fire({ title:'Deleted!', icon:'success', timer:1500, showConfirmButton:false, background:'#0e0e0e', color:'#fff' });
        } else {
            Swal.fire({ title:'Error', text:data.message||'Failed.', icon:'error', background:'#0e0e0e', color:'#fff' });
        }
    } catch(e) {
        Swal.fire({ title:'Network Error', text:'Could not connect.', icon:'error', background:'#0e0e0e', color:'#fff' });
    }
});

// ── Logout ────────────────────────────────────────────────
document.querySelector('#vlLogoutBtn')?.addEventListener('click', function(e) {
    e.preventDefault();
    const href = this.href;
    Swal.fire({ title:'Log out?', text:'You will be returned to the login page.', icon:'warning', showCancelButton:true,
        confirmButtonColor:'#E8220A', cancelButtonColor:'#1a1a1a', confirmButtonText:'Yes, log out',
        cancelButtonText:'Cancel', background:'#0e0e0e', color:'#fff' })
    .then(r => { if (r.isConfirmed) window.location.href = href; });
});
</script>
</body>
</html>