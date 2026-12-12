<?php
define("DB_PATH", "/tmp/vdes.db");
define("VERIFY_TOKEN", "vdes_secret_2026");
define("GAS_EMAIL_URL", "https://script.google.com/macros/s/AKfycbxQjoCaxWuoHFN_nvKvC8WSNuSQZxGJ2-vDyxUBs4Zrva7vFA7osfKnHyTdWF7nBzHE/exec");
define("PAGE_ACCESS_TOKEN", "EAAVGfhloOo8BTMmTZCs1ysOPV9vgacsFezSVR9Ee8ZA5wueJ5PVo36cndfznr6FTOr4qBA3HEQNzzuLYiJke4yiJ89ulHZAvd6IdZBenvSndkAbOC3uZCMgjOfHEFvCDY09OUj07NtYVFrso2lpHqcQpSnQ71t7jD5VH13WTXGawCot7aCf6RR2QZC3ZAxdZCC1EwMiSwQZDZD");
define("META_PAGE_TOKEN", PAGE_ACCESS_TOKEN);

function getDB() {
    $db = new PDO("sqlite:" . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec("
        CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT UNIQUE NOT NULL,
            full_name TEXT NOT NULL,
            parent_psid TEXT DEFAULT '',
            parent_email TEXT DEFAULT ''
        );
        CREATE TABLE IF NOT EXISTS attendance_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT NOT NULL,
            direction TEXT NOT NULL,
            timestamp TEXT DEFAULT (datetime('now', 'localtime'))
        );
        CREATE TABLE IF NOT EXISTS parent_registrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT NOT NULL,
            psid TEXT NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(student_id, psid)
        );
        CREATE TABLE IF NOT EXISTS email_registrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT NOT NULL,
            email TEXT NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(student_id, email)
        );
        INSERT OR IGNORE INTO students (student_id, full_name, parent_psid, parent_email) VALUES
            ('24194000', 'Paul', '30063940336536529', ''),
            ('24000001', 'John Paul Esco', '30063940336536529', ''),
            ('24000002', 'Maria Clara Santos', '30063940336536529', '');
        INSERT OR IGNORE INTO parent_registrations (student_id, psid) VALUES
            ('24194000', '30063940336536529'),
            ('24000001', '30063940336536529'),
            ('24000002', '30063940336536529');
    ");
    return $db;
}

function sendMessengerText($psid, $text) {
    $url = "https://graph.facebook.com/v21.0/me/messages?access_token=" . urlencode(PAGE_ACCESS_TOKEN);
    $payload = json_encode([
        "recipient" => ["id" => (string)$psid],
        "message"   => ["text" => (string)$text]
    ]);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ["code" => $code, "response" => $resp];
}

function sendEmailAlerts($emails, $studentName, $direction, $message) {
    if (empty($emails) || !defined("GAS_EMAIL_URL") || GAS_EMAIL_URL === "") {
        return ["code" => 0, "response" => "No emails or GAS URL"];
    }
    $payload = json_encode([
        "token"        => VERIFY_TOKEN,
        "emails"       => array_values(array_unique($emails)),
        "student_name" => (string)$studentName,
        "direction"    => (string)$direction,
        "message"      => (string)$message
    ]);
    $ch = curl_init(GAS_EMAIL_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_POSTREDIR, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ["code" => $code, "response" => $resp];
}
