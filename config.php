<?php
define("DB_PATH", "/tmp/vdes.db");
define("VERIFY_TOKEN", "vdes_secret_2026");
define("PAGE_ACCESS_TOKEN", "EAAVGfhloOo8BTMmTZCs1ysOPV9vgacsFezSVR9Ee8ZA5wueJ5PVo36cndfznr6FTOr4qBA3HEQNzzuLYiJke4yiJ89ulHZAvd6IdZBenvSndkAbOC3uZCMgjOfHEFvCDY09OUj07NtYVFrso2lpHqcQpSnQ71t7jD5VH13WTXGawCot7aCf6RR2QZC3ZAxdZCC1EwMiSwQZDZD");
define("META_PAGE_TOKEN", PAGE_ACCESS_TOKEN);

function getDB() {
    $db = new PDO("sqlite:" . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec("
        CREATE TABLE IF NOT EXISTS students (
            student_id TEXT PRIMARY KEY,
            name TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS parent_registrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT NOT NULL,
            psid TEXT NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(student_id, psid)
        );
        CREATE TABLE IF NOT EXISTS gate_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id TEXT NOT NULL,
            direction TEXT NOT NULL,
            scanned_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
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
