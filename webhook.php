<?php
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $mode = $_GET["hub_mode"] ?? $_GET["hub.mode"] ?? "";
    $token = $_GET["hub_verify_token"] ?? $_GET["hub.verify_token"] ?? "";
    $challenge = $_GET["hub_challenge"] ?? $_GET["hub.challenge"] ?? "";
    $expected = defined("VERIFY_TOKEN") ? VERIFY_TOKEN : "vdes_secret_2026";
    if ($mode === "subscribe" && $token === $expected) {
        http_response_code(200);
        echo $challenge;
    } else {
        http_response_code(403);
        echo "Forbidden";
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $raw = file_get_contents("php://input");
    file_put_contents("webhook_log.txt", date("Y-m-d H:i:s") . " " . $raw . PHP_EOL, FILE_APPEND);
    $data = json_decode($raw, true);

    foreach (($data["entry"] ?? []) as $entry) {
        foreach (($entry["messaging"] ?? []) as $event) {
            $senderId = $event["sender"]["id"] ?? "";
            $text = trim($event["message"]["text"] ?? "");
            if (!$senderId || !$text) continue;

            if (preg_match("/^REGISTER\s+([A-Za-z0-9\-]+)(?:\s+(.+))?$/i", $text, $m)) {
                $sid = trim($m[1]);
                $name = trim($m[2] ?? "Student");
                $db = new PDO("sqlite:" . DB_PATH);
                $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $st = $db->prepare("SELECT full_name FROM students WHERE student_id = ?");
                $st->execute([$sid]);
                $row = $st->fetch(PDO::FETCH_ASSOC);

                if ($row) {
                    $db->prepare("UPDATE students SET parent_psid = ? WHERE student_id = ?")->execute([$senderId, $sid]);
                    $reply = "✅ SorSU VDES Alert Linked! You will now receive gate alerts for {$row["full_name"]} ({$sid}).";
                } else {
                    $db->prepare("INSERT INTO students (student_id, full_name, parent_psid) VALUES (?, ?, ?)")->execute([$sid, $name, $senderId]);
                    $reply = "✅ Registered & Linked! {$name} ({$sid}) added to SorSU VDES Gate System.";
                }
            } else {
                $reply = "🏫 SorSU VDES Gate Alert System\nTo link your Messenger account, reply:\nREGISTER 24000001 John Paul Esco";
            }

            $pageToken = defined("PAGE_ACCESS_TOKEN") ? PAGE_ACCESS_TOKEN : (defined("META_PAGE_TOKEN") ? META_PAGE_TOKEN : "");
            if ($pageToken) {
                $ch = curl_init("https://graph.facebook.com/v21.0/me/messages?access_token=" . urlencode($pageToken));
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                    "recipient" => ["id" => $senderId],
                    "message" => ["text" => $reply]
                ]));
                $res = curl_exec($ch);
                file_put_contents("webhook_log.txt", "REPLY: " . $res . PHP_EOL, FILE_APPEND);
                curl_close($ch);
            }
        }
    }
    http_response_code(200);
    echo "EVENT_RECEIVED";
}
