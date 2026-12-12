<?php
require_once __DIR__ . '/config.php';
$pdo = getDB();

$pdo->exec("CREATE TABLE IF NOT EXISTS students (student_id TEXT PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS parent_registrations (id INTEGER PRIMARY KEY AUTOINCREMENT, student_id TEXT NOT NULL, psid TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, UNIQUE(student_id, psid));");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '';
    $token = $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '';
    if ($mode === 'subscribe' && hash_equals(VERIFY_TOKEN, $token)) {
        http_response_code(200);
        echo $challenge;
    } else {
        http_response_code(403);
        echo 'Forbidden';
    }
    exit;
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
                sendMessengerText($psid, "SorSU VDES: Registered {$sname} (ID: {$sid}) for gate alerts.");
            } else {
                sendMessengerText($psid, "SorSU VDES: Send REGISTER <Student ID> <Full Name>");
            }
        }
    }
}
echo 'EVENT_RECEIVED';
