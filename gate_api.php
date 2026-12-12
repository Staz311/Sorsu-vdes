<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';
$pdo = $pdo ?? $db ?? null;
if (!$pdo instanceof PDO) { http_response_code(500); echo json_encode(['ok' => false, 'error' => 'DB error']); exit; }

$pdo->exec("CREATE TABLE IF NOT EXISTS students (student_id TEXT PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS parent_registrations (id INTEGER PRIMARY KEY AUTOINCREMENT, student_id TEXT NOT NULL, psid TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, UNIQUE(student_id, psid));
CREATE TABLE IF NOT EXISTS gate_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, student_id TEXT NOT NULL, direction TEXT NOT NULL, scanned_at TEXT DEFAULT CURRENT_TIMESTAMP);");

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || empty($in)) $in = $_POST;
$sid = trim((string)($in['student_id'] ?? $_GET['student_id'] ?? ''));
$dir = strtoupper(trim((string)($in['direction'] ?? $in['status'] ?? $_GET['direction'] ?? 'ENTRY')));
if (!in_array($dir, ['ENTRY', 'EXIT'], true)) $dir = 'ENTRY';
if ($sid === '') { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'student_id required']); exit; }

$pdo->prepare("INSERT INTO gate_logs (student_id, direction) VALUES (:s, :d)")->execute([':s' => $sid, ':d' => $dir]);
$st = $pdo->prepare("SELECT name FROM students WHERE student_id = :s LIMIT 1");
$st->execute([':s' => $sid]);
$sname = ($st->fetchColumn() ?: ("Student #" . $sid));

$ps = $pdo->prepare("SELECT DISTINCT psid FROM parent_registrations WHERE student_id = :s AND psid != ''");
$ps->execute([':s' => $sid]);
$psids = $ps->fetchAll(PDO::FETCH_COLUMN);

$tok = defined('PAGE_ACCESS_TOKEN') ? PAGE_ACCESS_TOKEN : (getenv('PAGE_ACCESS_TOKEN') ?: '');
$msg = "SorSU VDES Gate Alert: {$sname} (ID: {$sid}) recorded {$dir} at " . date('M d, Y h:i A') . ".";
$sent = [];

foreach ($psids as $pid) {
    $pid = trim((string)$pid);
    if ($pid === '' || $tok === '') continue;
    $ch = curl_init('https://graph.facebook.com/v21.0/me/messages?access_token=' . urlencode($tok));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['recipient' => ['id' => $pid], 'message' => ['text' => $msg]]), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300) $sent[] = $pid;
}
echo json_encode(['ok' => true, 'student_id' => $sid, 'student_name' => $sname, 'direction' => $dir, 'alerts_sent' => count($sent), 'sent_to' => $sent]);
