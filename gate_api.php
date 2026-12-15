<?php
header("Content-Type: application/json");
require_once "config.php";

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$student_id = trim((string)($data["student_id"] ?? ""));
$dir_input  = strtoupper(trim((string)($data["direction"] ?? "AUTO")));
$ts_input   = trim((string)($data["ts"] ?? ""));

if ($student_id === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Missing student_id"]);
    exit;
}

$db = getDB();

// Look up student
$stmt = $db->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Student not found: " . $student_id]);
    exit;
}

// Map ESP32 IN/OUT or web ENTRY/EXIT/AUTO
if ($dir_input === "IN" || $dir_input === "ENTRY") {
    $direction = "ENTRY";
} elseif ($dir_input === "OUT" || $dir_input === "EXIT") {
    $direction = "EXIT";
} else {
    $lastStmt = $db->prepare("SELECT direction FROM attendance_logs WHERE student_id = ? ORDER BY id DESC LIMIT 1");
    $lastStmt->execute([$student_id]);
    $lastRow = $lastStmt->fetch();
    $direction = ($lastRow && $lastRow["direction"] === "ENTRY") ? "EXIT" : "ENTRY";
}

// Convert ESP32 UTC timestamp to Asia/Manila if provided, otherwise use current Manila time
$scan_time = date("Y-m-d H:i:s");
if ($ts_input !== "" && strpos($ts_input, "uptime_") !== 0) {
    $parsed = strtotime($ts_input);
    if ($parsed !== false) {
        $scan_time = date("Y-m-d H:i:s", $parsed);
    }
}

$ins = $db->prepare("INSERT INTO attendance_logs (student_id, direction, timestamp) VALUES (?, ?, ?)");
$ins->execute([$student_id, $direction, $scan_time]);

// Collect registered parent emails
$emails = [];
if (!empty($student["parent_email"])) {
    $emails[] = trim($student["parent_email"]);
}
$eStmt = $db->prepare("SELECT email FROM email_registrations WHERE student_id = ?");
$eStmt->execute([$student_id]);
foreach ($eStmt->fetchAll() as $row) {
    if (!empty($row["email"])) {
        $emails[] = trim($row["email"]);
    }
}
$emails = array_values(array_unique($emails));

$status_text = ($direction === "ENTRY") ? "entered school" : "left school";
$time_fmt    = date("g:i A", strtotime($scan_time));
$date_fmt    = date("M j, Y", strtotime($scan_time));

$msg = "🏫 GATE ALERT\n"
     . "Student: {$student['full_name']} ({$student_id})\n"
     . "Status: {$status_text}\n"
     . "Location: Main Gate\n"
     . "Time: {$time_fmt}\n"
     . "Date: {$date_fmt}\n"
     . "— VDES Gate System";

$alerts_sent = 0;
if (!empty($emails)) {
    $mail_resp = sendEmailAlerts($emails, $student["full_name"], $direction, $msg);
    if (($mail_resp["code"] ?? 0) === 200) {
        $alerts_sent = count($emails);
    }
}

echo json_encode([
    "ok"          => true,
    "student_name" => $studentName ?? $fullName ?? "Student",
    "full_name"    => $studentName ?? $fullName ?? "Student",
    "name"         => $studentName ?? $fullName ?? "Student",
    "student_id"  => $student_id,
    "full_name"   => $student["full_name"],
    "direction"   => $direction,
    "timestamp"   => $scan_time,
    "alerts_sent" => $alerts_sent
]);
