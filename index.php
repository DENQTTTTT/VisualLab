<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
if ($is_logged_in) {
    // Already logged in — redirect to dashboard directly
    header('Location: researcher/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VisualAB — A/B Visual Testing Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            width: 100%;
            height: 100%;
            font-family: 'Inter', sans-serif;
            background: #0a0a06;
            color: #fff;
            overflow: hidden;
        }

        .bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            background: url('assets/images/bg.png') center center / cover no-repeat;
        }

        .page {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* TOP AREA — logo */
        .top-area {
            flex: 1;
            display: flex;
            align-items: flex-start;
            padding: 40px 56px 0;
            animation: fadeUp 0.5s ease both;
        }

        .logo {
            font-size: 17px;
            font-weight: 900;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #fff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo img { height: 36px; width: auto; }

        /* GLASS */
        .glass {
            flex-shrink: 0;
            width: 100%;
            padding: 36px 0 48px;
            background: rgba(15, 18, 15, 0.60);
            backdrop-filter: blur(32px) saturate(1.2) brightness(0.9);
            -webkit-backdrop-filter: blur(32px) saturate(1.2) brightness(0.9);
            border-top: 1px solid rgba(255,255,255,0.18);
            border-bottom: 1px solid rgba(255,255,255,0.18);
            box-shadow: 0 8px 48px rgba(0,0,0,0.35), inset 0 1px 0 rgba(255,255,255,0.1);
            display: flex;
            flex-direction: column;
            animation: fadeUp 0.55s 0.08s ease both;
        }

        /* NAV */
        .glass-nav {
            flex-shrink: 0;
            display: flex;
            justify-content: flex-end;
            padding: 0 72px 20px 0;
        }

        .nav-links {
            list-style: none;
            display: flex;
            align-items: center;
            gap: 40px;
        }

        .nav-links a {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.92);
            text-decoration: none;
            transition: opacity 0.2s;
        }

        .nav-links a:hover { opacity: 0.6; }

        /* HERO */
        .hero {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0 0 0 72px;
        }

        .hero-inner {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            text-align: right;
            max-width: 540px;
        }

        .hero-headline {
            font-size: clamp(28px, 3vw, 46px);
            font-weight: 900;
            line-height: 1.12;
            letter-spacing: -0.025em;
            color: #fff;
            margin-bottom: 14px;
            white-space: nowrap;
        }

        .hero-sub {
            font-size: clamp(11px, 0.8vw, 13px);
            font-weight: 400;
            line-height: 1.72;
            color: rgba(255,255,255,0.76);
            max-width: 420px;
            margin-bottom: 22px;
        }

        .btn-cta {
            display: inline-block;
            background: #e71f1b;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            text-decoration: none;
            padding: 14px 48px;
            border-radius: 4px;
            transition: background 0.18s ease, transform 0.14s ease;
        }

        .btn-cta:hover { background: #c51c09; transform: translateY(-1px); }
        .btn-cta:active { transform: translateY(0); }

        .bottom-area { flex: 1; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RESPONSIVE ── */
        @media (min-width: 1600px) {
            .hero-headline { font-size: 48px; }
            .hero-sub { font-size: 13px; }
            .top-area { padding: 44px 72px 0; }
            .glass-nav { padding: 0 88px 22px 0; }
            .hero { padding: 0 0 0 88px; }
        }

        @media (max-width: 1599px) {
            .hero-headline { font-size: 38px; white-space: nowrap; }
            .hero-sub { font-size: 12px; max-width: 400px; }
            .glass { padding: 24px 0 32px; }
            .glass-nav { padding: 0 64px 18px 0; }
            .hero { padding: 0 0 0 64px; }
        }

        @media (max-width: 1279px) {
            .hero-headline { font-size: 30px; white-space: normal; }
            .hero-inner { max-width: 380px; }
            .hero-sub { font-size: 11.5px; max-width: 360px; }
            .hero { padding: 0 0 0 48px; }
            .glass-nav { padding: 0 48px 16px 0; }
            .nav-links { gap: 28px; }
        }

        @media (max-width: 768px) {
            html, body { overflow-y: auto; }
            .page { height: auto; min-height: 100vh; }
            .top-area { flex: none; padding: 22px 24px; animation: none; }
            .logo img { height: 28px; }
            .glass { flex: none; padding: 18px 0 26px; animation: none; }
            .glass-nav { padding: 0 24px 14px 0; }
            .nav-links { gap: 14px; flex-wrap: wrap; justify-content: flex-end; }
            .nav-links a { font-size: 8.5px; letter-spacing: 0.1em; }
            .hero { padding: 12px 24px 20px 24px; justify-content: center; }
            .hero-inner { max-width: 100%; align-items: center; text-align: center; }
            .hero-headline { font-size: 22px; white-space: normal; line-height: 1.2; text-align: center; }
            .hero-sub { font-size: 10.5px; max-width: 100%; text-align: center; }
            .btn-cta { align-self: center; padding: 11px 28px; font-size: 9.5px; }
            .bottom-area { flex: none; height: 40px; }
        }

        @media (max-width: 400px) {
            .nav-links a { font-size: 7.5px; }
            .hero-headline { font-size: 19px; }
            .hero-sub { font-size: 10px; }
        }
    </style>
</head>
<body>

<div class="bg"></div>

<div class="page">

    <div class="top-area">
        <a href="index.php" class="logo">
            <img src="assets/images/logo.png" alt="VisualAB">
        </a>
    </div>

    <div class="glass">
        <nav class="glass-nav">
            <ul class="nav-links">
                <li><a href="about.php">About</a></li>
                <li><a href="how-it-works.php">How It Works</a></li>
                <li><a href="features.php">Features</a></li>
                <li><a href="auth/login.php">Login</a></li>
            </ul>
        </nav>

        <div class="hero">
            <div class="hero-inner">
                <h1 class="hero-headline">
                    Measure Audience<br>
                    Response Through A/B<br>
                    Visual Testing.
                </h1>
                <p class="hero-sub">
                    A web-based platform that analyzes cognitive, emotional, and behavioral
                    responses toward visual advertisements through A/B testing.
                </p>
            <a href="auth/login.php" class="btn-cta">Start Testing</a>
            </div>
        </div>
    </div>

    <div class="bottom-area"></div>

</div>

</body>
</html>