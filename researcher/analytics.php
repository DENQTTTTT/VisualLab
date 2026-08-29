<?php
// ============================================================
// VISUALAB — ANALYTICS
// FIXES:
//  1. Draft studies NOT shown in left panel (only published/closed/archived)
//  2. Page load animations (fadeUp staggered)
//  3. Demographics (age, gender, income) shown prominently
//  4. Questions clickable with correct chart per question
//  5. Only study_id = ? questions shown
//  6. window.VL includes logoutUrl
//  7. AJAX study switching — no full page reload
// ============================================================
require_once __DIR__ . '/../includes/auth.php';
require_login();

$db      = get_db();
$user_id = current_user_id();

$study_id = (int)($_GET['id'] ?? 0);

// Only non-draft studies in left panel
$stmt = $db->prepare("
    SELECT s.id, s.title, s.status, s.created_at, s.survey_duration, s.response_target,
        (SELECT COUNT(*) FROM respondents r
         WHERE r.study_id = s.id AND r.is_submitted = 1) AS resp_count
    FROM studies s
    WHERE s.user_id = ? AND s.status != 'draft'
    ORDER BY s.created_at DESC
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$all_studies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if ($study_id === 0 && !empty($all_studies)) {
    $study_id = (int)$all_studies[0]['id'];
}

$study                   = null;
$ads                     = [];
$questions_data          = [];
$demo_data               = [];
$variant_counts          = [];
$total_variant_responses = 0;
$total_respondents       = 0;
$all_questions_responses = [];

if ($study_id > 0) {
    $stmt = $db->prepare("SELECT * FROM studies WHERE id = ? AND user_id = ? AND status != 'draft'");
    $stmt->bind_param('ii', $study_id, $user_id);
    $stmt->execute();
    $study = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($study) {
        // Ads
        $stmt = $db->prepare("SELECT * FROM advertisements WHERE study_id = ? ORDER BY design_label");
        $stmt->bind_param('i', $study_id);
        $stmt->execute();
        $ads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Variant response counts
        foreach ($ads as $ad) {
            $lbl  = $ad['design_label'];
            $stmt = $db->prepare("
                SELECT COUNT(*) AS c FROM responses rs
                INNER JOIN respondents rp ON rp.id = rs.respondent_id
                INNER JOIN questions q   ON q.id   = rs.question_id
                WHERE rp.study_id = ? AND rs.answer = ? AND rp.is_submitted = 1
                  AND q.question_type = 'variant_selection'
            ");
            $stmt->bind_param('is', $study_id, $lbl);
            $stmt->execute();
            $variant_counts[$lbl] = (int)$stmt->get_result()->fetch_assoc()['c'];
            $stmt->close();
        }
        $total_variant_responses = array_sum($variant_counts);

        $stmt = $db->prepare("
            SELECT q.id, q.section, q.question_text, q.question_type, q.order_index,
                (SELECT COUNT(DISTINCT rp.id)
                 FROM responses rs
                 INNER JOIN respondents rp ON rp.id = rs.respondent_id
                 WHERE rs.question_id = q.id AND rp.is_submitted = 1) AS resp_count
            FROM questions q
            WHERE q.study_id = ? AND q.is_enabled = 1
            ORDER BY q.section, q.order_index
        ");
        $stmt->bind_param('i', $study_id);
        $stmt->execute();
        $questions_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Per-question response data
        foreach ($questions_data as $q) {
            $qid  = $q['id'];
            $type = $q['question_type'];
            if ($type === 'variant_selection') {
                $counts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
                $stmt   = $db->prepare("
                    SELECT rs.answer, COUNT(*) as cnt
                    FROM responses rs
                    INNER JOIN respondents rp ON rp.id = rs.respondent_id
                    WHERE rs.question_id = ? AND rp.study_id = ? AND rp.is_submitted = 1
                    GROUP BY rs.answer
                ");
                $stmt->bind_param('ii', $qid, $study_id);
                $stmt->execute();
                foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                    if (isset($counts[$row['answer']])) $counts[$row['answer']] = (int)$row['cnt'];
                }
                $stmt->close();
                $all_questions_responses[$qid] = $counts;
            } elseif ($type === 'rating_scale') {
                $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                $stmt   = $db->prepare("
                    SELECT rs.answer, COUNT(*) as cnt
                    FROM responses rs
                    INNER JOIN respondents rp ON rp.id = rs.respondent_id
                    WHERE rs.question_id = ? AND rp.study_id = ? AND rp.is_submitted = 1
                    GROUP BY rs.answer
                ");
                $stmt->bind_param('ii', $qid, $study_id);
                $stmt->execute();
                foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                    $ans = (int)$row['answer'];
                    if ($ans >= 1 && $ans <= 5) $counts[$ans] = (int)$row['cnt'];
                }
                $stmt->close();
                $all_questions_responses[$qid] = $counts;
            }
        }

        // Total respondents
        $stmt = $db->prepare("SELECT COUNT(*) FROM respondents WHERE study_id = ? AND is_submitted = 1");
        $stmt->bind_param('i', $study_id);
        $stmt->execute();
        $stmt->bind_result($total_respondents);
        $stmt->fetch();
        $stmt->close();

        // Demographics
        $stmt = $db->prepare("SELECT age, gender, monthly_income FROM respondents WHERE study_id = ? AND is_submitted = 1");
        $stmt->bind_param('i', $study_id);
        $stmt->execute();
        $respondents_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $tr          = count($respondents_raw);
        $age_groups  = ['18-24' => 0, '25-34' => 0, '35-44' => 0, '45+' => 0];
        $genders     = ['Female' => 0, 'Male' => 0, 'Non-binary' => 0, 'Other' => 0];
        $generations = ['Gen Z' => 0, 'Gen Y' => 0, 'Gen X' => 0];
        $incomes     = [];

        foreach ($respondents_raw as $rr) {
            $age = (int)($rr['age'] ?? 0);
            if      ($age >= 18 && $age <= 24) $age_groups['18-24']++;
            elseif  ($age >= 25 && $age <= 34) $age_groups['25-34']++;
            elseif  ($age >= 35 && $age <= 44) $age_groups['35-44']++;
            elseif  ($age >= 45)               $age_groups['45+']++;
            if      ($age >= 10 && $age <= 26) $generations['Gen Z']++;
            elseif  ($age >= 27 && $age <= 42) $generations['Gen Y']++;
            elseif  ($age >= 43)               $generations['Gen X']++;
            $g = $rr['gender'] ?? '';
            if ($g === 'Male' || $g === 'Female' || $g === 'Non-binary') $genders[$g]++;
            elseif ($g !== '' && $g !== 'Prefer not to say') $genders['Other']++;
            $inc = $rr['monthly_income'] ?? '';
            if ($inc !== '' && $inc !== 'Prefer not to say') {
                $incomes[$inc] = ($incomes[$inc] ?? 0) + 1;
            }
        }
        $demo_data = compact('tr', 'age_groups', 'genders', 'generations', 'incomes');
    }
}

$active_page    = 'analytics';
$csrf           = csrf_token();
$variant_colors = ['A' => '#a855f7', 'B' => '#f97316', 'C' => '#3b82f6', 'D' => '#ec4899'];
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
<title>Analytics — VisuaLab</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root{
    --green:#69B900;--red:#E8220A;--bg:#000;--card:#0e0e0e;
    --border:#1a1a1a;--muted:#444;--text:#fff;
    --vl-sidebar-w:260px;
}
html,body{height:100%;font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);overflow:hidden;}
a{color:inherit;text-decoration:none;}
button{font-family:inherit;cursor:pointer;border:none;background:none;}
.vl-page{display:flex;height:100vh;overflow:hidden;}
.vl-main{margin-left:var(--vl-sidebar-w);flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden;min-width:0;}

@keyframes fadeUp{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}

.page-hd{padding:18px 28px 12px;flex-shrink:0;border-bottom:1px solid #141414;animation:fadeUp .35s ease both;}
.page-hd h1{font-size:18px;font-weight:900;letter-spacing:-0.02em;}
.page-hd p{font-size:11.5px;color:var(--muted);margin-top:3px;}
.analytics-body{flex:1;display:flex;overflow:hidden;}

/* LEFT PANEL */
.studies-panel{width:220px;flex-shrink:0;border-right:1px solid var(--border);display:flex;flex-direction:column;background:#050505;animation:fadeIn .4s ease both .1s;}
.studies-panel-hd{padding:14px 14px 10px;flex-shrink:0;}
.studies-panel-hd h3{font-size:12.5px;font-weight:700;color:#fff;margin-bottom:10px;}
.study-search-wrap{position:relative;}
.study-search-wrap input{width:100%;background:#0a0a0a;border:1px solid #1a1a1a;border-radius:6px;padding:7px 30px 7px 10px;font-size:11.5px;color:#fff;outline:none;font-family:'Inter',sans-serif;transition:border-color .2s;}
.study-search-wrap input::placeholder{color:#2a2a2a;}
.study-search-wrap input:focus{border-color:#2c2c2c;}
.study-search-icon{position:absolute;right:9px;top:50%;transform:translateY(-50%);color:#2a2a2a;pointer-events:none;}
.study-search-icon svg{display:block;width:12px;height:12px;}
.study-list-scroll{flex:1;overflow-y:auto;padding:8px 10px;}
.study-list-scroll::-webkit-scrollbar{width:3px;}
.study-list-scroll::-webkit-scrollbar-thumb{background:#1a1a1a;border-radius:2px;}
.study-item{padding:10px;border-radius:7px;cursor:pointer;margin-bottom:4px;transition:background .15s;border:1px solid transparent;animation:fadeUp .3s ease both;}
.study-item:hover{background:#0e0e0e;}
.study-item.active{background:#0e0e0e;border-color:#1a1a1a;}
.study-item-title{font-size:11.5px;font-weight:600;color:#888;line-height:1.35;margin-bottom:3px;}
.study-item.active .study-item-title{color:#fff;}
.study-item-meta{font-size:10px;color:#333;display:flex;flex-direction:column;gap:1px;}
.study-item-status{display:inline-flex;align-items:center;gap:3px;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;padding:1px 5px;border-radius:3px;margin-bottom:2px;}
.study-item-status.published{color:var(--green);}
.study-item-status.closed{color:#6B7280;}
.study-item-status.archived{color:#444;}
.study-item-status .sdot{width:4px;height:4px;border-radius:50%;background:currentColor;}

/* RIGHT PANEL */
.results-panel{flex:1;overflow-y:auto;padding:20px 24px 48px;min-width:0;}
.results-panel::-webkit-scrollbar{width:4px;}
.results-panel::-webkit-scrollbar-thumb{background:#1a1a1a;border-radius:2px;}

/* Loading state */
.panel-loading{display:flex;align-items:center;justify-content:center;height:100%;flex-direction:column;gap:12px;}
.panel-loading-spinner{width:28px;height:28px;border:2px solid #1a1a1a;border-top-color:#444;border-radius:50%;animation:spin .7s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}
.panel-loading-text{font-size:12px;color:#333;}

.results-topbar{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px;gap:12px;animation:fadeUp .35s ease both .15s;}
.results-title{font-size:18px;font-weight:900;letter-spacing:-0.02em;color:#fff;}
.btn-export{height:32px;padding:0 14px;background:#141414;border:1px solid #1e1e1e;color:#888;font-size:11.5px;font-weight:600;border-radius:6px;display:inline-flex;align-items:center;gap:6px;cursor:pointer;transition:background .15s,color .15s;flex-shrink:0;}
.btn-export svg{display:block;width:12px;height:12px;}
.btn-export:hover{background:#1c1c1c;color:#fff;}
.study-meta-row{display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--border);animation:fadeUp .35s ease both .2s;}
.meta-chip{display:flex;align-items:center;gap:7px;}
.meta-chip svg{display:block;width:13px;height:13px;color:#333;flex-shrink:0;}
.meta-chip-val{font-size:12px;font-weight:600;color:#ccc;}
.meta-chip-key{font-size:10px;color:var(--muted);margin-top:1px;}

/* CHART */
.chart-section{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:18px 20px;margin-bottom:16px;animation:fadeUp .35s ease both .25s;}
.chart-section-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;}
.chart-q-label{font-size:11px;color:var(--muted);margin-bottom:4px;}
.chart-q-text{font-size:13px;font-weight:600;color:#fff;}
.chart-type-btns{display:flex;gap:4px;}
.chart-type-btn{height:28px;padding:0 12px;border-radius:5px;background:#141414;border:1px solid #1e1e1e;font-size:11px;font-weight:600;color:#555;cursor:pointer;display:flex;align-items:center;gap:5px;transition:background .15s,color .15s,border-color .15s;font-family:'Inter',sans-serif;}
.chart-type-btn svg{display:block;width:12px;height:12px;}
.chart-type-btn:hover{background:#1c1c1c;color:#aaa;}
.chart-type-btn.active{background:rgba(105,185,0,.12);border-color:rgba(105,185,0,.2);color:var(--green);}
.chart-area{display:flex;gap:20px;align-items:flex-start;}
.chart-canvas-wrap{flex:1;min-height:200px;position:relative;}
.chart-canvas-wrap canvas{display:block;}
.chart-legend{flex-shrink:0;display:flex;flex-direction:column;gap:8px;min-width:140px;}
.legend-item{display:flex;align-items:center;gap:8px;}
.legend-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.legend-label{font-size:11px;color:#ccc;flex:1;}
.legend-count{font-size:10px;color:var(--muted);}
.total-response-row{border-top:1px solid var(--border);margin-top:12px;padding-top:12px;display:flex;justify-content:space-between;align-items:center;}
.total-resp-label{font-size:11px;color:var(--muted);}
.total-resp-val{font-size:15px;font-weight:700;color:#fff;}

/* QUESTIONS LIST */
.questions-section{background:var(--card);border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:16px;animation:fadeUp .35s ease both .3s;}
.questions-section-hd{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--border);}
.questions-section-hd h3{font-size:12.5px;font-weight:700;color:#fff;}
.q-list-inner{padding:0;}
.q-row{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #111;gap:12px;cursor:pointer;transition:background .15s,border-left-color .15s;border-left:3px solid transparent;}
.q-row:last-child{border-bottom:none;}
.q-row:hover{background:#0a0a0a;}
.q-row.active{background:#0a0a0a;border-left-color:var(--green);}
.q-row-num{font-size:10px;font-weight:700;color:#333;min-width:20px;}
.q-row-text{font-size:12px;color:#aaa;flex:1;}
.q-row-text.active-text{color:#fff;}
.q-row-count{font-size:11px;font-weight:600;color:#555;white-space:nowrap;flex-shrink:0;}
.btn-view-all{display:flex;align-items:center;justify-content:center;gap:6px;padding:10px;background:#0a0a0a;color:var(--green);font-size:11.5px;font-weight:600;cursor:pointer;border-top:1px solid var(--border);transition:background .15s;font-family:'Inter',sans-serif;width:100%;border:none;}
.btn-view-all:hover{background:#111;}
.btn-view-all svg{display:block;width:12px;height:12px;}
.empty-questions{padding:40px 20px;text-align:center;color:#444;font-size:12px;}

/* DEMOGRAPHICS */
.demo-header{font-size:13px;font-weight:700;color:#fff;margin-bottom:12px;display:flex;align-items:center;gap:8px;animation:fadeUp .35s ease both .35s;}
.demo-header svg{display:block;width:14px;height:14px;color:var(--green);}
.demo-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px;animation:fadeUp .35s ease both .4s;}
.demo-card{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:16px 18px;}
.demo-card-title{font-size:11.5px;font-weight:700;color:#fff;margin-bottom:14px;display:flex;align-items:center;gap:6px;}
.demo-card-title svg{display:block;width:13px;height:13px;color:var(--muted);}
.demo-rows{display:flex;flex-direction:column;gap:10px;}
.demo-row{display:flex;align-items:center;gap:8px;}
.demo-row-label{font-size:11px;color:var(--muted);width:90px;flex-shrink:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.demo-bar-wrap{flex:1;height:5px;background:#141414;border-radius:3px;}
.demo-bar-fill{height:100%;border-radius:3px;background:var(--green);transition:width .8s cubic-bezier(.16,1,.3,1);}
.demo-row-pct{font-size:11px;font-weight:700;color:#ccc;width:34px;text-align:right;flex-shrink:0;}
.demo-row-count{font-size:9px;color:var(--muted);width:24px;text-align:right;flex-shrink:0;}
.demo-row-label.income-label{font-size:10px;width:110px;}
.demo-empty{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:28px;text-align:center;color:#333;font-size:12px;animation:fadeUp .35s ease both .4s;}

/* NO STUDY */
.no-study{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;text-align:center;gap:12px;animation:fadeUp .35s ease both .2s;}
.no-study svg{display:block;color:#1e1e1e;width:48px;height:48px;}
.no-study h3{font-size:14px;font-weight:700;color:#333;}
.no-study p{font-size:12px;color:#222;}
.no-panel-studies{padding:20px 14px;text-align:center;}
.no-panel-studies p{font-size:11px;color:#2a2a2a;line-height:1.5;}
.no-panel-studies a{color:var(--green);font-weight:600;}

@media(max-width:1280px){.vl-main{margin-left:72px;}}
@media(max-width:1100px){.demo-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:900px){.studies-panel{display:none;}.demo-grid{grid-template-columns:1fr;}}
@media(max-width:640px){.vl-main{margin-left:0;}.results-panel{padding:16px 16px 40px;}.chart-area{flex-direction:column;}.chart-legend{min-width:unset;flex-direction:row;flex-wrap:wrap;}}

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

/* SweetAlert2 — always dark regardless of theme */
/* (no overrides needed — Swal ignores CSS variables) */
</style>
</head>
<body>
<div class="vl-page">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>
    <div class="vl-main">

        <div class="page-hd">
            <h1>Analytics</h1>
            <p>View and analyze survey results from your published studies.</p>
        </div>

        <div class="analytics-body">

            <!-- LEFT: Studies panel -->
            <div class="studies-panel">
                <div class="studies-panel-hd">
                    <h3>Your Studies</h3>
                    <div class="study-search-wrap">
                        <input type="text" id="studySearch" placeholder="Search studies…" autocomplete="off">
                        <span class="study-search-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                    </div>
                </div>
                <div class="study-list-scroll">
                    <?php if (empty($all_studies)): ?>
                        <div class="no-panel-studies">
                            <p>No published studies yet.<br><a href="<?= BASE_URL ?>/researcher/create-study.php">Create one →</a></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($all_studies as $i => $s):
                            $sc = match($s['status']) { 'published' => 'published', 'closed' => 'closed', default => 'archived' };
                            $sl = match($s['status']) { 'published' => 'Active', 'closed' => 'Closed', default => 'Archived' };
                            $dur_days = (int)preg_replace('/[^0-9]/', '', (string)($s['survey_duration'] ?? ''));
                            $end_date = $dur_days > 0
                                ? (new DateTime($s['created_at']))->modify("+{$dur_days} days")->format('M j, Y')
                                : '';
                        ?>
                        <div class="study-item <?= (int)$s['id'] === $study_id ? 'active' : '' ?>"
                             style="animation-delay:<?= $i * 0.04 ?>s"
                             data-id="<?= (int)$s['id'] ?>"
                             data-title="<?= htmlspecialchars($s['title']) ?>"
                             data-created="<?= htmlspecialchars($s['created_at']) ?>"
                             data-duration="<?= (int)$dur_days ?>"
                             data-target="<?= (int)($s['response_target'] ?? 300) ?>"
                             data-status="<?= $sc ?>"
                             data-statuslabel="<?= $sl ?>"
                             onclick="switchStudy(<?= (int)$s['id'] ?>, this)">
                            <div class="study-item-status <?= $sc ?>"><span class="sdot"></span><?= $sl ?></div>
                            <div class="study-item-title"><?= htmlspecialchars(truncate($s['title'], 34)) ?></div>
                            <div class="study-item-meta">
                                <span><?= format_date($s['created_at']) ?></span>
                                <span><?= number_format((int)$s['resp_count']) ?> responses</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT: Results panel -->
            <div class="results-panel" id="resultsPanel">
                <?php if (!$study): ?>
                    <div class="no-study">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z"/></svg>
                        <h3><?= empty($all_studies) ? 'No published studies' : 'Select a study' ?></h3>
                        <p><?= empty($all_studies) ? 'Publish an experiment first to view analytics.' : 'Choose a study from the left panel to view analytics.' ?></p>
                    </div>
                <?php else: ?>
                    <?php
                    $end_date_disp = '—';
                    if (!empty($study['survey_duration'])) {
                        $dur = (int)preg_replace('/[^0-9]/', '', (string)$study['survey_duration']);
                        if ($dur > 0) $end_date_disp = (new DateTime($study['created_at']))->modify("+{$dur} days")->format('M j, Y');
                    }
                    ?>
                    <div class="results-topbar">
                        <div><div class="results-title"><?= htmlspecialchars($study['title']) ?></div></div>
                        <button class="btn-export" onclick="exportCsv(<?= $study_id ?>)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Export Results
                        </button>
                    </div>

                    <div class="study-meta-row">
                        <?php foreach ([
                            ['Total Responses', number_format($total_respondents)],
                            ['Start Date',      format_date($study['created_at'])],
                            ['End Date',        $end_date_disp],
                            ['Variants',        count($ads)],
                        ] as $m): ?>
                        <div class="meta-chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <div><div class="meta-chip-val"><?= $m[1] ?></div><div class="meta-chip-key"><?= $m[0] ?></div></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="chart-section">
                        <div class="chart-section-hd">
                            <div>
                                <div class="chart-q-label" id="chartQLabel"><?= !empty($questions_data) ? 'Question 1 of ' . count($questions_data) : 'No questions yet' ?></div>
                                <div class="chart-q-text" id="chartQText"><?= !empty($questions_data) ? htmlspecialchars(truncate($questions_data[0]['question_text'], 100)) : 'No questions have been added to this study.' ?></div>
                            </div>
                            <div class="chart-type-btns">
                                <button class="chart-type-btn active" id="btnBar" onclick="setChartType('bar',this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/><line x1="2" y1="20" x2="22" y2="20"/></svg>
                                    Bar
                                </button>
                                <button class="chart-type-btn" id="btnPie" onclick="setChartType('pie',this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 118 2.83"/><path d="M22 12A10 10 0 0012 2v10z"/></svg>
                                    Pie
                                </button>
                                <button class="chart-type-btn" id="btnLine" onclick="setChartType('line',this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                    Line
                                </button>
                            </div>
                        </div>
                        <div class="chart-area">
                            <div class="chart-canvas-wrap"><canvas id="questionChart" height="220"></canvas></div>
                            <div class="chart-legend" id="chartLegend"></div>
                        </div>
                    </div>

                    <div class="questions-section">
                        <div class="questions-section-hd"><h3>All Questions</h3></div>
                        <div class="q-list-inner" id="qListInner">
                            <?php if (empty($questions_data)): ?>
                                <div class="empty-questions">No questions have been added to this study yet.</div>
                            <?php else: ?>
                                <?php foreach ($questions_data as $i => $q): ?>
                                <div class="q-row <?= $i === 0 ? 'active' : '' ?>"
                                     data-qid="<?= (int)$q['id'] ?>"
                                     data-type="<?= htmlspecialchars($q['question_type']) ?>"
                                     data-text="<?= htmlspecialchars($q['question_text']) ?>"
                                     data-num="<?= $i + 1 ?>"
                                     data-total="<?= count($questions_data) ?>"
                                     <?= $i >= 5 ? 'style="display:none"' : '' ?>>
                                    <span class="q-row-num"><?= $i + 1 ?></span>
                                    <span class="q-row-text <?= $i === 0 ? 'active-text' : '' ?>"><?= htmlspecialchars(truncate($q['question_text'], 80)) ?></span>
                                    <span class="q-row-count"><?= number_format((int)$q['resp_count']) ?> Responses</span>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php if (count($questions_data) > 5): ?>
                        <button class="btn-view-all" id="btnViewAll" onclick="toggleAllQ()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                            View All Questions
                        </button>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($demo_data)): ?>
                    <div class="demo-header">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                        Respondent Demographics
                        <?php if ($demo_data['tr'] > 0): ?>
                            <span style="font-size:11px;color:var(--muted);font-weight:400;">— <?= number_format($demo_data['tr']) ?> respondents</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($demo_data['tr'] === 0): ?>
                        <div class="demo-empty">No demographic data collected yet.</div>
                    <?php else: $tr = $demo_data['tr']; ?>
                    <div class="demo-grid">
                        <div class="demo-card">
                            <div class="demo-card-title">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                                Age Group
                            </div>
                            <div class="demo-rows">
                                <?php foreach ($demo_data['age_groups'] as $grp => $cnt):
                                    $pct = $tr > 0 ? round($cnt/$tr*100) : 0; ?>
                                <div class="demo-row">
                                    <span class="demo-row-label"><?= $grp ?></span>
                                    <div class="demo-bar-wrap"><div class="demo-bar-fill" style="width:<?= $pct ?>%"></div></div>
                                    <span class="demo-row-pct"><?= $pct ?>%</span>
                                    <span class="demo-row-count">(<?= $cnt ?>)</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="demo-card">
                            <div class="demo-card-title">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg>
                                Gender
                            </div>
                            <div class="demo-rows">
                                <?php
                                $genderColors = ['Female'=>'#ec4899','Male'=>'#3b82f6','Non-binary'=>'#a855f7','Other'=>'#6B7280'];
                                foreach ($demo_data['genders'] as $g => $cnt):
                                    $pct = $tr > 0 ? round($cnt/$tr*100) : 0;
                                    $col = $genderColors[$g] ?? '#69B900'; ?>
                                <div class="demo-row">
                                    <span class="demo-row-label"><?= htmlspecialchars($g) ?></span>
                                    <div class="demo-bar-wrap"><div class="demo-bar-fill" style="width:<?= $pct ?>%;background:<?= $col ?>"></div></div>
                                    <span class="demo-row-pct"><?= $pct ?>%</span>
                                    <span class="demo-row-count">(<?= $cnt ?>)</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="demo-card">
                            <div class="demo-card-title">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                                Monthly Income
                            </div>
                            <div class="demo-rows">
                                <?php
                                $incomeOrder  = ['₱5,000 and below','₱5,001 – ₱10,000','₱10,001 – ₱15,000','₱15,001 – ₱20,000','₱20,001 and above'];
                                $incomeColors = ['#69B900','#84cc16','#a3e635','#bef264','#d9f99d'];
                                $incShown = 0;
                                foreach ($incomeOrder as $idx => $inc):
                                    if (!isset($demo_data['incomes'][$inc])) continue;
                                    $cnt = $demo_data['incomes'][$inc];
                                    $pct = $tr > 0 ? round($cnt/$tr*100) : 0;
                                    $col = $incomeColors[$idx] ?? '#69B900'; ?>
                                <div class="demo-row">
                                    <span class="demo-row-label income-label" title="<?= htmlspecialchars($inc) ?>"><?= htmlspecialchars(mb_strimwidth($inc, 0, 20, '…')) ?></span>
                                    <div class="demo-bar-wrap"><div class="demo-bar-fill" style="width:<?= $pct ?>%;background:<?= $col ?>"></div></div>
                                    <span class="demo-row-pct"><?= $pct ?>%</span>
                                    <span class="demo-row-count">(<?= $cnt ?>)</span>
                                </div>
                                <?php $incShown++; endforeach; ?>
                                <?php if ($incShown === 0): ?><div style="font-size:11px;color:#333;">No income data collected.</div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; endif; ?>

                <?php endif; ?>
            </div><!-- /#resultsPanel -->
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
window.VL = {
    baseUrl:   '<?= BASE_URL ?>',
    logoutUrl: '<?= BASE_URL ?>/auth/logout.php',
    csrf:      '<?= $csrf ?>'
};

// ── Initial data from PHP ────────────────────────────────────
let VLQuestionData = <?= json_encode($all_questions_responses) ?>;
let questionsData  = <?= json_encode($questions_data) ?>;

const variantColors = { A:'#a855f7', B:'#f97316', C:'#3b82f6', D:'#ec4899' };
const ratingColor   = '#69B900';

let currentChart     = null;
let currentChartType = 'bar';
let currentQIndex    = 0;

// ── Chart helpers ────────────────────────────────────────────
function getCtx() {
    const canvas = document.getElementById('questionChart');
    return canvas ? canvas.getContext('2d') : null;
}

function buildChart(questionId, questionType) {
    const ctx = getCtx();
    if (!ctx) return;
    if (currentChart) { currentChart.destroy(); currentChart = null; }

    const responseData = VLQuestionData[questionId] || {};
    let labels = [], counts = [], colors = [], total = 0;

    if (questionType === 'variant_selection') {
        ['A','B','C','D'].forEach(v => {
            const c = responseData[v] || 0;
            labels.push('Variant ' + v); counts.push(c); colors.push(variantColors[v]); total += c;
        });
    } else {
        for (let i = 1; i <= 5; i++) {
            const c = responseData[i] || 0;
            labels.push(i + ' Star' + (i !== 1 ? 's' : '')); counts.push(c); colors.push(ratingColor); total += c;
        }
    }

    const baseOpts = {
        responsive:true, maintainAspectRatio:false,
        animation:{ duration:500, easing:'easeOutQuart' },
        plugins:{
            legend:{display:false},
            tooltip:{backgroundColor:'#111',borderColor:'#222',borderWidth:1,titleColor:'#fff',bodyColor:'#888',
                callbacks:{label:c=>' '+c.raw+' responses'}}
        }
    };
const scales = {
    x:{grid:{display:false},ticks:{color:'#444',font:{family:'Inter',size:11}}},
    y:{grid:{display:false},ticks:{color:'#444',font:{family:'Inter',size:11}},beginAtZero:true}
};

    if (currentChartType === 'bar') {
        currentChart = new Chart(ctx,{type:'bar',data:{labels,datasets:[{data:counts,backgroundColor:colors,borderRadius:6,borderSkipped:false}]},options:{...baseOpts,scales}});
    } else if (currentChartType === 'pie') {
        currentChart = new Chart(ctx,{type:'doughnut',data:{labels,datasets:[{data:counts,backgroundColor:colors,borderWidth:0,hoverOffset:6}]},options:{...baseOpts,cutout:'60%'}});
    } else {
        currentChart = new Chart(ctx,{type:'line',data:{labels,datasets:[{data:counts,borderColor:colors[0]||'#69B900',backgroundColor:'rgba(105,185,0,.08)',pointBackgroundColor:colors,pointRadius:5,tension:.3,fill:true}]},options:{...baseOpts,scales}});
    }

    const legend = document.getElementById('chartLegend');
    if (legend) {
        legend.innerHTML = labels.map((lbl,i) => {
            const pct = total > 0 ? Math.round(counts[i]/total*100) : 0;
            return '<div class="legend-item"><div class="legend-dot" style="background:'+colors[i]+'"></div>'
                +'<div><div class="legend-label">'+lbl+'</div>'
                +'<div class="legend-count">'+pct+'% ('+counts[i].toLocaleString()+')</div></div></div>';
        }).join('') + '<div class="total-response-row"><span class="total-resp-label">Total Responses</span><span class="total-resp-val">'+total.toLocaleString()+'</span></div>';
    }
}

function loadQuestion(qid, qtype, qtext, qnum, qtotal) {
    const ql = document.getElementById('chartQLabel');
    const qt = document.getElementById('chartQText');
    if (ql) ql.textContent = 'Question ' + qnum + ' of ' + qtotal;
    if (qt) qt.textContent  = qtext;
    buildChart(qid, qtype);
}

function setChartType(type, btn) {
    currentChartType = type;
    document.querySelectorAll('.chart-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    if (questionsData.length > 0) {
        const q = questionsData[currentQIndex];
        buildChart(q.id, q.question_type);
    }
}

function initQuestionRows() {
    document.querySelectorAll('.q-row[data-qid]').forEach((row, idx) => {
        row.addEventListener('click', () => {
            document.querySelectorAll('.q-row').forEach(r => {
                r.classList.remove('active');
                const t = r.querySelector('.q-row-text');
                if (t) t.classList.remove('active-text');
            });
            row.classList.add('active');
            const txt = row.querySelector('.q-row-text');
            if (txt) txt.classList.add('active-text');
            currentQIndex = idx;
            loadQuestion(parseInt(row.dataset.qid), row.dataset.type, row.dataset.text, parseInt(row.dataset.num), parseInt(row.dataset.total));
        });
    });
}

let qExpanded = false;
function toggleAllQ() {
    qExpanded = !qExpanded;
    const btn = document.getElementById('btnViewAll');
    document.querySelectorAll('.q-row[data-qid]').forEach((row, i) => {
        if (i >= 5) row.style.display = qExpanded ? 'flex' : 'none';
    });
    if (btn) btn.innerHTML = qExpanded
        ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;width:12px;height:12px"><polyline points="18 15 12 9 6 15"/></svg> Show Less'
        : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;width:12px;height:12px"><polyline points="6 9 12 15 18 9"/></svg> View All Questions';
}

// ── AJAX study switching ─────────────────────────────────────
async function switchStudy(studyId, el) {
    // 1. Update active state immediately
    document.querySelectorAll('.study-item').forEach(i => i.classList.remove('active'));
    el.classList.add('active');

    // 2. Reset chart state
    if (currentChart) { currentChart.destroy(); currentChart = null; }
    currentQIndex    = 0;
    currentChartType = 'bar';
    qExpanded        = false;

    // 3. Show loading spinner
    const panel = document.getElementById('resultsPanel');
    panel.innerHTML = '<div class="panel-loading"><div class="panel-loading-spinner"></div><div class="panel-loading-text">Loading…</div></div>';

    // 4. Fetch data from get-responses.php
    let data;
    try {
        const res = await fetch(VL.baseUrl + '/api/get-responses.php?study_id=' + studyId);
        data = await res.json();
    } catch (e) {
        panel.innerHTML = '<div class="no-study"><h3 style="color:#555">Error loading data</h3><p>Could not connect to server.</p></div>';
        return;
    }
    if (!data.success) {
        panel.innerHTML = '<div class="no-study"><h3 style="color:#555">Error</h3><p>' + (data.message || 'Failed to load study.') + '</p></div>';
        return;
    }

    // 5. Pull meta from data attributes
    const title    = el.dataset.title    || '';
    const created  = el.dataset.created  || '';
    const durDays  = parseInt(el.dataset.duration) || 0;
    const target   = parseInt(el.dataset.target)   || 300;

    // Compute end date
    let endDateStr = '—';
    if (durDays > 0 && created) {
        const d = new Date(created);
        d.setDate(d.getDate() + durDays);
        endDateStr = d.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' });
    }

    // Format start date
    const startDateStr = created
        ? new Date(created).toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' })
        : '—';

    // 6. Update global JS data for chart functions
    VLQuestionData = {};
    questionsData  = data.questions || [];
    questionsData.forEach(q => {
        VLQuestionData[q.id] = q.distribution || {};
    });

    // 7. Build demographics HTML
    const demo     = data.demographics || {};
    const tr       = data.total || 0;
    const demoHTML = buildDemoHTML(demo, tr);

    // 8. Build questions list HTML
    const qHTML = buildQuestionsHTML(questionsData);

    // 9. Render full right panel
    panel.innerHTML = `
        <div class="results-topbar">
            <div><div class="results-title">${escH(title)}</div></div>
            <button class="btn-export" onclick="exportCsv(${studyId})">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export Results
            </button>
        </div>
        <div class="study-meta-row">
            ${metaChip(data.total.toLocaleString(), 'Total Responses')}
            ${metaChip(startDateStr, 'Start Date')}
            ${metaChip(endDateStr, 'End Date')}
            ${metaChip(Object.values(data.variant_counts||{}).filter(v=>v>0).length || '—', 'Variants')}
        </div>
        <div class="chart-section">
            <div class="chart-section-hd">
                <div>
                    <div class="chart-q-label" id="chartQLabel">${questionsData.length > 0 ? 'Question 1 of ' + questionsData.length : 'No questions yet'}</div>
                    <div class="chart-q-text" id="chartQText">${questionsData.length > 0 ? escH(trunc(questionsData[0].question_text, 100)) : 'No questions have been added to this study.'}</div>
                </div>
                <div class="chart-type-btns">
                    <button class="chart-type-btn active" id="btnBar" onclick="setChartType('bar',this)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/><line x1="2" y1="20" x2="22" y2="20"/></svg>
                        Bar
                    </button>
                    <button class="chart-type-btn" id="btnPie" onclick="setChartType('pie',this)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 118 2.83"/><path d="M22 12A10 10 0 0012 2v10z"/></svg>
                        Pie
                    </button>
                    <button class="chart-type-btn" id="btnLine" onclick="setChartType('line',this)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        Line
                    </button>
                </div>
            </div>
            <div class="chart-area">
                <div class="chart-canvas-wrap"><canvas id="questionChart" height="220"></canvas></div>
                <div class="chart-legend" id="chartLegend"></div>
            </div>
        </div>
        <div class="questions-section">
            <div class="questions-section-hd"><h3>All Questions</h3></div>
            <div class="q-list-inner" id="qListInner">${qHTML}</div>
            ${questionsData.length > 5 ? `<button class="btn-view-all" id="btnViewAll" onclick="toggleAllQ()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                View All Questions</button>` : ''}
        </div>
        ${demoHTML}
    `;

    // 10. Wire up question rows and render first chart
    initQuestionRows();
    if (questionsData.length > 0) {
        const q = questionsData[0];
        loadQuestion(q.id, q.question_type, q.question_text, 1, questionsData.length);
    }

    // Update browser URL without reload
    history.replaceState(null, '', '?id=' + studyId);
        _currentPollStudyId = studyId;
}

// ── Render helpers ───────────────────────────────────────────
function escH(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

function trunc(str, len) {
    return str && str.length > len ? str.substring(0, len) + '…' : (str || '');
}

function metaChip(val, key) {
    return `<div class="meta-chip">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <div><div class="meta-chip-val">${escH(String(val))}</div><div class="meta-chip-key">${escH(key)}</div></div>
    </div>`;
}

function buildQuestionsHTML(qs) {
    if (!qs || qs.length === 0) return '<div class="empty-questions">No questions have been added to this study yet.</div>';
    return qs.map((q, i) => `
        <div class="q-row ${i === 0 ? 'active' : ''}"
             data-qid="${q.id}"
             data-type="${escH(q.question_type)}"
             data-text="${escH(q.question_text)}"
             data-num="${i + 1}"
             data-total="${qs.length}"
             ${i >= 5 ? 'style="display:none"' : ''}>
            <span class="q-row-num">${i + 1}</span>
            <span class="q-row-text ${i === 0 ? 'active-text' : ''}">${escH(trunc(q.question_text, 80))}</span>
            <span class="q-row-count">${(q.response_count || 0).toLocaleString()} Responses</span>
        </div>
    `).join('');
}

function buildDemoHTML(demo, tr) {
    if (!tr || tr === 0) return '<div class="demo-empty">No demographic data collected yet.</div>';

    const ageCols     = demo.age_groups  || {};
    const genderCols  = demo.genders     || {};
    const incomeCols  = demo.incomes     || {};

    const genderColors  = { Female:'#ec4899', Male:'#3b82f6', 'Non-binary':'#a855f7', Other:'#6B7280', 'Prefer not to say':'#444' };
    const incomeOrder   = ['₱5,000 and below','₱5,001 – ₱10,000','₱10,001 – ₱15,000','₱15,001 – ₱20,000','₱20,001 and above'];
    const incomeColors  = ['#69B900','#84cc16','#a3e635','#bef264','#d9f99d'];

    function demoRow(label, cnt, color, isIncome) {
        const pct = tr > 0 ? Math.round(cnt / tr * 100) : 0;
        const labelClass = isIncome ? 'demo-row-label income-label' : 'demo-row-label';
        const displayLabel = isIncome && label.length > 20 ? label.substring(0, 19) + '…' : label;
        return `<div class="demo-row">
            <span class="${labelClass}" title="${escH(label)}">${escH(displayLabel)}</span>
            <div class="demo-bar-wrap"><div class="demo-bar-fill" style="width:${pct}%;background:${color}"></div></div>
            <span class="demo-row-pct">${pct}%</span>
            <span class="demo-row-count">(${cnt})</span>
        </div>`;
    }

    const ageRows = Object.entries(ageCols).map(([g, c]) => demoRow(g, c, '#69B900', false)).join('');

    const genderRows = Object.entries(genderCols)
        .filter(([g]) => g !== 'Prefer not to say')
        .map(([g, c]) => demoRow(g, c, genderColors[g] || '#69B900', false)).join('');

    const incomeRows = incomeOrder
        .filter(inc => incomeCols[inc] !== undefined && incomeCols[inc] > 0)
        .map((inc, idx) => demoRow(inc, incomeCols[inc], incomeColors[idx] || '#69B900', true)).join('');

    return `
        <div class="demo-header">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
            Respondent Demographics
            <span style="font-size:11px;color:var(--muted);font-weight:400;">— ${tr.toLocaleString()} respondents</span>
        </div>
        <div class="demo-grid">
            <div class="demo-card">
                <div class="demo-card-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    Age Group
                </div>
                <div class="demo-rows">${ageRows || '<div style="font-size:11px;color:#333;">No data.</div>'}</div>
            </div>
            <div class="demo-card">
                <div class="demo-card-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg>
                    Gender
                </div>
                <div class="demo-rows">${genderRows || '<div style="font-size:11px;color:#333;">No data.</div>'}</div>
            </div>
            <div class="demo-card">
                <div class="demo-card-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                    Monthly Income
                </div>
                <div class="demo-rows">${incomeRows || '<div style="font-size:11px;color:#333;">No income data collected.</div>'}</div>
            </div>
        </div>
    `;
}

// ── Misc ─────────────────────────────────────────────────────
document.getElementById('studySearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.study-item').forEach(item => {
        const t = item.querySelector('.study-item-title')?.textContent.toLowerCase() || '';
        item.style.display = (!q || t.includes(q)) ? '' : 'none';
    });
});

function exportCsv(id) {
    window.open(VL.baseUrl + '/api/export-csv.php?study_id=' + id, '_blank');
}

document.querySelector('#vlLogoutBtn')?.addEventListener('click', function(e) {
    e.preventDefault();
    const href = this.href;
    Swal.fire({ title:'Log out?', text:'You will be returned to the login page.', icon:'warning', showCancelButton:true,
        confirmButtonColor:'#E8220A', cancelButtonColor:'#1a1a1a', confirmButtonText:'Yes, log out', cancelButtonText:'Cancel',
        background:'#0e0e0e', color:'#fff' }).then(r => { if (r.isConfirmed) window.location.href = href; });
});

// ── Init on page load ────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initQuestionRows();
    if (questionsData.length > 0) {
        const q = questionsData[0];
        loadQuestion(q.id, q.question_type, q.question_text, 1, questionsData.length);
    }
    startAnalyticsPoller();
});

// ── Real-time analytics poller ───────────────────────────────
let _currentPollStudyId = <?= $study_id > 0 ? $study_id : 0 ?>;

function startAnalyticsPoller() {
    if (!_currentPollStudyId) return;
    setTimeout(function poll() {
        pollAnalytics(_currentPollStudyId);
        setTimeout(poll, 10000);
    }, 10000);
}

async function pollAnalytics(studyId) {
    if (!studyId) return;
    try {
        const res  = await fetch(VL.baseUrl + '/api/get-responses.php?study_id=' + studyId, { cache: 'no-store' });
        const data = await res.json();
        if (!data.success) return;

        // Update total responses in meta chip
        const totalChip = document.querySelector('.meta-chip-val');
        if (totalChip) totalChip.textContent = data.total.toLocaleString();

        // Update left panel response count for active study
        const activeItem = document.querySelector('.study-item.active .study-item-meta span:last-child');
        if (activeItem) activeItem.textContent = data.total.toLocaleString() + ' responses';

        // Update question response counts in the list
        (data.questions || []).forEach(q => {
            const row = document.querySelector('.q-row[data-qid="' + q.id + '"] .q-row-count');
            if (row) row.textContent = q.response_count.toLocaleString() + ' Responses';
        });

        // Update VLQuestionData so chart refreshes correctly on next click
        (data.questions || []).forEach(q => {
            VLQuestionData[q.id] = q.distribution || {};
        });

        // Silently refresh the active chart with latest data
        if (questionsData.length > 0) {
            const q = questionsData[currentQIndex];
            if (q) buildChart(q.id, q.question_type);
        }

    } catch (e) {
        // Silent fail — try again next interval
    }
}
</script>
</body>
</html>