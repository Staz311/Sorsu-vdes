<?php
require_once __DIR__ . "/config.php";
$db = getDB();
$students = $db->query("SELECT * FROM students ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$logs = $db->query("SELECT a.*, s.full_name FROM attendance_logs a LEFT JOIN students s ON a.student_id = s.student_id ORDER BY a.id DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SorSU VDES Gate Monitor</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: system-ui, sans-serif; background: #f8fafc; color: #1e293b; margin: 0; padding: 0; }
    .header { background: linear-gradient(135deg, #6b0000 0%, #800000 100%); color: #fff; padding: 14px 16px; border-bottom: 4px solid #eab308; display: flex; justify-content: space-between; align-items: center; }
    .header-title span { font-size: 0.75rem; color: #fde047; font-weight: 600; text-transform: uppercase; }
    .header-title h2 { margin: 0; font-size: 1.15rem; }
    .status-pill { background: #15803d; color: #fff; padding: 6px 10px; border-radius: 999px; font-weight: bold; font-size: 0.75rem; }
    .wrap { padding: 16px; max-width: 600px; margin: 0 auto; }
    .card { background: #ffffff; border-radius: 12px; padding: 14px; margin-bottom: 16px; overflow-x: auto; box-shadow: 0 4px 12px rgba(128,0,0,0.08); border-top: 3px solid #800000; }
    h3 { margin: 0 0 10px; color: #800000; font-size: 1rem; }
    .scan-box { width: 100%; padding: 12px 14px; font-size: 1.1rem; font-weight: bold; border: 2px solid #800000; border-radius: 8px; outline: none; background: #fffbeb; color: #1e293b; }
    .scan-box:focus { border-color: #eab308; box-shadow: 0 0 0 3px rgba(234, 179, 8, 0.3); }
    .scan-result { margin-top: 10px; padding: 10px 12px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: none; }
    .scan-ok { background: #dcfce7; color: #15803d; border: 1px solid #86efac; display: block; }
    .scan-exit { background: #fef2f2; color: #800000; border: 1px solid #fecaca; display: block; }
    .scan-err { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; display: block; }
    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
    th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #e2e8f0; }
    th { color: #64748b; font-size: 0.78rem; text-transform: uppercase; background: #f1f5f9; }
    .badge { padding: 4px 8px; border-radius: 6px; font-weight: bold; font-size: 0.78rem; }
    .in, .entry { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .out, .exit { background: #fef2f2; color: #800000; border: 1px solid #fecaca; }
  </style>
</head>
<body>
  <div class="header">
    <div class="header-title">
      <span>Sorsogon State University</span>
      <h2>📊 VDES Gate Monitor</h2>
    </div>
    <span class="status-pill">🔌 QR Scanner Ready</span>
  </div>

  <div class="wrap">
    <div class="card">
      <h3>📡 Hardware QR / Barcode Scanner</h3>
      <form id="scanForm" autocomplete="off">
        <input type="text" id="qrInput" class="scan-box" placeholder="Tap barcode to QR26 scanner..." autofocus required>
      </form>
      <div id="scanResult" class="scan-result"></div>
    </div>

    <div class="card">
      <h3>Recent Gate Logs</h3>
      <table>
        <tr><th>Student</th><th>ID</th><th>Action</th><th>Time</th></tr>
        <?php foreach ($logs as $row): ?>
        <tr>
          <td><strong><?= htmlspecialchars($row["full_name"] ?? "Unknown") ?></strong></td>
          <td><?= htmlspecialchars($row["student_id"]) ?></td>
          <td><span class="badge <?= strtolower($row["direction"]) ?>"><?= htmlspecialchars($row["direction"]) ?></span></td>
          <td><?= htmlspecialchars($row["timestamp"] ?? "") ?></td>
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
        <tr><th>ID</th><th>Name</th><th>Parent Email</th></tr>
        <?php foreach ($students as $st): ?>
        <tr>
          <td><?= htmlspecialchars($st["student_id"]) ?></td>
          <td><strong><?= htmlspecialchars($st["full_name"]) ?></strong></td>
          <td><?= !empty($st["parent_email"]) ? "✅ " . htmlspecialchars($st["parent_email"]) : "⏳ Not Registered" ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>

  <script>
    const qrInput = document.getElementById('qrInput');
    const scanForm = document.getElementById('scanForm');
    const scanResult = document.getElementById('scanResult');
    let isSubmitting = false;

    function keepFocus() {
      if (document.activeElement !== qrInput) {
        qrInput.focus();
      }
    }
    window.addEventListener('load', keepFocus);
    document.addEventListener('click', keepFocus);

    setInterval(() => {
      if (!isSubmitting && qrInput.value.trim() === '') {
        window.location.reload();
      }
    }, 15000);

    scanForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const sid = qrInput.value.trim();
      if (!sid || isSubmitting) return;

      isSubmitting = true;
      qrInput.value = '';
      scanResult.className = 'scan-result scan-ok';
      scanResult.textContent = `⏳ Processing ID ${sid}...`;

      try {
        const res = await fetch('gate_api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ student_id: sid })
        });
        const data = await res.json();

        if (data.ok) {
          const isEntry = data.direction === 'ENTRY';
          scanResult.className = isEntry ? 'scan-result scan-ok' : 'scan-result scan-exit';
          scanResult.textContent = `${isEntry ? '✅ GATE IN (ENTRY)' : '🚪 GATE OUT (EXIT)'}: ${data.student_name} (${data.student_id}) — Alerts sent: ${data.alerts_sent}`;
          setTimeout(() => window.location.reload(), 1200);
        } else {
          scanResult.className = 'scan-result scan-err';
          scanResult.textContent = `❌ Error: ${data.error || 'Scan failed'}`;
          isSubmitting = false;
          keepFocus();
        }
      } catch (err) {
        scanResult.className = 'scan-result scan-err';
        scanResult.textContent = '❌ Network error reaching gate_api.php';
        isSubmitting = false;
        keepFocus();
      }
    });
  </script>
</body>
</html>
