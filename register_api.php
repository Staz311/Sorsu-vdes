<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || empty($in)) $in = $_POST;

$token = trim((string)($in['token'] ?? $_GET['token'] ?? ''));
if ($token !== VERIFY_TOKEN) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid token']);
    exit;
}

$sid   = trim((string)($in['student_id'] ?? ''));
$name  = trim((string)($in['full_name'] ?? ''));
$email = strtolower(trim((string)($in['email'] ?? '')));

if ($sid === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Valid student_id, full_name, and email are required']);
    exit;
}

try {
    $pdo = getDB();
    $pdo->prepare("
        INSERT INTO students (student_id, full_name, parent_email)
        VALUES (:s, :n, :e)
        ON CONFLICT(student_id) DO UPDATE SET
            full_name = excluded.full_name,
            parent_email = excluded.parent_email
    ")->execute([':s' => $sid, ':n' => $name, ':e' => $email]);

    $pdo->prepare("INSERT OR IGNORE INTO email_registrations (student_id, email) VALUES (:s, :e)")
        ->execute([':s' => $sid, ':e' => $email]);

    echo json_encode(['ok' => true, 'student_id' => $sid, 'full_name' => $name, 'email' => $email]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
