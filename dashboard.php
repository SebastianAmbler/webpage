<?php
session_start();
require 'db_connect.php';

// login-protected page (same pattern as upload.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// most recent row = current status
$stmt = $pdo->query("SELECT * FROM " . TABLE_NAME . " ORDER BY id DESC LIMIT 1");
$current = $stmt->fetch() ?: [
    'ry1' => 0, 'ry2' => 0, 'ry3' => 0, 'ry4' => 0, 'ry5' => 0,
    'ldr' => 0, 'sw1' => 0, 'sw2' => 0,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>IoT Control Dashboard</title>
<link rel="stylesheet" href="style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>
  body { font-family: Arial, sans-serif; background:#f4f6f8; margin:0; padding:20px; }
  h1 { color:#333; }
  .card { background:#fff; border-radius:8px; padding:20px; margin-bottom:20px;
          box-shadow:0 1px 3px rgba(0,0,0,0.1); }
  .relay-grid { display:flex; gap:15px; flex-wrap:wrap; }
  .relay-btn { padding:15px 25px; border:none; border-radius:6px; cursor:pointer;
               font-size:16px; font-weight:bold; color:#fff; min-width:110px; }
  .relay-on  { background:#28a745; }
  .relay-off { background:#6c757d; }
  .switch-grid { display:flex; gap:20px; }
  .switch-indicator { padding:12px 20px; border-radius:6px; font-weight:bold; }
  .sw-on  { background:#ffc107; color:#333; }
  .sw-off { background:#e9ecef; color:#888; }
  canvas { max-width:100%; }
</style>
</head>
<body>

<?php include 'navbar.php'; ?>

<h1>IoT Control Dashboard</h1>

<div class="card">
  <h2>Relay Control</h2>
  <div class="relay-grid" id="relayGrid">
    <?php for ($i = 1; $i <= 5; $i++):
        $state = (int)$current["ry$i"]; ?>
      <button class="relay-btn <?= $state ? 'relay-on' : 'relay-off' ?>"
              data-relay="ry<?= $i ?>" data-state="<?= $state ?>"
              onclick="toggleRelay(this)">
        Relay <?= $i ?>: <?= $state ? 'ON' : 'OFF' ?>
      </button>
    <?php endfor; ?>
  </div>
</div>

<div class="card">
  <h2>Switch Status</h2>
  <div class="switch-grid" id="switchGrid">
    <div class="switch-indicator <?= $current['sw1'] ? 'sw-on' : 'sw-off' ?>" id="sw1Box">
      Switch 1: <?= $current['sw1'] ? 'PRESSED' : 'Released' ?>
    </div>
    <div class="switch-indicator <?= $current['sw2'] ? 'sw-on' : 'sw-off' ?>" id="sw2Box">
      Switch 2: <?= $current['sw2'] ? 'PRESSED' : 'Released' ?>
    </div>
  </div>
</div>

<div class="card">
  <h2>LDR Reading (last 50 points)</h2>
  <canvas id="ldrChart" height="80"></canvas>
</div>

<script>
// ---- Relay control ----
// Relay POSTs are authorized by the PHP login session cookie (sent automatically),
// so no API key is needed or exposed here.
async function toggleRelay(btn) {
  const relay = btn.dataset.relay;
  const newState = btn.dataset.state === '1' ? 0 : 1;

  try {
    const res = await fetch('api_relay.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ relay, state: newState })
    });
    const result = await res.json();
    if (result.status === 'ok') {
      btn.dataset.state = newState;
      btn.className = 'relay-btn ' + (newState ? 'relay-on' : 'relay-off');
      btn.textContent = relay.toUpperCase() + ': ' + (newState ? 'ON' : 'OFF');
    } else {
      alert('Error: ' + (result.error || 'unknown'));
    }
  } catch (e) {
    alert('Request failed: ' + e.message);
  }
}

// ---- Poll switch status every 2s ----
async function refreshSwitchStatus() {
  try {
    const res = await fetch('api_status.php');
    const data = await res.json();
    document.getElementById('sw1Box').className =
      'switch-indicator ' + (data.sw1 ? 'sw-on' : 'sw-off');
    document.getElementById('sw1Box').textContent =
      'Switch 1: ' + (data.sw1 ? 'PRESSED' : 'Released');
    document.getElementById('sw2Box').className =
      'switch-indicator ' + (data.sw2 ? 'sw-on' : 'sw-off');
    document.getElementById('sw2Box').textContent =
      'Switch 2: ' + (data.sw2 ? 'PRESSED' : 'Released');
  } catch (e) { console.error(e); }
}
setInterval(refreshSwitchStatus, 2000);

// ---- LDR Chart ----
const ctx = document.getElementById('ldrChart').getContext('2d');
const ldrChart = new Chart(ctx, {
  type: 'line',
  data: {
    labels: [],
    datasets: [{
      label: 'LDR value',
      data: [],
      borderColor: '#007bff',
      backgroundColor: 'rgba(0,123,255,0.1)',
      fill: true,
      tension: 0.3,
      pointRadius: 2
    }]
  },
  options: {
    responsive: true,
    scales: { y: { beginAtZero: true } }
  }
});

async function refreshLdrChart() {
  try {
    const res = await fetch('api_ldr_history.php');
    const rows = await res.json();
    ldrChart.data.labels = rows.map(r => r.created_at.substring(11, 19)); // HH:MM:SS
    ldrChart.data.datasets[0].data = rows.map(r => r.ldr);
    ldrChart.update();
  } catch (e) { console.error(e); }
}
refreshLdrChart();
setInterval(refreshLdrChart, 5000);
</script>

</body>
</html>
