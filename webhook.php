<?php
require_once __DIR__ . '/config.php';
$pdo = $pdo ?? $db ?? null;
if (!$pdo instanceof PDO) { http_response_code(500); exit('DB error'); }

$pdo->exec("CREATE TABLE IF NOT EXISTS students (student_id TEXT PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS parent_registrations (id INTEGER PRIMARY KEY AUTOINCREMENT, student_id TEXT NOT NULL, psid TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, UNIQUE(student_id, psid));");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '';
    $token = $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '';
    $expected = defined('VERIFY_TOKEN') ? VERIFY_TOKEN : (getenv('VERIFY_TOKEN') ?: 'vdes_secret_2026');
    http_response_code(($mode === 'subscribe' && hash_equals($expected, $token)) ? 200 : 403);
    echo ($mode === 'subscribe' && hash_equals($expected, $token)) ? $challenge : 'Forbidden';
    exit;
}

function sendMsg(string $psid, string $text): void {
    $tok = defined('PAGE_ACCESS_TOKEN') ? PAGE_ACCESS_TOKEN : (getenv('PAGE_ACCESS_TOKEN') ?: '');
    if ($tok === '' || $psid === '') return;
    $ch = curl_init('https://graph.facebook.com/v21.0/me/messages?access_token=' . urlencode($tok));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['recipient' => ['id' => $psid], 'message' => ['text' => $text]]), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    curl_exec($ch);
    curl_close($ch);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (is_array($payload) && ($payload['object'] ?? '') === 'page') {
    foreach ($payload['entry'] ?? [] as $entry) {
        foreach ($entry['messaging'] ?? [] as $ev) {
            $psid = trim((string)($ev['sender']['id'] ?? ''));
            $txt = trim((string)($ev['message']['text'] ?? ''));
            if ($psid === '' || $txt === '') continue;
            if (preg_match('/^(?:REGISTER|REG)\s+([A-Za-z0-9_-]+)\s+(.+)$/iu', $txt, $m)) {
                $sid = trim($m[1]);
                $sname = preg_replace('/\s+/', ' ', trim($m[2]));
                $pdo->prepare("INSERT INTO students (student_id, name) VALUES (:s, :n) ON CONFLICT(student_id) DO UPDATE SET name = excluded.name")->execute([':s' => $sid, ':n' => $sname]);
                $pdo->prepare("INSERT OR IGNORE INTO parent_registrations (student_id, psid) VALUES (:s, :p)")->execute([':s' => $sid, ':p' => $psid]);
                sendMsg($psid, "SorSU VDES: Registered {$sname} (ID: {$sid}) for gate alerts.");
            } else {
                sendMsg($psid, "SorSU VDES: Send REGISTER <Student ID> <Full Name>");
            }
        }
    }
}
echo 'EVENT_RECEIVED';
