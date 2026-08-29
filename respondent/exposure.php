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
<title>View Ads – VisuaLab</title>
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
    height: 100%;
    overflow: hidden;
    background: var(--bg);
    color: #fff;
    font-family: 'Inter', sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  .page {
    height: 100vh;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    padding: 20px 16px 16px;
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
    min-height: 0;
  }

  .header {
    flex-shrink: 0;
    margin-bottom: 14px;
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
    margin-bottom: 14px;
    text-decoration: none;
    transition: background 0.2s;
  }

  .btn-back:hover { background: #1a1a1a; }

  .btn-back svg {
    width: 16px;
    height: 16px;
    color: #fff;
  }

  .page-title {
    font-size: 17px;
    font-weight: 700;
    color: #fff;
    line-height: 1.35;
    margin-bottom: 4px;
  }

  .page-subtitle {
    font-size: 12px;
    color: #555;
    line-height: 1.4;
  }

  .ads-grid {
    flex: 1;
    min-height: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 14px;
  }

  .ads-grid.count-3 .ad-item:last-child {
    grid-column: 1 / -1;
    max-width: calc(50% - 5px);
    margin: 0 auto;
    width: 100%;
  }

  .ads-grid.count-1 .ad-item {
    grid-column: 1 / -1;
    max-width: 100%;
  }

  .ad-item {
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid var(--border);
    background: #0a0a0a;
    cursor: pointer;
    min-height: 0;
    display: flex;
    flex-direction: column;
    transition: border-color 0.2s, transform 0.15s;
    -webkit-tap-highlight-color: transparent;
  }

  .ad-item:active { transform: scale(0.97); }
  .ad-item:hover  { border-color: #333; }

  .ad-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    flex: 1;
    min-height: 0;
  }

  .ad-badge {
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

  .ad-zoom-hint {
    position: absolute;
    bottom: 7px;
    right: 7px;
    background: rgba(0,0,0,0.6);
    border-radius: 5px;
    padding: 3px 5px;
    display: flex;
    align-items: center;
    gap: 3px;
    opacity: 0.7;
    pointer-events: none;
  }

  .ad-zoom-hint svg {
    width: 11px;
    height: 11px;
    color: #fff;
  }

  .ad-zoom-hint span {
    font-size: 9px;
    color: #fff;
    font-weight: 500;
  }

  .btn-next {
    flex-shrink: 0;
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
  }

  .btn-next:hover  { opacity: 0.9; }
  .btn-next:active { transform: scale(0.98); }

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

  .state-msg svg {
    width: 36px;
    height: 36px;
    color: #333;
  }

  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.92);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    animation: modalIn 0.2s ease both;
  }

  .modal-overlay.open { display: flex; }

  @keyframes modalIn {
    from { opacity: 0; }
    to   { opacity: 1; }
  }

  .modal-inner {
    position: relative;
    max-width: 480px;
    width: 100%;
    animation: modalScale 0.22s ease both;
  }

  @keyframes modalScale {
    from { transform: scale(0.93); opacity: 0; }
    to   { transform: scale(1);    opacity: 1; }
  }

  .modal-img {
    width: 100%;
    border-radius: 14px;
    display: block;
    max-height: 80vh;
    object-fit: contain;
  }

  .modal-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    width: 30px;
    height: 30px;
    background: var(--green);
    color: #000;
    font-size: 13px;
    font-weight: 800;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .modal-close {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 32px;
    height: 32px;
    background: rgba(0,0,0,0.7);
    border: 1px solid #333;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #fff;
    transition: background 0.2s;
  }

  .modal-close:hover { background: rgba(255,255,255,0.1); }

  .modal-close svg {
    width: 14px;
    height: 14px;
  }

  @media (min-width: 640px) {
    .page {
      max-width: 480px;
      padding: 28px 24px 20px;
    }
  }
</style>
</head>
<body>
<div class="page">
  <div class="page-inner">

    <div class="header">
      <a href="javascript:history.back()" class="btn-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6"/>
        </svg>
      </a>
      <h1 class="page-title">Please view the following advertisements carefully.</h1>
      <p class="page-subtitle">Tap any image to view it in full. Take your time to observe each design.</p>
    </div>

    <div class="ads-grid" id="adsList">
      <div class="state-msg">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <circle cx="12" cy="12" r="10"/>
          <path d="M12 6v6l4 2"/>
        </svg>
        Loading advertisements...
      </div>
    </div>

    <button class="btn-next" onclick="goNext()">Next</button>

  </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modalOverlay" onclick="closeModal(event)">
  <div class="modal-inner" id="modalInner">
    <img src="" alt="" class="modal-img" id="modalImg">
    <div class="modal-badge" id="modalBadge"></div>
    <button class="modal-close" onclick="closeModal()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="18" y1="6" x2="6" y2="18"/>
        <line x1="6" y1="6" x2="18" y2="18"/>
      </svg>
    </button>
  </div>
</div>

<script>
  window.VL = { baseUrl: '<?= BASE_URL ?>' };
</script>
<script src="<?= BASE_URL ?>/assets/js/survey.js"></script>
<script>
  const token = '<?= htmlspecialchars($token, ENT_QUOTES) ?>';

  // ── Fix: was pointing to demographics.php (wrong) → perception.php (correct)
function goNext() {
    window.location.href = window.VL.baseUrl + '/respondent/demographics.php?token=' + encodeURIComponent(token);
}
  function openModal(imageUrl, label) {
    const overlay  = document.getElementById('modalOverlay');
    const img      = document.getElementById('modalImg');
    const badge    = document.getElementById('modalBadge');
    img.src        = imageUrl;
    img.alt        = 'Advertisement ' + label;
    badge.textContent = label;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(e) {
    if (e && e.target !== document.getElementById('modalOverlay') &&
        !e.target.closest('.modal-close')) {
      return;
    }
    document.getElementById('modalOverlay').classList.remove('open');
    document.body.style.overflow = '';
  }

  function renderAds() {
    const state = VLSurvey.getState();

    if (!state || !state.respondentId) {
      window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
      return;
    }

    const list = document.getElementById('adsList');
    let ads    = (state.ads || []).slice(); // copy

    // ── Randomize Ad Order: if OFF (0), sort ads by label A→B→C→D
    if (!state.randomize_ad_order) {
      ads.sort(function(a, b) {
        return a.label < b.label ? -1 : a.label > b.label ? 1 : 0;
      });
    }
    // If ON (1), fetch-study.php already shuffled them — use as-is

    if (!ads.length) {
      list.innerHTML = `
        <div class="state-msg">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
          </svg>
          No advertisements found for this study.
        </div>`;
      return;
    }

    list.classList.add('count-' + ads.length);

    list.innerHTML = ads.map(function(ad) {
      return `
        <div class="ad-item" onclick="openModal('${ad.image_url}', '${ad.label}')">
          <div class="ad-badge">${ad.label}</div>
          <img src="${ad.image_url}" alt="Advertisement ${ad.label}" loading="lazy">
          <div class="ad-zoom-hint">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/>
              <line x1="21" y1="21" x2="16.65" y2="16.65"/>
              <line x1="11" y1="8" x2="11" y2="14"/>
              <line x1="8" y1="11" x2="14" y2="11"/>
            </svg>
            <span>Tap to zoom</span>
          </div>
        </div>
      `;
    }).join('');
  }

  VLSurvey.init(token).then(function() {
    renderAds();
  }).catch(function() {
    window.location.href = window.VL.baseUrl + '/respondent/consent.php?token=' + encodeURIComponent(token);
  });
</script>
</body>
</html>