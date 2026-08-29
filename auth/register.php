<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/researcher/dashboard.php');
}

$error = '';

if (is_post()) {
    $fullname = trim($_POST['fullname']  ?? '');
    $email    = trim($_POST['email']     ?? '');
    $password = trim($_POST['password']  ?? '');
    $confirm  = trim($_POST['confirm']   ?? '');

    if (empty($fullname) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $result = register_user($fullname, $email, $password);
        if ($result['success']) {
            redirect(BASE_URL . '/auth/login.php?registered=1');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VisualLab — Create Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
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

        .error-msg {
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.3);
            color: #f87171;
            font-size: 13px;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 14px;
            text-align: center;
        }

        .success-msg {
            background: rgba(0,232,122,0.1);
            border: 1px solid rgba(0,232,122,0.3);
            color: #00E87A;
            font-size: 13px;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 14px;
            text-align: center;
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

        /* Password wrap */
        .pw-wrap {
            position: relative;
            margin-bottom: clamp(8px, 1.5vw, 12px);
        }
        .pw-wrap .input-field {
            margin-bottom: 0;
            padding-right: 44px;
        }
        .pw-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,0.35);
            transition: color 0.2s;
        }
        .pw-toggle:hover { color: rgba(255,255,255,0.7); }
        .pw-toggle svg { width: 18px; height: 18px; display: block; }
        .pw-toggle .icon-hide { display: none; }
        .pw-toggle.showing .icon-show { display: none; }
        .pw-toggle.showing .icon-hide { display: block; }

        /* Strength bar */
        .strength-wrap {
            margin-top: 6px;
            margin-bottom: clamp(8px, 1.5vw, 12px);
        }
        .strength-bar {
            height: 4px;
            background: rgba(255,255,255,0.08);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 4px;
        }
        .strength-fill {
            height: 100%;
            width: 0%;
            border-radius: 4px;
            transition: width 0.3s, background 0.3s;
        }
        .strength-label {
            font-size: 12px;
            color: rgba(255,255,255,0.4);
        }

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

        .signin-line {
            margin-top: clamp(16px, 3vw, 22px);
            font-size: clamp(12px, 1.7vw, 13px);
            color: rgba(255,255,255,0.55);
            text-align: center;
        }
        .signin-line a { color: #fff; font-weight: 700; text-decoration: none; }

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
            <h1>Sign Up</h1>
            <p class="subtitle">Create your account to start testing</p>

            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
                <div class="success-msg">Account created! Please sign in.</div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <input type="text" name="fullname" class="input-field"
                       placeholder="Full name"
                       value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                       autocomplete="name" required>

                <input type="email" name="email" class="input-field"
                       placeholder="Enter your email address"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       autocomplete="email" required>

                <!-- Password with toggle -->
                <div class="pw-wrap">
                    <input type="password" name="password" id="pwRegister" class="input-field"
                           placeholder="Password (min. 8 characters)"
                           autocomplete="new-password" required>
                    <button type="button" class="pw-toggle" id="toggleRegister" aria-label="Toggle password visibility">
                        <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                </div>

                <!-- Strength bar -->
                <div class="strength-wrap">
                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                    <span class="strength-label" id="strengthLabel"></span>
                </div>

                <!-- Confirm password with toggle -->
                <div class="pw-wrap">
                    <input type="password" name="confirm" id="pwConfirm" class="input-field"
                           placeholder="Confirm password"
                           autocomplete="new-password" required>
                    <button type="button" class="pw-toggle" id="toggleConfirm" aria-label="Toggle confirm password visibility">
                        <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                </div>

                <button type="submit" class="form-button">Create Account</button>
            </form>

            <p class="signin-line">Already have an account? <a href="login.php">Sign in</a></p>
        </div>
    </div>

    <script>
        // ── Password toggles ──
        function setupToggle(btnId, inputId) {
            document.getElementById(btnId).addEventListener('click', function () {
                const input = document.getElementById(inputId);
                const isText = input.type === 'text';
                input.type = isText ? 'password' : 'text';
                this.classList.toggle('showing', !isText);
            });
        }
        setupToggle('toggleRegister', 'pwRegister');
        setupToggle('toggleConfirm',  'pwConfirm');

        // ── Strength bar ──
        document.getElementById('pwRegister').addEventListener('input', function () {
            const val   = this.value;
            const fill  = document.getElementById('strengthFill');
            const label = document.getElementById('strengthLabel');
            let score   = 0;

            if (val.length >= 8)          score++;
            if (/[A-Z]/.test(val))        score++;
            if (/[0-9]/.test(val))        score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const levels = [
                { w: '0%',   c: 'transparent',          t: '' },
                { w: '25%',  c: '#f87171',              t: 'Weak' },
                { w: '50%',  c: '#f59e0b',              t: 'Fair' },
                { w: '75%',  c: '#3b82f6',              t: 'Good' },
                { w: '100%', c: 'rgba(0,232,122,0.85)', t: 'Strong' },
            ];

            fill.style.width      = levels[score].w;
            fill.style.background = levels[score].c;
            label.textContent     = levels[score].t;
            label.style.color     = levels[score].c;
        });
    </script>
</body>
</html>