<?php
require_once "config.php";
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all'])) {
    $db->exec("DELETE FROM attendance_logs");
    $db->exec("DELETE FROM email_registrations");
    $db->exec("DELETE FROM students");
    header("Location: dashboard.php?cleared=1");
    exit;
}

$totalStudents = (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalScans    = (int)$db->query("SELECT COUNT(*) FROM attendance_logs")->fetchColumn();

$insideStmt = $db->query("
    SELECT s.student_id, s.full_name, a.timestamp
    FROM students s
    JOIN attendance_logs a ON a.id = (
        SELECT id FROM attendance_logs
        WHERE student_id = s.student_id
        ORDER BY id DESC LIMIT 1
    )
    WHERE a.direction = 'ENTRY'
    ORDER BY a.id DESC
");
$insideList  = $insideStmt->fetchAll();
$insideCount = count($insideList);

$logsStmt = $db->query("
    SELECT a.id, a.student_id, COALESCE(s.full_name, 'Unregistered Student') AS full_name,
           a.direction, a.timestamp
    FROM attendance_logs a
    LEFT JOIN students s ON s.student_id = a.student_id
    ORDER BY a.id DESC
    LIMIT 30
");
$logs = $logsStmt->fetchAll();

$studentsStmt = $db->query("
    SELECT s.student_id, s.full_name, s.parent_email
    FROM students s
    ORDER BY s.id DESC
");
$students = $studentsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="15">
  <title>SorSU VDES Gate Dashboard</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
    body { background: #f4f1ea; color: #1f2937; min-height: 100vh; }
    .header {
      background: linear-gradient(135deg, #660000 0%, #800000 100%);
      color: #ffffff;
      border-bottom: 4px solid #eab308;
      padding: 18px 20px;
      box-shadow: 0 4px 12px rgba(102, 0, 0, 0.18);
    }
    .header-inner {
      max-width: 980px; margin: 0 auto;
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px;
    }
    .brand { display: flex; align-items: center; gap: 14px; }
    .crest {
      width: 48px; height: 48px; border-radius: 50%;
      background: #eab308; color: #660000; font-weight: 900; font-size: 0.95rem;
      display: flex; align-items: center; justify-content: center;
      border: 2px solid #ffffff; flex-shrink: 0; letter-spacing: 0.5px;
    }
    .brand h1 { font-size: 1.2rem; font-weight: 800; letter-spacing: 0.3px; color: #ffffff; }
    .brand p { font-size: 0.82rem; color: #fde68a; margin-top: 2px; }
    .nav-actions { display: flex; gap: 10px; align-items: center; }
    .btn {
      display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px;
      border-radius: 8px; font-weight: 700; font-size: 0.88rem; text-decoration: none;
      border: none; cursor: pointer; transition: transform 0.1s, opacity 0.15s;
    }
    .btn:active { transform: scale(0.98); }
    .btn-kiosk { background: #eab308; color: #450a0a; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
    .btn-kiosk:hover { background: #facc15; }
    .btn-clear { background: rgba(255,255,255,0.14); color: #ffffff; border: 1px solid rgba(255,255,255,0.35); }
    .btn-clear:hover { background: rgba(255,255,255,0.24); }
    .container { max-width: 980px; margin: 0 auto; padding: 20px 16px 36px; }
    .banner {
      background: #fefce8; border-left: 4px solid #eab308; color: #713f12;
      padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; font-weight: 600;
      box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }
    .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 20px; }
    .stat-card {
      background: #ffffff; border-radius: 12px; padding: 18px; text-align: center;
      border-top: 4px solid #800000; box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }
    .stat-card.gold { border-top-color: #eab308; }
    .stat-card .num { font-size: 2rem; font-weight: 800; color: #800000; }
    .stat-card .lbl { font-size: 0.8rem; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 4px; }
    .card {
      background: #ffffff; border-radius: 12px; padding: 18px; margin-bottom: 20px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.06); border: 1px solid #e5e7eb; overflow-x: auto;
    }
    .card-header {
      display: flex; justify-content: space-between; align-items: center;
      padding-bottom: 12px; margin-bottom: 12px; border-bottom: 2px solid #f3f4f6;
    }
    .card-header h2 { font-size: 1.02rem; font-weight: 800; color: #800000; }
    .card-header span { font-size: 0.78rem; color: #6b7280; }
    table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    th, td { padding: 11px 12px; text-align: left; border-bottom: 1px solid #f3f4f6; }
    th { background: #fdf8f6; color: #800000; font-weight: 700; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.4px; }
    tr:hover td { background: #fafafa; }
    .badge { padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.3px; }
    .badge-in { background: #dcfce7; color: #166534; }
    .badge-out { background: #fee2e2; color: #991b1b; }
    .empty { color: #6b7280; text-align: center; padding: 24px 0; font-size: 0.9rem; }
    .footer { text-align: center; font-size: 0.78rem; color: #6b7280; margin-top: 8px; }
    @media (max-width: 640px) {
      .stats { grid-template-columns: 1fr; }
      .nav-actions { width: 100%; justify-content: space-between; }
    }
  </style>
</head>
<body>

  <header class="header">
    <div class="header-inner">
      <div class="brand">
        <div class="crest">SorSU</div>
        <div>
          <h1>Sorsogon State University</h1>
          <p>VDES Gate Attendance &amp; Parent Alert Dashboard</p>
        </div>
      </div>
      <div class="nav-actions">
        <a href="kiosk_scanner.html" class="btn btn-kiosk">&larr; Back to Kiosk Scanner</a>
        <form method="POST" onsubmit="return confirm('Clear all students and attendance logs from the dashboard?');">
          <button type="submit" name="clear_all" value="1" class="btn btn-clear">Clear Data</button>
        </form>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if (isset($_GET['cleared'])): ?>
      <div class="banner">Dashboard data cleared. Ready for new registrations and gate scans.</div>
    <?php endif; ?>

    <div class="stats">
      <div class="stat-card">
        <div class="num"><?= $insideCount ?></div>
        <div class="lbl">Currently Inside Campus</div>
      </div>
      <div class="stat-card gold">
        <div class="num"><?= $totalStudents ?></div>
        <div class="lbl">Registered Students</div>
      </div>
      <div class="stat-card">
        <div class="num"><?= $totalScans ?></div>
        <div class="lbl">Total Gate Scans</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h2>Recent Gate Activity</h2>
        <span>Auto-refreshes every 15s</span>
      </div>
      <?php if (empty($logs)): ?>
        <div class="empty">No gate scans recorded yet.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Student ID</th>
              <th>Full Name</th>
              <th>Status</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $row): ?>
              <tr>
                <td><strong><?= htmlspecialchars($row['student_id']) ?></strong></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td>
                  <?php if ($row['direction'] === 'ENTRY'): ?>
                    <span class="badge badge-in">ENTRY</span>
                  <?php else: ?>
                    <span class="badge badge-out">EXIT</span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars(date('M j, g:i:s A', strtotime($row['timestamp']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header">
        <h2>Registered Students &amp; Parent Alerts</h2>
        <span>Synced with Google Forms</span>
      </div>
      <?php if (empty($students)): ?>
        <div class="empty">No registered students yet. Submit the Parent Registration Form to add students.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Student ID</th>
              <th>Student Name</th>
              <th>Parent Email</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $st): ?>
              <tr>
                <td><strong><?= htmlspecialchars($st['student_id']) ?></strong></td>
                <td><?= htmlspecialchars($st['full_name']) ?></td>
                <td><?= htmlspecialchars($st['parent_email'] ?: '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="footer">
      Sorsogon State University &bull; VDES Automated Gate Attendance System
    </div>
  </main>

</body>
</html>
