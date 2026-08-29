<?php
// ============================================================
// VISUALLAB — DATABASE CONNECTION
// ============================================================

require_once __DIR__ . '/config.php';

function get_db(): mysqli {
    static $conn = null;

    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($conn->connect_error) {
            error_log('DB Connection failed: ' . $conn->connect_error);
            die(json_encode(['error' => 'Database connection failed.']));
        }

        $conn->set_charset(DB_CHARSET);
    }

    return $conn;
}