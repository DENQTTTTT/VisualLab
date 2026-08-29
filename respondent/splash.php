<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    header('Location: ' . BASE_URL . '/respondent/unavailable.php');
    exit;
}

$db   = get_db();
$stmt = $db->prepare("SELECT * FROM studies WHERE public_token = ? AND status = 'published' LIMIT 1");
$stmt->bind_param('s', $token);
$stmt->execute();
$study = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$study) {
    header('Location: ' . BASE_URL . '/respondent/unavailable.php');
    exit;
}

$study_title = htmlspecialchars($study['title']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Survey – VisuaLab</title>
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

  *, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  html, body {
    height: 100%;
    background: var(--bg);
    color: #fff;
    font-family: 'Inter', sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  /* Full page wrapper */
  .page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    position: relative;
    overflow: hidden;
  }

  /* Green radial gradient from top */
  .page::before {
    content: '';
    position: fixed;
    top: -120px;
    left: 50%;
    transform: translateX(-50%);
    width: 600px;
    height: 500px;
    background: radial-gradient(ellipse at center top, rgba(105, 185, 0, 0.22) 0%, rgba(105, 185, 0, 0.06) 45%, transparent 70%);
    pointer-events: none;
    z-index: 0;
  }

  /* Card container */
  .card {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 390px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    animation: fadeUp 0.5s ease both;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .vl-logo {
    margin-bottom: 40px;
  }

  .vl-logo img {
    height: 32px;
    width: auto;
    object-fit: contain;
  }

  /* Survey title */
  .survey-title {
    font-size: 30px;
    font-weight: 800;
    line-height: 1.2;
    color: #fff;
    margin-bottom: 16px;
    letter-spacing: -0.3px;
  }

  /* Subtitle */
  .survey-subtitle {
    font-size: 14px;
    font-weight: 400;
    color: #aaa;
    line-height: 1.6;
    margin-bottom: 36px;
    max-width: 300px;
  }

  /* Info cards */
  .info-cards {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 40px;
  }

  .info-card {
    display: flex;
    align-items: center;
    gap: 16px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px 20px;
    text-align: left;
  }

  .info-card-icon {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    background: #161616;
    border: 1px solid #222;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .info-card-icon svg {
    width: 22px;
    height: 22px;
    color: #fff;
  }

  .info-card-text {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  .info-card-label {
    font-size: 14px;
    font-weight: 700;
    color: #fff;
  }

  .info-card-desc {
    font-size: 12px;
    font-weight: 400;
    color: #777;
  }

  /* Start button */
  .btn-start {
    width: 100%;
    padding: 16px;
    background: var(--green);
    color: #000;
    font-family: 'Inter', sans-serif;
    font-size: 16px;
    font-weight: 700;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    text-decoration: none;
    display: block;
    text-align: center;
    transition: opacity 0.2s, transform 0.1s;
    letter-spacing: 0.01em;
  }

  .btn-start:hover {
    opacity: 0.9;
  }

  .btn-start:active {
    transform: scale(0.98);
  }
</style>
</head>
<body>
<div class="page">
  <div class="card">

    <div class="vl-logo">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="VisualAB">
    </div>

    <h1 class="survey-title"><?= $study_title ?></h1>

    <p class="survey-subtitle">
      Help us analyze audience responses towards visual advertisement designs through a short survey.
    </p>

    <div class="info-cards">
      <!-- Clock icon card -->
      <div class="info-card">
        <div class="info-card-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="12 6 12 12 16 14"/>
          </svg>
        </div>
        <div class="info-card-text">
          <span class="info-card-label">3 - 5 minutes</span>
          <span class="info-card-desc">Estimated time to complete</span>
        </div>
      </div>

      <!-- Shield icon card -->
      <div class="info-card">
        <div class="info-card-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <div class="info-card-text">
          <span class="info-card-label">Anonymous &amp; Secure</span>
          <span class="info-card-desc">Your responses are kept confidential</span>
        </div>
      </div>
    </div>

    <a href="<?= BASE_URL ?>/respondent/consent.php?token=<?= urlencode($token) ?>" class="btn-start">
      Start Survey
    </a>

  </div>
</div>
</body>
</html>