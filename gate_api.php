<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || empty($in)) $in = $_POST;
$sid = trim((string)($in['student_id'] ?? $_GET['student_id'] ?? ''));
$rawDir = strtoupper(trim((string)($in['direction'] ?? $in['status'] ?? $_GET['direction'] ?? 'AUTO')));

if ($sid === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'student_id required']);
    exit;
}

if (in_array($rawDir, ['ENTRY', 'EXIT'], true)) {
    $dir = $rawDir;
} else {
    $last = $pdo->prepare("SELECT direction FROM attendance_logs WHERE student_id = :s ORDER BY id DESC LIMIT 1");
    $last->execute([':s' => $sid]);
    $prev = strtoupper((string)$last->fetchColumn());
    $dir = ($prev === 'ENTRY') ? 'EXIT' : 'ENTRY';
}

$pdo->prepare("INSERT INTO attendance_logs (student_id, direction) VALUES (:s, :d)")->execute([':s' => $sid, ':d' => $dir]);
$st = $pdo->prepare("SELECT full_name, parent_psid, parent_email FROM students WHERE student_id = :s LIMIT 1");
$st->execute([':s' => $sid]);
$row = $st->fetch() ?: [];
$sname = trim((string)($row['full_name'] ?? '')) ?: ("Student #" . $sid);

$ps = $pdo->prepare("SELECT DISTINCT psid FROM parent_registrations WHERE student_id = :s AND psid != ''");
$ps->execute([':s' => $sid]);
$psids = $ps->fetchAll(PDO::FETCH_COLUMN);
if (!empty($row['parent_psid']) && !in_array($row['parent_psid'], $psids, true)) {
    $psids[] = $row['parent_psid'];
}

$em = $pdo->prepare("SELECT DISTINCT email FROM email_registrations WHERE student_id = :s AND email != ''");
$em->execute([':s' => $sid]);
$emails = $em->fetchAll(PDO::FETCH_COLUMN);
if (!empty($row['parent_email']) && !in_array($row['parent_email'], $emails, true)) {
    $emails[] = $row['parent_email'];
}

$msg = "SorSU VDES Gate Alert: {$sname} (ID: {$sid}) recorded {$dir} at " . date('M d, Y h:i A') . ".";
$sent = [];
$errors = [];

$psids = [];
foreach ($psids as $pid) {
    $pid = trim((string)$pid);
    if ($pid === '') continue;
    $res = sendMessengerText($pid, $msg);
    if (($res['code'] ?? 0) >= 200 && ($res['code'] ?? 0) < 300) {
        $sent[] = $pid;
    } else {
        $errors[] = ['psid' => $pid, 'result' => $res];
    }
}

$emailResult = null;
$emailsSent = 0;
if (!empty($emails)) {
    $emailResult = sendEmailAlerts($emails, $sname, $dir, $msg);
    if (($emailResult['code'] ?? 0) >= 200 && ($emailResult['code'] ?? 0) < 300) {
        $emailsSent = count($emails);
    } else {
        $errors[] = ['email_batch' => $emails, 'result' => $emailResult];
    }
}

echo json_encode([
    'ok' => true,
    'student_id' => $sid,
    'student_name' => $sname,
    'direction' => $dir,
    'alerts_sent' => count($sent) + $emailsSent,
    'sent_to' => $sent,
    'emails_sent_to' => $emails,
    'errors' => $errors
]);
