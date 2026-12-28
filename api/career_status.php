<?php
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
require_once '../config/db.php';

$tableCheck = $conn->query("SHOW TABLES LIKE 'career_settings'");
if (!$tableCheck || $tableCheck->num_rows === 0) {
    echo json_encode(['hiring_active' => false]);
    exit;
}

$res = $conn->query("SELECT setting_value FROM career_settings WHERE setting_key = 'hiring_active'");
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode(['hiring_active' => ($row['setting_value'] === '1')]);
} else {
    echo json_encode(['hiring_active' => false]);
}
