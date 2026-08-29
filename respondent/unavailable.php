<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Unavailable – VisualAB</title>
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
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  html, body {
    height: 100%;
    background: var(--bg);
    color: #fff;
    font-family: 'Inter', sans-serif;
    -webkit-font-smoothing: antialiased;
    overflow: hidden;
  }

  .page {
    height: 100vh;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 24px;
    max-width: 390px;
    margin: 0 auto;
    text-align: center;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  /* ── Lock icon ── */
  .icon-wrap {
    width: 88px;
    height: 88px;
    background: #0e0e0e;
    border: 1px solid #1a1a1a;
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 28px;
    opacity: 0;
    animation: fadeUp 0.45s ease 0.1s forwards;
  }

  .icon-wrap svg {
    width: 40px;
    height: 40px;
    color: #444;
  }

  /* ── Text ── */
  .title {
    font-size: 22px;
    font-weight: 700;
    color: #fff;
    margin-bottom: 10px;
    opacity: 0;
    animation: fadeUp 0.45s ease 0.22s forwards;
  }

  .description {
    font-size: 14px;
    color: #555;
    line-height: 1.65;
    margin-bottom: 40px;
    opacity: 0;
    animation: fadeUp 0.45s ease 0.32s forwards;
  }

  /* ── Go Back button ── */
  .btn-back {
    padding: 14px 32px;
    background: transparent;
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 600;
    border: 1.5px solid #2a2a2a;
    border-radius: 12px;
    cursor: pointer;
    transition: border-color 0.2s, background 0.2s, transform 0.1s;
    -webkit-tap-highlight-color: transparent;
    opacity: 0;
    animation: fadeUp 0.45s ease 0.42s forwards;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }

  .btn-back:hover  { border-color: #444; background: #0e0e0e; }
  .btn-back:active { transform: scale(0.97); }

  .btn-back svg {
    width: 15px;
    height: 15px;
    color: #fff;
  }

  @media (min-width: 640px) {
    .page { max-width: 480px; }
  }
</style>
</head>
<body>
<div class="page">

  <!-- Lock icon -->
  <div class="icon-wrap">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
         stroke-linecap="round" stroke-linejoin="round">
      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
      <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
    </svg>
  </div>

  <h1 class="title">Survey Unavailable</h1>
  <p class="description">This survey is no longer accepting responses.<br>Please check back later or contact the researcher.</p>

  <a href="javascript:history.back()" class="btn-back">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
         stroke-linecap="round" stroke-linejoin="round">
      <polyline points="15 18 9 12 15 6"/>
    </svg>
    Go Back
  </a>

</div>
</body>
</html>