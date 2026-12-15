<?php
date_default_timezone_set('Asia/Manila');

define('DB_PATH', '/tmp/vdes.db');
define('GAS_EMAIL_URL', 'YOUR_GAS_WEB_APP_URL');
    if (empty($emails) || strpos(GAS_EMAIL_URL, 'script.google.com') === false) {
    $ch = curl_init(GAS_EMAIL_URL);
define('GAS_TOKEN', 'vdes_secret_2026');

function getDB() {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $db->exec("CREATE TABLE IF NOT EXISTS students (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id TEXT UNIQUE NOT NULL,
        full_name TEXT NOT NULL,
        parent_psid TEXT DEFAULT '',
        parent_email TEXT DEFAULT ''
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS attendance_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id TEXT NOT NULL,
        direction TEXT NOT NULL,
        timestamp DATETIME DEFAULT (datetime('now', 'localtime'))
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS email_registrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id TEXT NOT NULL,
        email TEXT NOT NULL,
        created_at DATETIME DEFAULT (datetime('now', 'localtime')),
        UNIQUE(student_id, email)
    )");

    return $db;
}

function sendEmailAlerts(array $emails, string $studentName, string $direction, string $message) {
    if (empty($emails) || strpos(GAS_EMAIL_URL, 'script.google.com') === false) {
        return ['code' => 0, 'response' => 'No emails or invalid GAS URL'];
    }

    $payload = json_encode([
        'token'        => GAS_TOKEN,
        'emails'       => array_values($emails),
        'student_name' => $studentName,
        'direction'    => $direction,
        'message'      => $message
    ]);

    $ch = curl_init(GAS_EMAIL_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 15
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['code' => $httpCode, 'response' => $response];
}
