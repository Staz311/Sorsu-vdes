<?php
require_once "config.php";
header('Content-Type: application/json');

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$studentId = trim($data['student_id'] ?? $data['id'] ?? '');
$reqDir    = strtoupper(trim($data['direction'] ?? 'AUTO'));

if ($studentId === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'student_id is required']);
    exit;
}

try {
    $db = getDB();

    // Look up registered student name and parent email(s)
    $stStmt = $db->prepare("SELECT full_name, parent_email FROM students WHERE student_id = :sid LIMIT 1");
    $stStmt->execute([':sid' => $studentId]);
    $student = $stStmt->fetch();

    $studentName = ($student && trim($student['full_name']) !== '')
        ? trim($student['full_name'])
        : 'Unregistered Student';

    // Determine ENTRY or EXIT automatically if AUTO
    if ($reqDir === 'AUTO' || ($reqDir !== 'ENTRY' && $reqDir !== 'EXIT' && $reqDir !== 'IN' && $reqDir !== 'OUT')) {
        $lastStmt = $db->prepare("SELECT direction FROM attendance_logs WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
        $lastStmt->execute([':sid' => $studentId]);
        $lastDir = $lastStmt->fetchColumn();
        $direction = ($lastDir === 'ENTRY' || $lastDir === 'IN') ? 'EXIT' : 'ENTRY';
    } else {
        $direction = ($reqDir === 'IN' || $reqDir === 'ENTRY') ? 'ENTRY' : 'EXIT';
    }

    // Log the gate scan
    $insStmt = $db->prepare("INSERT INTO attendance_logs (student_id, direction) VALUES (:sid, :dir)");
    $insStmt->execute([':sid' => $studentId, ':dir' => $direction]);

    // Collect all registered parent emails for this student
    $emails = [];
    if ($student && !empty(trim($student['parent_email']))) {
        $emails[] = trim($student['parent_email']);
    }
    $regStmt = $db->prepare("SELECT email FROM email_registrations WHERE student_id = :sid");
    $regStmt->execute([':sid' => $studentId]);
    foreach ($regStmt->fetchAll() as $row) {
        if (!empty(trim($row['email'])) && !in_array(trim($row['email']), $emails, true)) {
            $emails[] = trim($row['email']);
        }
    }

    $emailsSent = 0;
    if (!empty($emails)) {
        $timeStr = date('g:i A');
        $dateStr = date('M j, Y');
        $actionText = ($direction === 'ENTRY') ? 'entered the campus' : 'exited the campus';
        $msg = "SorSU GATE ALERT\n"
             . "Student: {$studentName} ({$studentId})\n"
             . "Status: {$direction} ({$actionText})\n"
             . "Time: {$timeStr}\n"
             . "Date: {$dateStr}\n"
             . "— SorSU VDES Gate System";

        sendEmailAlerts($emails, $studentName, $direction, $msg);
        $emailsSent = count($emails);
    }

    echo json_encode([
        'ok'           => true,
        'student_id'   => $studentId,
        'student_name' => $studentName,
        'full_name'    => $studentName,
        'name'         => $studentName,
        'direction'    => $direction,
        'emails_sent'        => $emailsSent,
        'email_alerts_sent'  => $emailsSent,
        'alerts_sent'        => $emailsSent,
        'parent_alerts_sent' => $emailsSent,
        'notified_count'     => $emailsSent,
        'alert_count'        => $emailsSent
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
