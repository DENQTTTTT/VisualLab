<?php
// ============================================================
// VISUALLAB — UTILITY HELPERS
// ALL functions used across researcher + respondent pages.
// NO whitespace or BOM before this opening tag.
// ============================================================

// ── Redirect ─────────────────────────────────────────────
function redirect(string $url): void {
    header('Location: ' . $url);
    exit();
}

// ── Flash messages ───────────────────────────────────────
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ── CSRF token ───────────────────────────────────────────
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Request helpers ──────────────────────────────────────
function is_post(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// ── String helpers ───────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function truncate(string $text, int $limit = 60): string {
    if (mb_strlen($text) <= $limit) return $text;
    return mb_substr($text, 0, $limit - 1) . '…';
}

function format_date(string $date): string {
    try {
        return (new DateTime($date))->format('M j, Y');
    } catch (Exception $e) {
        return $date;
    }
}

function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)    return 'just now';
    if ($diff < 3600)  return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    return floor($diff / 86400) . ' days ago';
}

// ── Token generators ─────────────────────────────────────
function generate_token(): string {
    // 32-char hex — used as study public_token
    return bin2hex(random_bytes(16));
}

function generate_session_token(): string {
    // 40-char hex — used as respondent session_token
    return bin2hex(random_bytes(20));
}

// ── Status helpers ───────────────────────────────────────
function status_color(string $status): string {
    return match($status) {
        'published' => '#69B900',
        'draft'     => '#F59E0B',
        'closed'    => '#6B7280',
        'archived'  => '#444444',
        default     => '#888888',
    };
}

function status_label(string $status): string {
    return match($status) {
        'published' => 'Active',
        'draft'     => 'Draft',
        'closed'    => 'Closed',
        'archived'  => 'Archived',
        default     => ucfirst($status),
    };
}

// ── JSON response ────────────────────────────────────────
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit();
}

// ── Study / ad helpers ───────────────────────────────────
function get_study_by_token(string $token): ?array {
    $db   = get_db();
    $stmt = $db->prepare("SELECT * FROM studies WHERE public_token = ? LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result ?: null;
}

function get_ads_by_study(int $study_id): array {
    $db   = get_db();
    $stmt = $db->prepare("SELECT * FROM advertisements WHERE study_id = ? ORDER BY design_label ASC");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function get_study_questions(int $study_id): array {
    $db   = get_db();
    $stmt = $db->prepare("
        SELECT * FROM questions
        WHERE study_id = ? AND is_enabled = 1
        ORDER BY section, order_index ASC
    ");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function get_respondent_count(int $study_id): int {
    $db   = get_db();
    $stmt = $db->prepare("SELECT COUNT(*) FROM respondents WHERE study_id = ? AND is_submitted = 1");
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int)$count;
}

// ── Image upload helpers ─────────────────────────────────
function upload_ad_image(array $file, int $study_id, string $label): array {
    if (!defined('UPLOAD_DIR') || !defined('MAX_FILE_SIZE') || !defined('ALLOWED_TYPES') || !defined('ALLOWED_EXT')) {
        return ['success' => false, 'path' => '', 'message' => 'Upload constants not defined.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => '', 'message' => 'Upload error code: ' . $file['error']];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'path' => '', 'message' => 'File exceeds size limit.'];
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mime     = $finfo->file($file['tmp_name']);
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($mime, ALLOWED_TYPES, true) || !in_array($ext, ALLOWED_EXT, true)) {
        return ['success' => false, 'path' => '', 'message' => 'Invalid file type.'];
    }

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

    $filename = 'study_' . $study_id . '_' . strtoupper($label) . '_' . uniqid('', true) . '.' . $ext;
    $dest     = UPLOAD_DIR . $filename;
    $path     = 'uploads/ads/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'path' => '', 'message' => 'Failed to move uploaded file.'];
    }

    return ['success' => true, 'path' => $path, 'message' => 'Uploaded.'];
}

function delete_ad_image(string $path): void {
    if (!defined('UPLOAD_DIR')) return;
    $full = UPLOAD_DIR . basename($path);
    if (file_exists($full)) @unlink($full);
}