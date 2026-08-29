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
<title>About You – VisuaLab</title>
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

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  html, body {
    min-height: 100%;
    background: var(--bg);
    color: #fff;
    font-family: 'Inter', sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  body { overflow-x: hidden; }

  .page {
    min-height: 100vh;
    min-height: 100dvh;
    display: flex;
    flex-direction: column;
    padding: 20px 16px 32px;
    max-width: 390px;
    margin: 0 auto;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .page-inner {
    animation: fadeUp 0.4s ease both;
    display: flex;
    flex-direction: column;
    flex: 1;
  }

  .btn-back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background: #111;
    border: 1px solid var(--border);
    border-radius: 50%;
    cursor: pointer;
    margin-bottom: 20px;
    text-decoration: none;
    transition: background 0.2s;
    flex-shrink: 0;
  }
  .btn-back:hover { background: #1a1a1a; }
  .btn-back svg   { width: 16px; height: 16px; color: #fff; }

  .page-title {
    font-size: 22px;
    font-weight: 700;
    color: #fff;
    margin-bottom: 6px;
  }

  .page-subtitle {
    font-size: 13px;
    color: #555;
    margin-bottom: 28px;
    line-height: 1.5;
  }

  .field { margin-bottom: 20px; }

  .field-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #666;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.07em;
  }

  .age-input {
    width: 100%;
    padding: 14px 16px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 500;
    outline: none;
    transition: border-color 0.2s;
    -moz-appearance: textfield;
  }
  .age-input::-webkit-outer-spin-button,
  .age-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
  .age-input:focus        { border-color: var(--green); }
  .age-input::placeholder { color: #2a2a2a; }

  .custom-select { position: relative; }

  .select-trigger {
    width: 100%;
    padding: 14px 16px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    color: #2a2a2a;
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    transition: border-color 0.15s, border-radius 0.15s;
    user-select: none;
    -webkit-tap-highlight-color: transparent;
  }

  .select-trigger.has-value { color: #fff; }

  .select-trigger.open {
    border-color: var(--green);
    border-bottom-left-radius:  0;
    border-bottom-right-radius: 0;
  }

  .select-trigger svg {
    width: 16px;
    height: 16px;
    color: #555;
    flex-shrink: 0;
    transition: transform 0.2s;
  }
  .select-trigger.open svg { transform: rotate(180deg); }

  .select-dropdown {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    width: 100%;
    background: #161616;
    border: 1px solid var(--green);
    border-top: none;
    border-bottom-left-radius:  12px;
    border-bottom-right-radius: 12px;
    z-index: 999;
    overflow: hidden;
    max-height: 240px;
    overflow-y: auto;
  }
  .select-dropdown.open { display: block; }

  .select-option {
    padding: 13px 16px;
    font-size: 14px;
    font-weight: 500;
    color: #aaa;
    cursor: pointer;
    border-bottom: 1px solid #1e1e1e;
    transition: background 0.12s, color 0.12s;
    -webkit-tap-highlight-color: transparent;
  }
  .select-option:last-child { border-bottom: none; }
  .select-option:hover      { background: #1e1e1e; color: #fff; }
  .select-option.selected   { color: var(--green); background: rgba(105,185,0,0.07); }

  .btn-next {
    width: 100%;
    padding: 16px;
    background: var(--green);
    color: #000;
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 700;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.1s;
    margin-top: auto;
  }
  .btn-next:disabled              { opacity: 0.25; cursor: not-allowed; }
  .btn-next:not(:disabled):hover  { opacity: 0.9; }
  .btn-next:not(:disabled):active { transform: scale(0.98); }

  .spacer { flex: 1; min-height: 24px; }

  @media (min-width: 640px) {
    .page { max-width: 480px; padding: 28px 24px 32px; }
  }
</style>
</head>
<body>
<div class="page">
  <div class="page-inner">

    <a href="javascript:history.back()" class="btn-back">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
           stroke-linecap="round" stroke-linejoin="round">
        <polyline points="15 18 9 12 15 6"/>
      </svg>
    </a>

    <h1 class="page-title">About You</h1>
    <p class="page-subtitle">Please fill in the information below before starting the survey. Your answers are anonymous.</p>

    <!-- Age -->
    <div class="field">
      <label class="field-label" for="fieldAge">Age</label>
      <input type="number" id="fieldAge" class="age-input"
             min="1" max="120" placeholder="Enter your age"
             autocomplete="off"
             oninput="checkValid()">
    </div>

    <!-- Gender -->
    <div class="field">
      <label class="field-label">Gender</label>
      <div class="custom-select">
        <div class="select-trigger" id="genderTrigger" onclick="toggleDrop('gender')">
          <span id="genderLabel">Select gender</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
               stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"/>
          </svg>
        </div>
        <div class="select-dropdown" id="genderDropdown">
          <div class="select-option" onclick="pick('gender','Male')">Male</div>
          <div class="select-option" onclick="pick('gender','Female')">Female</div>
          <div class="select-option" onclick="pick('gender','Non-binary')">Non-binary</div>
          <div class="select-option" onclick="pick('gender','Prefer not to say')">Prefer not to say</div>
        </div>
      </div>
    </div>

    <!-- Monthly Income -->
    <div class="field">
      <label class="field-label">Monthly Income / Allowance</label>
      <div class="custom-select">
        <div class="select-trigger" id="incomeTrigger" onclick="toggleDrop('income')">
          <span id="incomeLabel">Select income range</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
               stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"/>
          </svg>
        </div>
        <div class="select-dropdown" id="incomeDropdown">
          <div class="select-option" onclick="pick('income','₱5,000 and below')">₱5,000 and below</div>
          <div class="select-option" onclick="pick('income','₱5,001 – ₱10,000')">₱5,001 – ₱10,000</div>
          <div class="select-option" onclick="pick('income','₱10,001 – ₱15,000')">₱10,001 – ₱15,000</div>
          <div class="select-option" onclick="pick('income','₱15,001 – ₱20,000')">₱15,001 – ₱20,000</div>
          <div class="select-option" onclick="pick('income','₱20,001 and above')">₱20,001 and above</div>
          <div class="select-option" onclick="pick('income','Prefer not to say')">Prefer not to say</div>
        </div>
      </div>
    </div>

    <div class="spacer"></div>

    <button class="btn-next" id="btnNext" disabled onclick="handleNext()">Next</button>

  </div>
</div>

<script>window.VL = { baseUrl: '<?= BASE_URL ?>' };</script>
<script src="<?= BASE_URL ?>/assets/js/survey.js"></script>
<script>
  const token = '<?= htmlspecialchars($token, ENT_QUOTES) ?>';

  var sel = { gender: null, income: null };

  // ── THE FIX ──────────────────────────────────────────────────────────────
  // When the user hits Back from perception.php, the browser restores this
  // page from bfcache (back/forward cache) with the button frozen as
  // "Saving..." and disabled=true. pageshow fires on BOTH normal load AND
  // back-navigation, so we always reset the button to a clean state.
  window.addEventListener('pageshow', function() {
    var btn         = document.getElementById('btnNext');
    btn.textContent = 'Next';
    checkValid(); // re-evaluate disabled based on current field values
  });
  // ─────────────────────────────────────────────────────────────────────────

  function toggleDrop(which) {
    var trigger  = document.getElementById(which + 'Trigger');
    var dropdown = document.getElementById(which + 'Dropdown');
    var isOpen   = dropdown.classList.contains('open');
    closeAll();
    if (!isOpen) {
      dropdown.classList.add('open');
      trigger.classList.add('open');
    }
  }

  function closeAll() {
    ['gender', 'income'].forEach(function(w) {
      document.getElementById(w + 'Dropdown').classList.remove('open');
      document.getElementById(w + 'Trigger').classList.remove('open');
    });
  }

  function pick(which, value) {
    sel[which] = value;
    document.getElementById(which + 'Label').textContent = value;
    document.getElementById(which + 'Trigger').classList.add('has-value');
    document.getElementById(which + 'Dropdown')
      .querySelectorAll('.select-option')
      .forEach(function(opt) {
        opt.classList.toggle('selected', opt.textContent.trim() === value);
      });
    closeAll();
    checkValid();
  }

  document.addEventListener('click', function(e) {
    if (!e.target.closest('.custom-select')) closeAll();
  });

  function checkValid() {
    var age = parseInt(document.getElementById('fieldAge').value, 10);
    document.getElementById('btnNext').disabled =
      !(age >= 1 && age <= 120 && sel.gender && sel.income);
  }

  function handleNext() {
    var age    = parseInt(document.getElementById('fieldAge').value, 10);
    var gender = sel.gender;
    var income = sel.income;
    if (!age || !gender || !income) return;

    var state = VLSurvey.getState();
    if (!state || !state.respondentId) {
      window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
      return;
    }

    var btn         = document.getElementById('btnNext');
    btn.disabled    = true;
    btn.textContent = 'Saving...';

    fetch(window.VL.baseUrl + '/api/save-demographics.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({
        respondent_id:  state.respondentId,
        session_token:  state.sessionToken,
        age:            age,
        gender:         gender,
        monthly_income: income
      })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.success) {
        window.location.href = window.VL.baseUrl + '/respondent/perception.php?token=' + encodeURIComponent(token);
      } else {
        throw new Error(data.message || 'Failed to save.');
      }
    })
    .catch(function(err) {
      btn.disabled    = false;
      btn.textContent = 'Next';
      Swal.fire({
        icon:               'error',
        title:              'Error',
        text:               err.message || 'Something went wrong. Please try again.',
        background:         '#0e0e0e',
        color:              '#fff',
        confirmButtonColor: '#69B900'
      });
    });
  }

  VLSurvey.init(token).then(function() {
    var state = VLSurvey.getState();
    if (!state || !state.respondentId) {
      window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
    }
  }).catch(function() {
    window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
  });
</script>
</body>
</html>