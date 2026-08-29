<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>About — VisualAB</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
html,body{width:100%;height:100%;font-family:'Inter',sans-serif;background:#0a0a06;color:#fff;overflow:hidden;}

.bg{position:fixed;inset:0;z-index:0;background:url('<?= BASE_URL ?>/assets/images/bg.png') center center/cover no-repeat;}
.bg-overlay{position:fixed;inset:0;z-index:1;background:rgba(0,0,0,.45);}
.page{position:relative;z-index:2;width:100%;height:100vh;display:flex;flex-direction:column;overflow:hidden;}

/* NAV */
.top-nav{display:flex;align-items:center;justify-content:space-between;padding:24px 48px;flex-shrink:0;animation:fadeUp .4s ease both;}
.logo{display:flex;align-items:center;text-decoration:none;}
.logo img{height:30px;width:auto;display:block;}
.nav-links{list-style:none;display:flex;align-items:center;gap:36px;}
.nav-links a{font-size:11px;font-weight:600;letter-spacing:.13em;text-transform:uppercase;color:rgba(255,255,255,.75);text-decoration:none;transition:color .2s;}
.nav-links a:hover{color:#fff;}
.nav-links .nav-cta{background:#69B900;color:#fff;padding:7px 18px;border-radius:6px;font-size:11px;font-weight:700;letter-spacing:.13em;text-transform:uppercase;transition:opacity .2s,transform .15s;}
.nav-links .nav-cta:hover{opacity:.88;transform:translateY(-1px);}

/* MAIN */
.main{flex:1;display:flex;align-items:stretch;min-height:0;padding:0 48px 28px;gap:48px;animation:fadeUp .5s .08s ease both;}

/* LEFT */
.left{flex:0 0 340px;display:flex;flex-direction:column;justify-content:center;}
.about-eyebrow{font-size:10px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:#69B900;margin-bottom:6px;}
.about-sub{font-size:12px;font-weight:500;color:rgba(255,255,255,.45);margin-bottom:2px;}
.about-title{font-size:clamp(38px,4.2vw,58px);font-weight:900;letter-spacing:-.03em;line-height:.95;color:#69B900;margin-bottom:14px;}
.about-desc{font-size:11.5px;line-height:1.75;color:rgba(255,255,255,.5);margin-bottom:28px;max-width:310px;}

.features{display:flex;flex-direction:column;gap:14px;margin-bottom:28px;}
.feature{display:flex;align-items:flex-start;gap:13px;}
.feature-icon{width:34px;height:34px;border-radius:8px;background:rgba(105,185,0,.1);border:1px solid rgba(105,185,0,.16);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.feature-icon svg{display:block;width:15px;height:15px;stroke:#69B900;}
.feature-title{font-size:12.5px;font-weight:700;color:#fff;margin-bottom:1px;}
.feature-sub{font-size:10.5px;color:rgba(255,255,255,.3);line-height:1.45;}

.btn-start{display:inline-flex;align-items:center;justify-content:center;background:#69B900;color:#fff;font-family:'Inter',sans-serif;font-size:13px;font-weight:700;text-decoration:none;padding:13px 34px;border-radius:6px;transition:opacity .2s,transform .15s;align-self:flex-start;}
.btn-start:hover{opacity:.88;transform:translateY(-1px);}

/* RIGHT */
.right{flex:1;display:flex;flex-direction:column;justify-content:center;gap:12px;min-width:0;}

/* Overview card */
.overview-card{background:rgba(8,12,8,.8);border:1px solid rgba(105,185,0,.12);border-radius:12px;padding:18px 20px;backdrop-filter:blur(20px);}
.overview-label{font-size:11px;font-weight:700;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em;margin-bottom:12px;}
.chart-area{height:80px;position:relative;margin-bottom:14px;}
.chart-area svg{width:100%;height:100%;display:block;}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;}
.stat-box{background:rgba(0,0,0,.5);border:1px solid #1a1a1a;border-radius:8px;padding:11px 13px;}
.stat-label{font-size:9px;color:rgba(255,255,255,.3);font-weight:600;text-transform:uppercase;letter-spacing:.06em;margin-bottom:5px;}
.stat-val{font-size:20px;font-weight:900;letter-spacing:-.03em;color:#fff;line-height:1;}

/* Variants row */
.variants-row{display:flex;gap:10px;align-items:stretch;}
.variant-card{flex:1;background:rgba(8,12,8,.8);border:1px solid #1e1e1e;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;backdrop-filter:blur(12px);}
.variant-img{flex:1;min-height:120px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:14px;}
.variant-a .variant-img{background:linear-gradient(135deg,#0a1805 0%,#0d1f06 100%);}
.variant-b .variant-img{background:linear-gradient(135deg,#050d1a 0%,#061220 100%);}
.variant-badge{font-size:9.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;}
.variant-a .variant-badge{color:#69B900;}
.variant-b .variant-badge{color:#60a5fa;}
.variant-icon-box{width:48px;height:60px;border-radius:6px;display:flex;align-items:center;justify-content:center;}
.variant-a .variant-icon-box{background:rgba(105,185,0,.12);border:1px solid rgba(105,185,0,.2);}
.variant-b .variant-icon-box{background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.18);}
.variant-icon-box svg{display:block;width:20px;height:20px;}
.variant-a .variant-icon-box svg{stroke:rgba(105,185,0,.5);}
.variant-b .variant-icon-box svg{stroke:rgba(96,165,250,.45);}
.variant-bar{height:3px;background:#141414;margin:0 10px 8px;}
.variant-bar-fill{height:100%;border-radius:2px;}
.variant-a .variant-bar-fill{background:#69B900;}
.variant-b .variant-bar-fill{background:#60a5fa;}
.variant-footer{padding:8px 12px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #1a1a1a;}
.variant-footer-lbl{font-size:9.5px;color:rgba(255,255,255,.3);font-weight:500;}
.variant-pct{font-size:13px;font-weight:900;color:#fff;}

.vs-col{flex-shrink:0;width:40px;display:flex;align-items:center;justify-content:center;}
.vs-circle{width:32px;height:32px;border-radius:50%;background:#69B900;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;color:#fff;}

.emotional-card{flex-shrink:0;width:130px;background:rgba(8,12,8,.8);border:1px solid #1e1e1e;border-radius:10px;padding:14px;backdrop-filter:blur(12px);display:flex;flex-direction:column;justify-content:center;}
.emotional-title{font-size:9.5px;font-weight:700;color:rgba(255,255,255,.35);text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px;}
.emotional-sublabel{font-size:9.5px;color:rgba(255,255,255,.35);margin-bottom:4px;}
.emotional-big{font-size:28px;font-weight:900;color:#fff;line-height:1;margin-bottom:12px;}
.emotional-rows{display:flex;flex-direction:column;gap:5px;}
.emotional-row{display:flex;justify-content:space-between;font-size:10.5px;}
.emotional-row span:first-child{color:rgba(255,255,255,.35);}
.emotional-row span:last-child{color:rgba(255,255,255,.65);font-weight:600;}

@keyframes fadeUp{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}

@media(max-width:1280px){
    .main{padding:0 32px 24px;gap:32px;}
    .left{flex:0 0 290px;}
    .about-title{font-size:40px;}
    .emotional-card{display:none;}
}
@media(max-width:1024px){
    .main{flex-direction:column;overflow-y:auto;}
    html,body{overflow-y:auto;}
    .page{height:auto;min-height:100vh;overflow:visible;}
    .left{flex:none;}
    .right{flex:none;}
    .about-desc{max-width:100%;}
}
@media(max-width:640px){
    .top-nav{padding:18px 20px;}
    .main{padding:0 20px 24px;}
    .stats-row{grid-template-columns:1fr 1fr;}
    .nav-links{gap:16px;}
}
</style>
</head>
<body>
<div class="bg"></div>
<div class="bg-overlay"></div>
<div class="page">

    <nav class="top-nav">
        <a href="<?= BASE_URL ?>/index.php" class="logo">
            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="VisualAB" onerror="this.style.display='none'">
        </a>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/about.php">About</a></li>
            <li><a href="<?= BASE_URL ?>/how-it-works.php">How It Works</a></li>
            <li><a href="<?= BASE_URL ?>/features.php">Features</a></li>
            <?php if (is_logged_in()): ?>
                <li><a href="<?= BASE_URL ?>/researcher/dashboard.php" class="nav-cta">Dashboard</a></li>
            <?php else: ?>
                <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="main">

        <!-- LEFT -->
        <div class="left">
            <div class="about-eyebrow">About VisualAB</div>
            <div class="about-sub">What is</div>
            <div class="about-title">VISUALAB?</div>
            <p class="about-desc">VISUALAB is a visual A/B testing platform that helps you measure audience reaction through data driven insights. Optimize designs, improve engagement and, make smarter creative decisions.</p>

            <div class="features">
                <div class="feature">
                    <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
                    <div><div class="feature-title">Real time visual testing</div><div class="feature-sub">Run experiments and get instant feedback.</div></div>
                </div>
                <div class="feature">
                    <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
                    <div><div class="feature-title">Cognitive and Emotional Analytics</div><div class="feature-sub">Run experiments and get instant feedback.</div></div>
                </div>
                <div class="feature">
                    <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
                    <div><div class="feature-title">Data driven decision making</div><div class="feature-sub">Run experiments and get instant feedback.</div></div>
                </div>
                <div class="feature">
                    <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div>
                    <div><div class="feature-title">Built for designer &amp; marketers</div><div class="feature-sub">Run experiments and get instant feedback.</div></div>
                </div>
            </div>

            <?php if (is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/researcher/dashboard.php" class="btn-start">Go to Dashboard</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn-start">Start Testing</a>
            <?php endif; ?>
        </div>

        <!-- RIGHT -->
        <div class="right">

            <!-- Experiment Overview -->
            <div class="overview-card">
                <div class="overview-label">Experiment Overview</div>
                <div class="chart-area">
                    <svg viewBox="0 0 600 80" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="lg1" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#69B900" stop-opacity="0.15"/>
                                <stop offset="100%" stop-color="#69B900" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M0 65 C50 65 60 38 100 42 S155 18 195 26 S245 8 285 12 S325 4 355 7 S395 22 435 17 S480 8 520 4 S565 12 600 8"
                              stroke="#69B900" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M0 65 C50 65 60 38 100 42 S155 18 195 26 S245 8 285 12 S325 4 355 7 S395 22 435 17 S480 8 520 4 S565 12 600 8 L600 80 L0 80 Z"
                              fill="url(#lg1)"/>
                    </svg>
                </div>
                <div class="stats-row">
                    <div class="stat-box"><div class="stat-label">Views</div><div class="stat-val">2,300</div></div>
                    <div class="stat-box"><div class="stat-label">Participants</div><div class="stat-val">1,842</div></div>
                    <div class="stat-box"><div class="stat-label">Engagement</div><div class="stat-val">72%</div></div>
                    <div class="stat-box"><div class="stat-label">Winner rate</div><div class="stat-val">54%</div></div>
                </div>
            </div>

            <!-- Variants + Emotional -->
            <div class="variants-row">
                <div class="variant-card variant-a">
                    <div class="variant-img">
                        <div class="variant-badge">Variant A</div>
                        <div class="variant-icon-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        </div>
                    </div>
                    <div class="variant-bar"><div class="variant-bar-fill" style="width:48%"></div></div>
                    <div class="variant-footer"><span class="variant-footer-lbl">Score</span><span class="variant-pct">48%</span></div>
                </div>

                <div class="vs-col"><div class="vs-circle">VS</div></div>

                <div class="variant-card variant-b">
                    <div class="variant-img">
                        <div class="variant-badge">Variant B</div>
                        <div class="variant-icon-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        </div>
                    </div>
                    <div class="variant-bar"><div class="variant-bar-fill" style="width:54%"></div></div>
                    <div class="variant-footer"><span class="variant-footer-lbl">Score</span><span class="variant-pct">54%</span></div>
                </div>

                <div class="emotional-card">
                    <div class="emotional-title">Emotional Response</div>
                    <div class="emotional-sublabel">Participants</div>
                    <div class="emotional-big">76%</div>
                    <div class="emotional-rows">
                        <div class="emotional-row"><span>Positive</span><span>76%</span></div>
                        <div class="emotional-row"><span>Neutral</span><span>18%</span></div>
                        <div class="emotional-row"><span>Negative</span><span>6%</span></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
</body>
</html>