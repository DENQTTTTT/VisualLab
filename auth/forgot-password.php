<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>VisualLab — Forgot Password</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    html { font-size: 16px; }

    body {
      font-family: 'Inter', sans-serif;
      background: #000;
      color: #fff;
      min-height: 100vh;
      min-height: 100dvh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: clamp(80px, 10vw, 100px) clamp(16px, 5vw, 40px) clamp(32px, 5vw, 48px);
    }

    .brand {
      position: fixed;
      top: clamp(16px, 3vw, 32px);
      left: clamp(16px, 4vw, 48px);
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      z-index: 10;
    }
    .brand img { height: clamp(24px, 4vw, 36px); width: auto; }
    .brand-text {
      font-size: clamp(14px, 2vw, 18px);
      font-weight: 900;
      letter-spacing: 0.06em;
      color: #fff;
      text-transform: uppercase;
    }

    .page { width: 100%; max-width: min(460px, 100%); }

    .card {
      width: 100%;
      background: #141414;
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: clamp(10px, 2vw, 16px);
      padding: clamp(24px, 5vw, 40px) clamp(20px, 5vw, 36px);
      box-shadow: 0 24px 60px rgba(0,0,0,0.5);
      animation: fadeUp 0.4s ease;
    }

    .card h1 {
      font-size: clamp(20px, 5vw, 28px);
      font-weight: 900;
      text-align: center;
      margin-bottom: 6px;
      line-height: 1.15;
    }

    .subtitle {
      font-size: clamp(12px, 1.8vw, 14px);
      color: rgba(255,255,255,0.6);
      text-align: center;
      line-height: 1.6;
      margin-bottom: clamp(20px, 4vw, 28px);
    }

    .input-field {
      display: block;
      width: 100%;
      padding: clamp(10px, 2vw, 13px) clamp(12px, 2vw, 15px);
      margin-bottom: clamp(8px, 1.5vw, 12px);
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.09);
      border-radius: 8px;
      color: #fff;
      font-size: clamp(13px, 1.8vw, 14px);
      font-family: inherit;
      outline: none;
      transition: border-color 0.2s;
      -webkit-appearance: none;
    }
    .input-field:focus { border-color: rgba(255,255,255,0.3); }
    .input-field::placeholder { color: rgba(255,255,255,0.38); }

    .form-button {
      width: 100%;
      padding: clamp(11px, 2vw, 13px);
      border: none;
      border-radius: 8px;
      font-size: clamp(13px, 1.8vw, 14px);
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
      background: #242424;
      color: #fff;
      box-shadow: inset 0 0 0 1px rgba(255,255,255,0.1);
      transition: opacity 0.2s, transform 0.15s;
      margin-top: 4px;
    }
    .form-button:hover { opacity: 0.85; transform: translateY(-1px); }
    .form-button:active { transform: translateY(0); opacity: 1; }
    .form-button:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

    .back-line {
      margin-top: clamp(16px, 3vw, 22px);
      font-size: clamp(12px, 1.7vw, 13px);
      color: rgba(255,255,255,0.55);
      text-align: center;
    }
    .back-line a { color: #fff; font-weight: 700; text-decoration: none; }
    .back-line a:hover { text-decoration: underline; }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    @media (hover: none) {
      .form-button { padding: 14px; }
      .input-field { padding: 13px 14px; font-size: 16px; }
    }
    @media (max-width: 400px) {
      body { padding-top: 72px; padding-left: 12px; padding-right: 12px; }
      .card { padding: 22px 16px; }
    }
    @media (max-width: 320px) {
      .card { padding: 18px 12px; border-radius: 10px; }
      .card h1 { font-size: 18px; }
    }
    @media (min-width: 1200px) { .page { max-width: 480px; } }
  </style>
</head>
<body>

  <a href="../index.php" class="brand">
    <img src="../assets/images/logo.png" alt="VisualLab"
         onerror="this.style.display='none'; this.nextElementSibling.style.display='block'">
    <span class="brand-text" style="display:none">VISUALLAB</span>
  </a>

  <div class="page">
    <div class="card">
      <h1>Forgot Password?</h1>
      <p class="subtitle">Enter your email and we'll send you a link to reset your password.</p>

      <input type="email" id="email" class="input-field"
             placeholder="Enter your email address"
             autocomplete="email">

      <button class="form-button" id="btnSubmit">Send Reset Link</button>

      <p class="back-line">Remembered it? <a href="<?= BASE_URL ?>/auth/login.php">Sign in</a></p>
    </div>
  </div>

  <script>
    const BASE_URL = '<?= BASE_URL ?>';
    const CSRF     = '<?= csrf_token() ?>';

    document.getElementById('btnSubmit').addEventListener('click', async () => {
      const email = document.getElementById('email').value.trim();

      if (!email) {
        Swal.fire({ icon: 'warning', title: 'Email required', text: 'Please enter your email address.', background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
        return;
      }

      const btn = document.getElementById('btnSubmit');
      btn.disabled = true;
      btn.textContent = 'Sending...';

      let rawText = '';

      try {
        const res = await fetch(BASE_URL + '/api/send-reset-email.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email, csrf_token: CSRF })
        });

        rawText = await res.text();
        const data = JSON.parse(rawText);

        if (data.success) {
          Swal.fire({ icon: 'success', title: 'Check your email', text: 'If that email is registered, a reset link has been sent.', background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
          document.getElementById('email').value = '';
        } else {
          Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Something went wrong.', background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
        }
      } catch (err) {
        Swal.fire({ icon: 'error', title: 'Something went wrong', text: 'Please try again later.', background: '#0e0e0e', color: '#fff', confirmButtonColor: '#69B900' });
      } finally {
        btn.disabled = false;
        btn.textContent = 'Send Reset Link';
      }
    });
  </script>
</body>
</html>