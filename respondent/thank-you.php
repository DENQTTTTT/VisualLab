<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    header('Location: ' . BASE_URL . '/respondent/unavailable.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Thank You – VisuaLab</title>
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

  /* Full-height page with green radial gradient — matches screenshot */
  .page {
    height: 100vh;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 24px 32px;
    max-width: 390px;
    margin: 0 auto;
    position: relative;
    text-align: center;

    /* Green radial glow from center, fading to black */
    background:
      radial-gradient(ellipse at 50% 38%, rgba(105,185,0,0.18) 0%, rgba(105,185,0,0.06) 40%, transparent 70%),
      #000;
  }

  /* ── Checkmark SVG with draw-in animation ── */
  .checkmark-wrap {
    width: 120px;
    height: 120px;
    margin-bottom: 32px;
    opacity: 0;
    animation: fadeIn 0.3s ease 0.1s forwards;
  }

  .checkmark-circle {
    stroke: var(--green);
    stroke-width: 4;
    fill: none;
    stroke-dasharray: 314;
    stroke-dashoffset: 314;
    animation: drawCircle 0.6s ease 0.3s forwards;
    transform-origin: center;
  }

  .checkmark-tick {
    stroke: var(--green);
    stroke-width: 5;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 60;
    stroke-dashoffset: 60;
    animation: drawTick 0.4s ease 0.85s forwards;
  }

  @keyframes fadeIn {
    to { opacity: 1; }
  }

  @keyframes drawCircle {
    to { stroke-dashoffset: 0; }
  }

  @keyframes drawTick {
    to { stroke-dashoffset: 0; }
  }

  /* ── Text ── */
  .title {
    font-size: 26px;
    font-weight: 700;
    color: #fff;
    line-height: 1.25;
    margin-bottom: 12px;
    opacity: 0;
    animation: slideUp 0.5s ease 0.7s forwards;
  }

  .subtitle {
    font-size: 14px;
    color: #666;
    line-height: 1.6;
    margin-bottom: 48px;
    opacity: 0;
    animation: slideUp 0.5s ease 0.85s forwards;
  }

  @keyframes slideUp {
    from { opacity: 0; transform: translateY(12px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  /* ── Buttons ── */
  .btn-wrap {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 12px;
    opacity: 0;
    animation: slideUp 0.5s ease 1s forwards;
  }

  .btn-outline {
    width: 100%;
    padding: 15px;
    background: transparent;
    color: var(--green);
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 700;
    border: 1.5px solid var(--green);
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, transform 0.1s;
    -webkit-tap-highlight-color: transparent;
  }

  .btn-outline:hover  { background: rgba(105,185,0,0.08); }
  .btn-outline:active { transform: scale(0.98); }

  .btn-solid {
    width: 100%;
    padding: 15px;
    background: var(--green);
    color: #000;
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 700;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.1s;
    -webkit-tap-highlight-color: transparent;
  }

  .btn-solid:hover  { opacity: 0.9; }
  .btn-solid:active { transform: scale(0.98); }

  /* ── Footer note ── */
  .footer-note {
    position: absolute;
    bottom: 24px;
    left: 0;
    right: 0;
    text-align: center;
    font-size: 11px;
    color: #333;
    opacity: 0;
    animation: fadeIn 0.5s ease 1.2s forwards;
  }

  @media (min-width: 640px) {
    .page { max-width: 480px; }
  }
</style>
</head>
<body>
<div class="page">

  <!-- Animated checkmark -->
  <div class="checkmark-wrap">
    <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" width="120" height="120">
      <circle class="checkmark-circle" cx="50" cy="50" r="46"/>
      <polyline class="checkmark-tick" points="28,52 43,67 72,36"/>
    </svg>
  </div>

  <h1 class="title">Thank you for<br>Participating!</h1>
  <p class="subtitle">Your responses have been<br>successfully recorded.</p>

  <div class="btn-wrap">
    <button class="btn-outline" onclick="submitAnother()">Submit Another Response</button>
    <button class="btn-solid"   onclick="closeSurvey()">Close Survey</button>
  </div>

  <p class="footer-note">Responses are anonymous and confidential.</p>

</div>

<script>
  window.VL = { baseUrl: '<?= BASE_URL ?>' };
</script>
<script src="<?= BASE_URL ?>/assets/js/survey.js"></script>
<script>
  const token = '<?= htmlspecialchars($token, ENT_QUOTES) ?>';

  // ── Call VLSurvey.submit() once on page load ─────────────
  // Marks is_submitted=1 in DB and clears sessionStorage.
  // Catch silently — already submitted or error still shows thank-you.
  VLSurvey.init(token).then(function() {
    return VLSurvey.submit();
  }).then(function() {
    // Submitted successfully — sessionStorage already cleared by survey.js
  }).catch(function() {
    // Already submitted or network error — still show thank-you, don't redirect
  });

  function submitAnother() {
    // Go back to consent so a fresh respondent session starts
    window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
  }

  function closeSurvey() {
    // Try to close the tab/window; fallback to BASE_URL if window.close() is blocked
    window.close();
    // Fallback — runs if window.close() was blocked (e.g. not opened by script)
    setTimeout(function() {
      window.location.href = window.VL.baseUrl;
    }, 300);
  }
</script>
</body>
</html>