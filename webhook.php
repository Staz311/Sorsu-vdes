<?php
require_once __DIR__ . '/config.php';
$pdo = getDB();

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
                $pdo->prepare("INSERT INTO students (student_id, full_name, parent_psid) VALUES (:s, :n, :p) ON CONFLICT(student_id) DO UPDATE SET full_name = excluded.full_name, parent_psid = excluded.parent_psid")->execute([':s' => $sid, ':n' => $sname, ':p' => $psid]);
                $pdo->prepare("INSERT OR IGNORE INTO parent_registrations (student_id, psid) VALUES (:s, :p)")->execute([':s' => $sid, ':p' => $psid]);
                sendMessengerText($psid, "SorSU VDES: Registered {$sname} (ID: {$sid}) for gate alerts.");
            } else {
                sendMessengerText($psid, "SorSU VDES: Send REGISTER <Student ID> <Full Name>");
            }
        }
    }
}
echo 'EVENT_RECEIVED';
