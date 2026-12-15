<?php
require_once "config.php";
$db = getDB();

// One-click reset to clear dashboard data (students, logs, registrations)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all'])) {
    $db->exec("DELETE FROM attendance_logs");
    $db->exec("DELETE FROM email_registrations");
    $db->exec("DELETE FROM students");
    header("Location: dashboard.php?cleared=1");
    exit;
}

// Fetch live counts
$totalStudents = (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalScans    = (int)$db->query("SELECT COUNT(*) FROM attendance_logs")->fetchColumn();

// Calculate students currently inside (latest scan == ENTRY)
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

// Fetch recent gate logs
$logsStmt = $db->query("
    SELECT a.id, a.student_id, COALESCE(s.full_name, 'Unregistered Student') AS full_name,
           a.direction, a.timestamp
    FROM attendance_logs a
    LEFT JOIN students s ON s.student_id = a.student_id
    ORDER BY a.id DESC
    LIMIT 30
");
$logs = $logsStmt->fetchAll();

// Fetch registered students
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
  <title>VDES Gate Dashboard</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, sans-serif; }
    body { background: #0f172a; color: #f8fafc; padding: 16px; max-width: 960px; margin: 0 auto; }
    .topbar {
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
      gap: 12px; background: #1e293b; padding: 16px 20px; border-radius: 12px;
      border: 1px solid #334155; margin-bottom: 18px;
    }
    .topbar h1 { font-size: 1.25rem; color: #38bdf8; }
    .topbar p { font-size: 0.82rem; color: #94a3b8; margin-top: 2px; }
    .nav-actions { display: flex; gap: 10px; align-items: center; }
    .btn {
      display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px;
      border-radius: 8px; font-weight: 600; font-size: 0.9rem; text-decoration: none;
      border: none; cursor: pointer; transition: opacity 0.15s;
    }
    .btn:hover { opacity: 0.9; }
    .btn-primary { background: #2563eb; color: #ffffff; }
    .btn-danger { background: #334155; color: #f87171; border: 1px solid #475569; }
    .banner {
      background: #064e3b; border: 1px solid #10b981; color: #a7f3d0;
      padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 0.88rem;
    }
    .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
    .stat-card {
      background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 16px;
      text-align: center;
    }
    .stat-card .num { font-size: 1.8rem; font-weight: 700; color: #38bdf8; }
    .stat-card .lbl { font-size: 0.8rem; color: #94a3b8; margin-top: 4px; }
    .card {
      background: #1e293b; border: 1px solid #334155; border-radius: 12px;
      padding: 16px; margin-bottom: 18px; overflow-x: auto;
    }
    .card h2 { font-size: 1rem; margin-bottom: 12px; color: #e2e8f0; }
    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
    th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #334155; }
    th { color: #94a3b8; font-weight: 600; font-size: 0.78rem; text-transform: uppercase; }
    .badge {
      padding: 3px 9px; border-radius: 999px; font-size: 0.75rem; font-weight: 700;
    }
    .badge-in { background: #064e3b; color: #34d399; }
    .badge-out { background: #7f1d1d; color: #fca5a5; }
    .empty { color: #64748b; text-align: center; padding: 20px 0; font-size: 0.9rem; }
    @media (max-width: 600px) {
      .stats { grid-template-columns: 1fr; }
      .nav-actions { width: 100%; justify-content: space-between; }
    }
  </style>
</head>
<body>

  <div class="topbar">
    <div>
      <h1>VDES Gate Attendance Dashboard</h1>
      <p>Live campus monitoring &bull; Auto-refreshes every 15s</p>
    </div>
    <div class="nav-actions">
      <a href="kiosk_scanner.html" class="btn btn-primary">&larr; Back to Kiosk Scanner</a>
      <form method="POST" onsubmit="return confirm('Clear all students and attendance logs from the dashboard?');">
        <button type="submit" name="clear_all" value="1" class="btn btn-danger">Clear Data</button>
      </form>
    </div>
  </div>

  <?php if (isset($_GET['cleared'])): ?>
    <div class="banner">Dashboard data cleared. Ready for new registrations and gate scans.</div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat-card">
      <div class="num"><?= $insideCount ?></div>
      <div class="lbl">Currently Inside Campus</div>
    </div>
    <div class="stat-card">
      <div class="num"><?= $totalStudents ?></div>
      <div class="lbl">Registered Students</div>
    </div>
    <div class="stat-card">
      <div class="num"><?= $totalScans ?></div>
      <div class="lbl">Total Gate Scans</div>
    </div>
  </div>

  <div class="card">
    <h2>Recent Gate Activity</h2>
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
    <h2>Registered Students &amp; Parent Alerts</h2>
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

</body>
</html>
