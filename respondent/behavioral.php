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
<title>Behavioral – VisuaLab</title>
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
    height: 100%;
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
    padding: 20px 16px 24px;
    max-width: 390px;
    margin: 0 auto;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .page-inner {
    animation: fadeUp 0.4s ease both;
    display: flex;
    flex-direction: column;
    flex: 1;
  }

  .top-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    flex-shrink: 0;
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
    text-decoration: none;
    transition: background 0.2s;
    flex-shrink: 0;
  }
  .btn-back:hover { background: #1a1a1a; }
  .btn-back svg { width: 16px; height: 16px; color: #fff; }

  .section-label {
    font-size: 12px;
    color: #555;
    font-weight: 500;
  }

  .question-counter {
    font-size: 12px;
    color: var(--green);
    font-weight: 600;
  }

  .question-block {
    display: none;
    flex-direction: column;
    flex: 1;
    animation: fadeUp 0.3s ease both;
  }

  .question-block.active { display: flex; }

  .question-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 18px 16px;
    margin-bottom: 16px;
    flex-shrink: 0;
  }

  .question-text {
    font-size: 18px;
    font-weight: 700;
    color: #fff;
    line-height: 1.4;
    margin-bottom: 8px;
  }

  .question-hint {
    font-size: 12px;
    color: #444;
  }

  .variants-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    flex: 1;
    margin-bottom: 16px;
  }

  .variant-item {
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    border: 2px solid var(--border);
    background: #0a0a0a;
    cursor: pointer;
    aspect-ratio: 3/4;
    transition: border-color 0.18s, transform 0.15s;
    -webkit-tap-highlight-color: transparent;
  }

  .variant-item:active { transform: scale(0.97); }

  .variant-item.selected {
    border-color: var(--green);
    box-shadow: 0 0 0 1px var(--green);
  }

  .variant-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .variant-badge {
    position: absolute;
    top: 8px;
    left: 8px;
    width: 24px;
    height: 24px;
    background: var(--green);
    color: #000;
    font-size: 11px;
    font-weight: 800;
    border-radius: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
  }

  .variant-check {
    display: none;
    position: absolute;
    bottom: 8px;
    right: 8px;
    width: 22px;
    height: 22px;
    background: var(--green);
    border-radius: 50%;
    align-items: center;
    justify-content: center;
    z-index: 2;
  }
  .variant-item.selected .variant-check { display: flex; }
  .variant-check svg { width: 12px; height: 12px; color: #000; }

  .rating-wrap {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    margin-bottom: 16px;
  }

  .rating-row {
    display: flex;
    gap: 8px;
    margin-bottom: 10px;
  }

  .rating-btn {
    flex: 1;
    padding: 14px 0;
    background: #111;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s, transform 0.1s;
    -webkit-tap-highlight-color: transparent;
    text-align: center;
  }

  .rating-btn:active { transform: scale(0.95); }

  .rating-btn.selected {
    background: var(--green);
    border-color: var(--green);
    color: #000;
  }

  .rating-labels {
    display: flex;
    justify-content: space-between;
    padding: 0 2px;
  }

  .rating-labels span {
    font-size: 11px;
    color: #555;
  }

  .btn-next {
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
    flex-shrink: 0;
    margin-top: auto;
  }

  .btn-next:disabled { opacity: 0.3; cursor: not-allowed; }
  .btn-next:not(:disabled):hover  { opacity: 0.9; }
  .btn-next:not(:disabled):active { transform: scale(0.98); }

  .state-msg {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: var(--muted);
    font-size: 13px;
    text-align: center;
  }

  @media (min-width: 640px) {
    .page { max-width: 480px; padding: 28px 24px 24px; }
  }
</style>
</head>
<body>
<div class="page">
  <div class="page-inner">

    <div class="top-bar">
      <a href="javascript:history.back()" class="btn-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6"/>
        </svg>
      </a>
      <span class="section-label">Section: Behavioral</span>
      <span class="question-counter" id="qCounter">Question 1 out of …</span>
    </div>

    <div id="questionsContainer" style="display:flex;flex-direction:column;flex:1;">
      <div class="state-msg">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
        </svg>
        Loading questions...
      </div>
    </div>

    <button class="btn-next" id="btnNext" disabled onclick="handleNext()">Next</button>

  </div>
</div>

<script>window.VL = { baseUrl: '<?= BASE_URL ?>' };</script>
<script src="<?= BASE_URL ?>/assets/js/survey.js"></script>
<script>
  const token    = '<?= htmlspecialchars($token, ENT_QUOTES) ?>';
  // ── Fix: was submit.php (wrong) → custom.php (correct flow)
  const NEXT_URL = window.VL.baseUrl + '/respondent/custom.php?token=';

  let questions  = [];
  let currentIdx = 0;
  let answers    = {};

  function getOrderedAds() {
    const state = VLSurvey.getState();
    const ads   = (state && state.ads) ? state.ads.slice() : [];
    if (!state || !state.randomize_options) {
      ads.sort(function(a, b) {
        return a.label < b.label ? -1 : a.label > b.label ? 1 : 0;
      });
    }
    return ads;
  }

  function buildVariantGrid(q) {
    const ads = getOrderedAds();
    return `
      <div class="variants-grid" id="vg_${q.id}">
        ${ads.map(function(ad) {
          return `
            <div class="variant-item" id="vi_${q.id}_${ad.label}"
                 onclick="selectVariant(${q.id}, '${ad.label}')">
              <div class="variant-badge">${ad.label}</div>
              <img src="${ad.image_url}" alt="Ad ${ad.label}" loading="lazy">
              <div class="variant-check">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                     stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="20 6 9 17 4 12"/>
                </svg>
              </div>
            </div>`;
        }).join('')}
      </div>`;
  }

  function buildRatingScale(q) {
    return `
      <div class="rating-wrap">
        <div class="rating-row" id="rr_${q.id}">
          ${[1,2,3,4,5].map(function(n) {
            return `<button class="rating-btn" id="rb_${q.id}_${n}"
                      onclick="selectRating(${q.id}, ${n})">${n}</button>`;
          }).join('')}
        </div>
        <div class="rating-labels">
          <span>Very Poor</span>
          <span>Excellent</span>
        </div>
      </div>`;
  }

  function renderQuestions(qs) {
    const container = document.getElementById('questionsContainer');

    // ── Fix: behavioral handles only its own questions now
    // custom.php handles custom questions separately
    questions = qs;

    if (!questions.length) {
      // 0 behavioral questions → skip straight to custom.php
      window.location.href = NEXT_URL + encodeURIComponent(token);
      return;
    }

    container.innerHTML = questions.map(function(q, i) {
      const isVariant = q.question_type === 'variant_selection';
      return `
        <div class="question-block${i === 0 ? ' active' : ''}" id="qb_${q.id}">
          <div class="question-card">
            <div class="question-text">${q.question_text}</div>
            <div class="question-hint">Please select one</div>
          </div>
          ${isVariant ? buildVariantGrid(q) : buildRatingScale(q)}
        </div>`;
    }).join('');

    updateCounter();
  }

  function updateCounter() {
    document.getElementById('qCounter').textContent =
      'Question ' + (currentIdx + 1) + ' out of ' + questions.length;
  }

  function selectVariant(qId, label) {
    const grid = document.getElementById('vg_' + qId);
    grid.querySelectorAll('.variant-item').forEach(function(el) {
      el.classList.remove('selected');
    });
    document.getElementById('vi_' + qId + '_' + label).classList.add('selected');
    answers[qId] = label;
    document.getElementById('btnNext').disabled = false;
  }

  function selectRating(qId, value) {
    for (var n = 1; n <= 5; n++) {
      document.getElementById('rb_' + qId + '_' + n).classList.remove('selected');
    }
    document.getElementById('rb_' + qId + '_' + value).classList.add('selected');
    answers[qId] = String(value);
    document.getElementById('btnNext').disabled = false;
  }

  function handleNext() {
    const q      = questions[currentIdx];
    const answer = answers[q.id];
    if (!answer) return;

    document.getElementById('btnNext').disabled = true;

    VLSurvey.saveAnswer(q.id, answer).then(function() {
      currentIdx++;
      if (currentIdx >= questions.length) {
        window.location.href = NEXT_URL + encodeURIComponent(token);
        return;
      }
      document.querySelectorAll('.question-block').forEach(function(el) {
        el.classList.remove('active');
      });
      document.getElementById('qb_' + questions[currentIdx].id).classList.add('active');
      updateCounter();
      document.getElementById('btnNext').disabled = !answers[questions[currentIdx].id];
    }).catch(function() {
      document.getElementById('btnNext').disabled = false;
      Swal.fire({
        icon: 'error', title: 'Error',
        text: 'Failed to save your answer. Please try again.',
        background: '#0e0e0e', color: '#fff',
        confirmButtonColor: '#69B900'
      });
    });
  }

  VLSurvey.init(token).then(function() {
    const state = VLSurvey.getState();
    if (!state || !state.respondentId) {
      window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
      return;
    }
    questions = VLSurvey.getQuestionsBySection('behavioral');
    renderQuestions(questions);
  }).catch(function() {
    window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
  });
</script>
</body>
</html>