<?php
date_default_timezone_set('Asia/Manila');
// ============================================================
// VISUALLAB — CONFIG
// ============================================================

define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_NAME',     'visuallab_db');
define('DB_CHARSET',  'utf8mb4');

define('BASE_URL',    'http://localhost/visuallab');
define('UPLOAD_DIR',  __DIR__ . '/../uploads/ads/');
define('UPLOAD_URL',  BASE_URL . '/uploads/ads/');

define('MAX_FILE_SIZE',   5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES',   ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_EXT',     ['jpg', 'jpeg', 'png', 'webp']);

define('MAX_CUSTOM_QUESTIONS', 3);
define('SESSION_NAME', 'visuallab_session');

// Error reporting — set to 0 on production
error_reporting(E_ALL);
ini_set('display_errors', 1);