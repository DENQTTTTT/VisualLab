<?php
// ============================================================
// VISUALLAB — SESSION MANAGEMENT
// ============================================================

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

function set_user_session(array $user): void {
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['fullname']  = $user['fullname'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['picture']   = $user['profile_picture'] ?? null;
}

function destroy_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function current_user_id(): int {
    return (int) ($_SESSION['user_id'] ?? 0);
}

function current_user_name(): string {
    return $_SESSION['fullname'] ?? '';
}

function current_user_email(): string {
    return $_SESSION['email'] ?? '';
}

function current_user_picture(): ?string {
    return $_SESSION['picture'] ?? null;
}