<?php
require_once "config.php";
$db = new PDO("sqlite:" . DB_PATH);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$students = $db->query("SELECT * FROM students ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$logs = $db->query("SELECT a.*, s.full_name FROM attendance_logs a LEFT JOIN students s ON a.student_id = s.student_id ORDER BY a.id DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="10">
  <title>SorSU VDES Gate Monitor</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: system-ui, sans-serif; background: #f8fafc; color: #1e293b; margin: 0; padding: 0; }
    .header { background: linear-gradient(135deg, #6b0000 0%, #800000 100%); color: #fff; padding: 14px 16px; border-bottom: 4px solid #eab308; display: flex; justify-content: space-between; align-items: center; }
    .header-title span { font-size: 0.75rem; color: #fde047; font-weight: 600; text-transform: uppercase; }
    .header-title h2 { margin: 0; font-size: 1.15rem; }
    .nav-btn { background: #eab308; color: #422006; text-decoration: none; padding: 8px 12px; border-radius: 8px; font-weight: bold; font-size: 0.85rem; }
    .wrap { padding: 16px; max-width: 600px; margin: 0 auto; }
    .card { background: #ffffff; border-radius: 12px; padding: 14px; margin-bottom: 16px; overflow-x: auto; box-shadow: 0 4px 12px rgba(128,0,0,0.08); border-top: 3px solid #800000; }
    h3 { margin: 0 0 10px; color: #800000; font-size: 1rem; }
    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
    th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #e2e8f0; }
    th { color: #64748b; font-size: 0.78rem; text-transform: uppercase; background: #f1f5f9; }
    .badge { padding: 4px 8px; border-radius: 6px; font-weight: bold; font-size: 0.78rem; }
    .in { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .out { background: #fef2f2; color: #800000; border: 1px solid #fecaca; }
  </style>
</head>
<body>
  <div class="header">
    <div class="header-title">
      <span>Sorsogon State University</span>
      <h2>📊 VDES Gate Monitor</h2>
    </div>
    <a href="kiosk_scanner.html" class="nav-btn">📷 Open Kiosk</a>
  </div>
  <div class="wrap">
    <div class="card">
      <h3>Recent Gate Logs (Auto-refreshes every 10s)</h3>
      <table>
        <tr><th>Student</th><th>ID</th><th>Action</th><th>Time</th></tr>
        <?php foreach ($logs as $row): ?>
        <tr>
          <td><strong><?= htmlspecialchars($row["full_name"] ?? "Unknown") ?></strong></td>
          <td><?= htmlspecialchars($row["student_id"]) ?></td>
          <td><span class="badge <?= strtolower($row["direction"]) ?>"><?= htmlspecialchars($row["direction"]) ?></span></td>
          <td><?= htmlspecialchars($row["timestamp"] ?? $row["scanned_at"] ?? "") ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?>
        <tr><td colspan="4" style="color:#64748b;">No scans recorded yet.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    <div class="card">
      <h3>Registered Students (<?= count($students) ?>)</h3>
      <table>
        <tr><th>ID</th><th>Name</th><th>Messenger Linked</th></tr>
        <?php foreach ($students as $st): ?>
        <tr>
          <td><?= htmlspecialchars($st["student_id"]) ?></td>
          <td><strong><?= htmlspecialchars($st["full_name"]) ?></strong></td>
          <td><?= ($st["parent_psid"] && $st["parent_psid"] !== "TEST_PSID") ? "✅ Yes" : "⏳ Test Only" ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</body>
</html>