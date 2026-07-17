<?php
// ------------------------------------------------------------
// api_receive.php
// The ESP32 calls this with a POST whenever it wants to log:
//   - a switch state change (sw1, sw2)
//   - a new LDR reading (ldr)
//   - it can also resend the *current* relay states (ry1..ry5) so the
//     history stays consistent, or you can leave them out and this
//     script will carry forward the last known relay states.
//
// Expected JSON body example:
// {
//   "ry1": 0, "ry2": 1, "ry3": 0, "ry4": 0, "ry5": 1,
//   "ldr": 512,
//   "sw1": 1, "sw2": 0
// }
// Any field can be omitted; missing relay/switch fields carry forward
// from the previous row automatically.
// ------------------------------------------------------------
header('Content-Type: application/json');
require 'db_connect.php';

// --- simple API key check ---
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
if ($apiKey !== API_KEY) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid or missing JSON body']);
    exit;
}

// --- get the last row so we can carry forward any field not sent ---
$stmt = $pdo->query("SELECT * FROM " . TABLE_NAME . " ORDER BY id DESC LIMIT 1");
$last = $stmt->fetch() ?: [
    'ry1' => 0, 'ry2' => 0, 'ry3' => 0, 'ry4' => 0, 'ry5' => 0,
    'ldr' => 0, 'sw1' => 0, 'sw2' => 0,
];

$fields = ['ry1', 'ry2', 'ry3', 'ry4', 'ry5', 'ldr', 'sw1', 'sw2'];
$values = [];
foreach ($fields as $f) {
    $values[$f] = isset($data[$f]) ? (int)$data[$f] : (int)$last[$f];
}

// --- insert new row (this is what makes it act like a log) ---
$sql = "INSERT INTO " . TABLE_NAME . " (ry1, ry2, ry3, ry4, ry5, ldr, sw1, sw2, created_at)
        VALUES (:ry1, :ry2, :ry3, :ry4, :ry5, :ldr, :sw1, :sw2, NOW())";
$stmt = $pdo->prepare($sql);
$stmt->execute($values);

echo json_encode(['status' => 'ok', 'inserted_id' => $pdo->lastInsertId()]);
