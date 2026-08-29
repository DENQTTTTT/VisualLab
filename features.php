<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Features — VisualAB</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
html,body{width:100%;height:100%;font-family:'Inter',sans-serif;background:#000;color:#fff;overflow:hidden;}

.page{width:100%;height:100vh;display:flex;flex-direction:column;overflow:hidden;}

/* NAV */
.top-nav{display:flex;align-items:center;justify-content:space-between;padding:24px 48px;flex-shrink:0;border-bottom:1px solid #111;animation:fadeUp .4s ease both;}
.logo{display:flex;align-items:center;text-decoration:none;}
.logo img{height:30px;width:auto;display:block;}
.nav-links{list-style:none;display:flex;align-items:center;gap:36px;}
.nav-links a{font-size:11px;font-weight:600;letter-spacing:.13em;text-transform:uppercase;color:rgba(255,255,255,.6);text-decoration:none;transition:color .2s;}
.nav-links a:hover{color:#fff;}
.nav-links .nav-active{color:#69B900;}
.nav-links .nav-cta{background:#69B900;color:#fff !important;padding:7px 18px;border-radius:6px;font-size:11px;font-weight:700;letter-spacing:.13em;text-transform:uppercase;transition:opacity .2s,transform .15s;}
.nav-links .nav-cta:hover{opacity:.88;transform:translateY(-1px);}

/* MAIN */
.main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:28px 48px 36px;min-height:0;animation:fadeUp .5s .08s ease both;}

.eyebrow{font-size:10px;font-weight:700;letter-spacing:.22em;text-transform:uppercase;color:#69B900;margin-bottom:10px;text-align:center;}
.heading{font-size:clamp(22px,2.8vw,38px);font-weight:900;letter-spacing:-.03em;line-height:1.1;color:#fff;text-align:center;margin-bottom:7px;max-width:640px;}
.sub{font-size:12.5px;color:rgba(255,255,255,.4);text-align:center;margin-bottom:28px;font-weight:400;max-width:480px;line-height:1.6;}

.features-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;width:100%;max-width:880px;margin-bottom:24px;}

.feat-card{background:#0d0d0d;border:1px solid #1a1a1a;border-radius:12px;padding:24px 22px 22px;display:flex;flex-direction:column;gap:12px;transition:border-color .2s,transform .2s;animation:fadeUp .4s ease both;}
.feat-card:hover{border-color:#2a2a2a;transform:translateY(-2px);}
.feat-card:nth-child(1){animation-delay:.10s;}
.feat-card:nth-child(2){animation-delay:.15s;}
.feat-card:nth-child(3){animation-delay:.20s;}
.feat-card:nth-child(4){animation-delay:.25s;}
.feat-card:nth-child(5){animation-delay:.30s;}
.feat-card:nth-child(6){animation-delay:.35s;}

.feat-icon{width:36px;height:36px;border-radius:8px;background:rgba(105,185,0,.08);border:1px solid rgba(105,185,0,.14);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.feat-icon svg{display:block;width:16px;height:16px;stroke:#69B900;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}

.feat-title{font-size:13.5px;font-weight:700;color:#fff;line-height:1.3;}
.feat-desc{font-size:11px;color:rgba(255,255,255,.32);line-height:1.65;}

.cta-bar{display:flex;align-items:center;justify-content:space-between;background:#0d0d0d;border:1px solid #1a1a1a;border-radius:10px;padding:14px 20px;width:100%;max-width:880px;}
.cta-bar-text{font-size:13px;font-weight:600;color:rgba(255,255,255,.6);}
.btn-cta{display:inline-flex;align-items:center;gap:8px;background:#69B900;color:#fff;font-family:'Inter',sans-serif;font-size:12px;font-weight:700;text-decoration:none;padding:11px 22px;border-radius:7px;transition:opacity .2s,transform .15s;white-space:nowrap;}
.btn-cta:hover{opacity:.88;transform:translateY(-1px);}
.btn-cta svg{display:block;width:14px;height:14px;}

@keyframes fadeUp{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}

@media(max-width:1024px){.features-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:640px){
    html,body{overflow-y:auto;}
    .page{height:auto;min-height:100vh;}
    .top-nav{padding:18px 20px;}
    .main{padding:24px 20px 32px;}
    .features-grid{grid-template-columns:1fr;}
    .heading{font-size:24px;}
    .cta-bar{flex-direction:column;gap:12px;text-align:center;}
    .nav-links{gap:16px;}
}
</style>
</head>
<body>
<div class="page">

    <nav class="top-nav">
        <a href="<?= BASE_URL ?>/index.php" class="logo">
            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="VisualAB" onerror="this.style.display='none'">
        </a>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/about.php">About</a></li>
            <li><a href="<?= BASE_URL ?>/how-it-works.php">How It Works</a></li>
            <li><a href="<?= BASE_URL ?>/features.php" class="nav-active">Features</a></li>
            <?php if (is_logged_in()): ?>
                <li><a href="<?= BASE_URL ?>/researcher/dashboard.php" class="nav-cta">Dashboard</a></li>
            <?php else: ?>
                <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="main">
        <div class="eyebrow">Features</div>
        <div class="heading">Powerful Features for Visual Communication Research and Analytics</div>
        <div class="sub">Construct audience testing, analyze, and gain insights through a modern A/B visual evaluation platform</div>

        <div class="features-grid">
            <div class="feat-card">
                <div class="feat-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="18" rx="1"/><rect x="14" y="3" width="7" height="11" rx="1"/><rect x="14" y="17" width="7" height="4" rx="1"/></svg></div>
                <div><div class="feat-title">Multi-Variant Testing</div><div class="feat-desc">Upload and compare up to four visual communication variants in a single experiment.</div></div>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
                <div><div class="feat-title">Real-Time Analytics</div><div class="feat-desc">View survey responses through bar graphs, pie charts, and line graphs.</div></div>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><svg viewBox="0 0 24 24"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg></div>
                <div><div class="feat-title">Mobile-Friendly Surveys</div><div class="feat-desc">Allow respondents to answer surveys seamlessly on any mobile device.</div></div>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div>
                <div><div class="feat-title">Demographic Insights</div><div class="feat-desc">Collect audience data such as age, gender, generation and monthly income.</div></div>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></div>
                <div><div class="feat-title">Custom Question Builder</div><div class="feat-desc">Create cognitive, emotional, and behavioral evaluation questions.</div></div>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="3" width="6" height="6" rx="1"/><rect x="3" y="15" width="6" height="6" rx="1"/><path d="M15 9h3a3 3 0 013 3v3M21 21v-3M15 21h6"/></svg></div>
                <div><div class="feat-title">QR and Link Sharing</div><div class="feat-desc">Share experiments instantly through QR codes and public survey links.</div></div>
            </div>
        </div>

        <div class="cta-bar">
            <span class="cta-bar-text">Start optimizing your visuals today.</span>
            <?php if (is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/researcher/dashboard.php" class="btn-cta">
                    Go to Dashboard
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn-cta">
                    Create Experiment
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            <?php endif; ?>
        </div>
    </div>

</div>
</body>
</html>