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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Consent – VisuaLab</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  :root {
    --green:  #69B900;
    --red:    #E8220A;
    --bg:     #000000;
    --card:   #0e0e0e;
    --border: #1a1a1a;
    --muted:  #444;
  }

  *, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  html, body {
    min-height: 100%;
    background: var(--bg);
    color: #fff;
    font-family: 'Inter', sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  .page {
    min-height: 100vh;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 28px 16px 48px;
  }

  .card {
    width: 100%;
    max-width: 390px;
    animation: fadeUp 0.45s ease both;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  /* Back button */
  .btn-back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: #111;
    border: 1px solid var(--border);
    border-radius: 50%;
    cursor: pointer;
    margin-bottom: 28px;
    text-decoration: none;
    transition: background 0.2s;
  }

  .btn-back:hover { background: #1a1a1a; }

  .btn-back svg {
    width: 18px;
    height: 18px;
    color: #fff;
  }

  .page-title {
    font-size: 26px;
    font-weight: 800;
    color: #fff;
    line-height: 1.2;
    margin-bottom: 8px;
  }

  .page-subtitle {
    font-size: 14px;
    color: #888;
    margin-bottom: 24px;
    line-height: 1.5;
  }

  /* Info card */
  .info-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 28px;
  }

  .info-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 16px 18px;
  }

  .info-item + .info-item {
    border-top: 1px solid var(--border);
  }

  .info-icon {
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 1px;
  }

  .info-icon svg {
    width: 22px;
    height: 22px;
    color: #aaa;
  }

  .info-text-title {
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    margin-bottom: 4px;
  }

  .info-text-desc {
    font-size: 12px;
    color: #666;
    line-height: 1.6;
  }

  /* Checkbox row */
  .checkbox-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 28px;
    cursor: pointer;
    user-select: none;
  }

  .checkbox-row input[type="checkbox"] {
    display: none;
  }

  .custom-checkbox {
    width: 22px;
    height: 22px;
    flex-shrink: 0;
    background: #111;
    border: 2px solid #333;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s, border-color 0.2s;
  }

  .custom-checkbox svg {
    width: 13px;
    height: 13px;
    color: #000;
    opacity: 0;
    transition: opacity 0.15s;
  }

  .checkbox-row input[type="checkbox"]:checked + .custom-checkbox {
    background: var(--green);
    border-color: var(--green);
  }

  .checkbox-row input[type="checkbox"]:checked + .custom-checkbox svg {
    opacity: 1;
  }

  .checkbox-label {
    font-size: 13px;
    color: #ccc;
    line-height: 1.4;
  }

  /* Continue button */
  .btn-continue {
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
    transition: opacity 0.2s, transform 0.1s;
    letter-spacing: 0.01em;
  }

  .btn-continue:disabled {
    opacity: 0.3;
    cursor: not-allowed;
  }

  .btn-continue:not(:disabled):hover { opacity: 0.9; }
  .btn-continue:not(:disabled):active { transform: scale(0.98); }
</style>
</head>
<body>
<div class="page">
  <div class="card">

    <!-- Back → splash.php (NOTE 21) -->
    <a href="<?= BASE_URL ?>/respondent/splash.php?token=<?= urlencode($token) ?>" class="btn-back">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="15 18 9 12 15 6"/>
      </svg>
    </a>

    <h1 class="page-title">Consent to Participate</h1>
    <p class="page-subtitle">Please read the following information carefully.</p>

    <div class="info-card">

      <!-- Voluntary Participation -->
      <div class="info-item">
        <div class="info-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
        </div>
        <div>
          <div class="info-text-title">Voluntary Participation</div>
          <div class="info-text-desc">Your participation in this survey is completely voluntary. You may skip any question or stop at any time.</div>
        </div>
      </div>

      <!-- Anonymous Responses -->
      <div class="info-item">
        <div class="info-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <div>
          <div class="info-text-title">Anonymous Responses</div>
          <div class="info-text-desc">Your responses are anonymous and will not be linked to your identity in any way.</div>
        </div>
      </div>

      <!-- Use of Data -->
      <div class="info-item">
        <div class="info-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <ellipse cx="12" cy="5" rx="9" ry="3"/>
            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/>
            <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
          </svg>
        </div>
        <div>
          <div class="info-text-title">Use of Data</div>
          <div class="info-text-desc">Data will only be used for academic or business research and reported in aggregate form.</div>
        </div>
      </div>

      <!-- Confidentiality -->
      <div class="info-item">
        <div class="info-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
        </div>
        <div>
          <div class="info-text-title">Confidentiality</div>
          <div class="info-text-desc">All responses will be kept strictly confidential and secure.</div>
        </div>
      </div>

    </div>

    <!-- Agree checkbox -->
    <label class="checkbox-row">
      <input type="checkbox" id="consentCheck">
      <div class="custom-checkbox">
        <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="2 6 5 9 10 3"/>
        </svg>
      </div>
      <span class="checkbox-label">I agree to participate in this survey</span>
    </label>

    <button class="btn-continue" id="btnContinue" disabled>Continue</button>

  </div>
</div>

<script>
  window.VL = { baseUrl: '<?= BASE_URL ?>' };
</script>
<script src="<?= BASE_URL ?>/assets/js/survey.js"></script>
<script>
  const token = '<?= htmlspecialchars($token, ENT_QUOTES) ?>';
  const check = document.getElementById('consentCheck');
  const btn   = document.getElementById('btnContinue');

  check.addEventListener('change', () => {
    btn.disabled = !check.checked;
  });

  btn.addEventListener('click', async () => {
    if (btn.disabled) return;

    btn.disabled    = true;
    btn.textContent = 'Please wait...';


    try {
      // Clear any cached session so every new respondent gets a fresh shuffle
      sessionStorage.removeItem('vl_survey_' + token);
      // NOTE 22: VLSurvey.init() is called ONLY here
      const result = await VLSurvey.init(token);

      if (!result.success) {
        if (result.full) {
          window.location.href = window.VL.baseUrl + '/respondent/unavailable.php';
          return;
        }
        Swal.fire({
          icon: 'error',
          title: 'Survey Unavailable',
          text: result.message || 'This survey could not be loaded.',
          background: '#0e0e0e',
          color: '#fff',
          confirmButtonColor: '#69B900'
        });
        btn.disabled    = false;
        btn.textContent = 'Continue';
        return;
      }

      // Success — proceed to exposure
      window.location.href = window.VL.baseUrl + '/respondent/exposure.php?token=' + encodeURIComponent(token);

    } catch (err) {
      Swal.fire({
        icon: 'error',
        title: 'Something went wrong',
        text: err?.message || 'Please try again.',
        background: '#0e0e0e',
        color: '#fff',
        confirmButtonColor: '#69B900',
        confirmButtonText: 'Try Again'
      });
      btn.disabled    = false;
      btn.textContent = 'Continue';
    }
  });
</script>
</body>
</html>