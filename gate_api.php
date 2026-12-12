<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json');
require_once 'config.php';

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$student_id = trim($input['student_id'] ?? '');
$direction  = strtoupper(trim($input['direction'] ?? ''));
$ts_raw     = trim($input['ts'] ?? gmdate('Y-m-d\TH:i:s\Z'));

if (empty($student_id) || !in_array($direction, ['IN', 'OUT'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid parameters']);
    exit;
}

try {
    $db = getDB();
    $dt = new DateTime($ts_raw, new DateTimeZone('UTC'));
    $utc_str = $dt->format('Y-m-d H:i:s');
    
    $dt_manila = clone $dt;
    $dt_manila->setTimezone(new DateTimeZone('Asia/Manila'));
    $time_formatted = $dt_manila->format('g:i A');
    $date_formatted = $dt_manila->format('M j, Y');

    $is_inside = ($direction === 'IN') ? 1 : 0;
    $db->prepare("
        INSERT INTO student_sessions (student_id, last_direction, last_scan_time, is_inside)
        VALUES (:sid, :dir, :ts, :inside)
        ON CONFLICT(student_id) DO UPDATE SET
            last_direction = excluded.last_direction,
            last_scan_time = excluded.last_scan_time,
            is_inside      = excluded.is_inside
    ")->execute([':sid' => $student_id, ':dir' => $direction, ':ts' => $utc_str, ':inside' => $is_inside]);

    $db->prepare("INSERT INTO gate_scans (student_id, direction, scan_timestamp, alert_status) VALUES (:sid, :dir, :ts, 'PENDING')")
       ->execute([':sid' => $student_id, ':dir' => $direction, ':ts' => $utc_str]);
    $scan_id = $db->lastInsertId();

    $stmt = $db->prepare("SELECT parent_psid, student_name, last_message_at FROM parent_registrations WHERE student_id = :sid AND is_active = 1");
    $stmt->execute([':sid' => $student_id]);
    $parent = $stmt->fetch();

    if (!$parent) {
        $db->prepare("UPDATE gate_scans SET alert_status = 'NO_PARENT' WHERE id = ?")->execute([$scan_id]);
        echo json_encode(['ok' => true, 'alert_status' => 'NO_PARENT', 'parent_notified' => false]);
        exit;
    }

    $last_msg = new DateTime($parent['last_message_at'], new DateTimeZone('UTC'));
    $now_utc  = new DateTime('now', new DateTimeZone('UTC'));
    if ((($now_utc->getTimestamp() - $last_msg->getTimestamp()) / 3600) > 24) {
        $db->prepare("UPDATE gate_scans SET alert_status = 'FAILED_24H' WHERE id = ?")->execute([$scan_id]);
        echo json_encode(['ok' => true, 'alert_status' => 'FAILED_24H', 'parent_notified' => false]);
        exit;
    }

    $status_text   = ($direction === 'IN') ? 'entered school' : 'exited school';
    $location_text = ($direction === 'IN') ? 'Inside school' : 'Outside school';
    $student_name  = $parent['student_name'] ?: 'Student';

    $msg = "🏫 GATE ALERT\nStudent: {$student_name} ({$student_id})\nStatus: {$status_text}\nLocation: {$location_text}\nTime: {$time_formatted}\nDate: {$date_formatted}\n— VDES Gate System";
    $result = sendMessengerText($parent['parent_psid'], $msg);

    if ($result['code'] === 200) {
        $db->prepare("UPDATE gate_scans SET alert_status = 'SENT', messenger_sent = 1, api_response = ? WHERE id = ?")->execute([$result['response'], $scan_id]);
        echo json_encode(['ok' => true, 'alert_status' => 'SENT', 'parent_notified' => true]);
    } else {
        $db->prepare("UPDATE gate_scans SET alert_status = 'FAILED_API', api_response = ? WHERE id = ?")->execute([$result['response'], $scan_id]);
        echo json_encode(['ok' => true, 'alert_status' => 'FAILED_API', 'parent_notified' => false]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>
