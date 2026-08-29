<?php
// ============================================================
// VISUALLAB — AUTH FUNCTIONS + GUARD
// ============================================================

require_once __DIR__ . '/config.php';   // ← ADD (must be first)
require_once __DIR__ . '/session.php';  // needs config
require_once __DIR__ . '/db.php';       // needs config
require_once __DIR__ . '/helpers.php';  // ← ADD (needs session)

// ── Guard — call at top of every researcher page ──
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit();
    }
}

// ── Register new researcher ──
function register_user(string $fullname, string $email, string $password): array {
    $db = get_db();

    // Check duplicate email
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        return ['success' => false, 'message' => 'Email is already registered.'];
    }
    $stmt->close();

    $hashed = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $db->prepare('INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $fullname, $email, $hashed);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => 'Account created successfully.'];
    }

    $stmt->close();
    return ['success' => false, 'message' => 'Registration failed. Please try again.'];
}

// ── Login researcher ──
function login_user(string $email, string $password): array {
    $db = get_db();

    $stmt = $db->prepare('SELECT id, fullname, email, password, profile_picture FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    set_user_session($user);
    return ['success' => true, 'message' => 'Login successful.'];
}

// ── Update profile picture ──
function update_profile_picture(int $user_id, string $path): bool {
    $db  = get_db();
    $stmt = $db->prepare('UPDATE users SET profile_picture = ? WHERE id = ?');
    $stmt->bind_param('si', $path, $user_id);
    $ok  = $stmt->execute();
    $stmt->close();

    if ($ok) {
        $_SESSION['picture'] = $path;
    }

    return $ok;
}

// ── Update password ──
function update_password(int $user_id, string $current, string $new_pass): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();
    $stmt->close();

    if (!password_verify($current, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect.'];
    }

    $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
    $stmt   = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
    $stmt->bind_param('si', $hashed, $user_id);
    $ok     = $stmt->execute();
    $stmt->close();

    return $ok
        ? ['success' => true,  'message' => 'Password updated successfully.']
        : ['success' => false, 'message' => 'Failed to update password.'];
}