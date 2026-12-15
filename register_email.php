<?php
require_once "config.php";
header('Content-Type: application/json');

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$token     = trim($data['token'] ?? '');
$studentId = trim($data['student_id'] ?? $data['id'] ?? '');
$fullName  = trim($data['full_name'] ?? $data['student_name'] ?? $data['name'] ?? 'Student');
$email     = trim($data['parent_email'] ?? $data['email'] ?? '');

if ($token !== '' && defined('GAS_TOKEN') && $token !== GAS_TOKEN) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid token']);
    exit;
}

if ($studentId === '' || $email === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'student_id and email are required']);
    exit;
}

try {
    $db = getDB();

    $stmt = $db->prepare("
        INSERT INTO students (student_id, full_name, parent_email)
        VALUES (:sid, :name, :email)
        ON CONFLICT(student_id) DO UPDATE SET
            full_name = CASE WHEN excluded.full_name != '' AND excluded.full_name != 'Student' THEN excluded.full_name ELSE students.full_name END,
            parent_email = excluded.parent_email
    ");
    $stmt->execute([
        ':sid'   => $studentId,
        ':name'  => $fullName,
        ':email' => $email
    ]);

    $stmt2 = $db->prepare("
        INSERT OR IGNORE INTO email_registrations (student_id, email)
        VALUES (:sid, :email)
    ");
    $stmt2->execute([':sid' => $studentId, ':email' => $email]);

    echo json_encode([
        'ok'         => true,
        'student_id' => $studentId,
        'full_name'  => $fullName,
        'email'      => $email
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
