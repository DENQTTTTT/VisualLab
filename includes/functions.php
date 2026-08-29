<?php
// ============================================================
// VISUALLAB — HELPER FUNCTIONS
// ============================================================

require_once __DIR__ . '/db.php';

// ── Generate unique public token for study ──
function generate_token(): string {
    $db = get_db();
    do {
        $token = bin2hex(random_bytes(16));
        $stmt  = $db->prepare('SELECT id FROM studies WHERE public_token = ? LIMIT 1');
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
    } while ($exists);

    return $token;
}

// ── Generate respondent session token ──
function generate_session_token(): string {
    $db = get_db();
    do {
        $token = bin2hex(random_bytes(16));
        $stmt  = $db->prepare('SELECT id FROM respondents WHERE session_token = ? LIMIT 1');
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
    } while ($exists);

    return $token;
}

// ── Sanitize input ──
function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

// ── Handle image upload ──
function upload_ad_image(array $file, int $study_id, string $label): array {
    // Check upload error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error. Please try again.'];
    }

    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large. Maximum is 2MB.'];
    }

    // Check MIME type
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mime     = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_TYPES)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, WEBP allowed.'];
    }

    // Check extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT)) {
        return ['success' => false, 'message' => 'Invalid file extension.'];
    }

    // Build filename and path
    $filename  = 'study_' . $study_id . '_' . $label . '_' . time() . '.' . $ext;
    $dest      = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'message' => 'Failed to save image.'];
    }

    return ['success' => true, 'path' => 'uploads/ads/' . $filename];
}

// ── Delete ad image file ──
function delete_ad_image(string $path): void {
    $full = __DIR__ . '/../' . $path;
    if (file_exists($full)) {
        unlink($full);
    }
}

// ── Format date ──
function format_date(string $date): string {
    return date('M j, Y', strtotime($date));
}

// ── Time ago ──
function time_ago(string $datetime): string {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' year'  . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day'   . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour'  . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min'   . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'just now';
}

// ── Get study by token ──
function get_study_by_token(string $token): ?array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM studies WHERE public_token = ? LIMIT 1');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $study  = $result->fetch_assoc();
    $stmt->close();
    return $study ?: null;
}

// ── Get ads by study ──
function get_ads_by_study(int $study_id): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM advertisements WHERE study_id = ? ORDER BY design_label ASC');
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $ads    = [];
    while ($row = $result->fetch_assoc()) {
        $ads[$row['design_label']] = $row;
    }
    $stmt->close();
    return $ads;
}

// ── Get standard questions by section ──
function get_standard_questions(string $section): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM questions WHERE study_id IS NULL AND section = ? AND is_enabled = 1 ORDER BY order_index ASC');
    $stmt->bind_param('s', $section);
    $stmt->execute();
    $result    = $stmt->get_result();
    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
    $stmt->close();
    return $questions;
}

// ── Get all questions for a study ──
function get_study_questions(int $study_id): array {
    $db   = get_db();
    $stmt = $db->prepare('
        SELECT * FROM questions
        WHERE (study_id IS NULL OR study_id = ?)
        AND is_enabled = 1
        ORDER BY section ASC, order_index ASC
    ');
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $result    = $stmt->get_result();
    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
    $stmt->close();
    return $questions;
}

// ── Get total respondents for a study ──
function get_respondent_count(int $study_id): int {
    $db   = get_db();
    $stmt = $db->prepare('SELECT COUNT(*) as total FROM respondents WHERE study_id = ? AND is_submitted = 1');
    $stmt->bind_param('i', $study_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) $result['total'];
}

// ── JSON response helper for API ──
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}