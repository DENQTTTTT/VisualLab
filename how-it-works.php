<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>How It Works — VisualAB</title>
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
.main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:32px 48px 40px;min-height:0;animation:fadeUp .5s .08s ease both;}

.eyebrow{font-size:10px;font-weight:700;letter-spacing:.22em;text-transform:uppercase;color:#69B900;margin-bottom:14px;text-align:center;}
.heading{font-size:clamp(26px,3.2vw,44px);font-weight:900;letter-spacing:-.03em;line-height:1.1;color:#fff;text-align:center;margin-bottom:8px;}
.sub{font-size:13px;color:rgba(255,255,255,.4);text-align:center;margin-bottom:36px;font-weight:400;}

.steps-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;width:100%;max-width:880px;margin-bottom:36px;}

.step-card{background:#0d0d0d;border:1px solid #1a1a1a;border-radius:12px;padding:28px 22px 24px;display:flex;flex-direction:column;gap:10px;transition:border-color .2s,transform .2s;animation:fadeUp .4s ease both;}
.step-card:hover{border-color:#2a2a2a;transform:translateY(-2px);}
.step-card:nth-child(1){animation-delay:.1s;}
.step-card:nth-child(2){animation-delay:.16s;}
.step-card:nth-child(3){animation-delay:.22s;}
.step-card:nth-child(4){animation-delay:.28s;}

.step-num{font-size:32px;font-weight:900;letter-spacing:-.04em;line-height:1;color:#69B900;}
.step-title{font-size:14px;font-weight:700;color:#fff;line-height:1.3;}
.step-desc{font-size:11.5px;color:rgba(255,255,255,.35);line-height:1.65;}
.step-card.highlight .step-title{color:#69B900;}

.cta-bar{display:flex;align-items:center;justify-content:space-between;background:#0d0d0d;border:1px solid #1a1a1a;border-radius:10px;padding:14px 20px;width:100%;max-width:880px;}
.cta-bar-text{font-size:13px;font-weight:600;color:rgba(255,255,255,.6);}
.btn-cta{display:inline-flex;align-items:center;gap:8px;background:#69B900;color:#fff;font-family:'Inter',sans-serif;font-size:12px;font-weight:700;text-decoration:none;padding:11px 22px;border-radius:7px;transition:opacity .2s,transform .15s;white-space:nowrap;}
.btn-cta:hover{opacity:.88;transform:translateY(-1px);}
.btn-cta svg{display:block;width:14px;height:14px;}

@keyframes fadeUp{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}

@media(max-width:1024px){.steps-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:640px){
    html,body{overflow-y:auto;}
    .page{height:auto;min-height:100vh;}
    .top-nav{padding:18px 20px;}
    .main{padding:24px 20px 32px;}
    .steps-grid{grid-template-columns:1fr;}
    .heading{font-size:26px;}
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
            <li><a href="<?= BASE_URL ?>/how-it-works.php" class="nav-active">How It Works</a></li>
            <li><a href="<?= BASE_URL ?>/features.php">Features</a></li>
            <?php if (is_logged_in()): ?>
                <li><a href="<?= BASE_URL ?>/researcher/dashboard.php" class="nav-cta">Dashboard</a></li>
            <?php else: ?>
                <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="main">
        <div class="eyebrow">How It Works</div>
        <div class="heading">Simple steps to better visuals</div>
        <div class="sub">Run smarter experiment in just a few steps</div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-num">1</div>
                <div class="step-title">Upload Visuals</div>
                <div class="step-desc">Upload your design variations (A, B &amp; C) and set up your experiment in seconds.</div>
            </div>
            <div class="step-card">
                <div class="step-num">2</div>
                <div class="step-title">Launch Test</div>
                <div class="step-desc">Run your A/B test with your target audience or our panel in real time.</div>
            </div>
            <div class="step-card">
                <div class="step-num">3</div>
                <div class="step-title">Collect Data</div>
                <div class="step-desc">Gather cognitive and emotional responses that reveal how your visuals perform.</div>
            </div>
            <div class="step-card highlight">
                <div class="step-num">4</div>
                <div class="step-title">Make Decisions</div>
                <div class="step-desc">Identify the winning visual and use insights to create content that converts.</div>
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