<?php
// ------------------------------------------------------------
// api_relay.php
//
// GET  -> ESP32 polls this to find out which relay states to apply.
//         Returns the most recent row's ry1..ry5 values.
//
// POST -> the web dashboard calls this when a user clicks a relay
//         toggle button. Body example:
//         { "relay": "ry2", "state": 1 }
//         This inserts a NEW row (carrying forward everything else)
//         so relay changes are also logged in history.
// ------------------------------------------------------------
header('Content-Type: application/json');
require 'db_connect.php';

$allowedRelays = ['ry1', 'ry2', 'ry3', 'ry4', 'ry5'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // --- ESP32 fetching current relay states ---
    $stmt = $pdo->query("SELECT ry1, ry2, ry3, ry4, ry5 FROM " . TABLE_NAME . " ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch();
    echo json_encode($row ?: ['ry1' => 0, 'ry2' => 0, 'ry3' => 0, 'ry4' => 0, 'ry5' => 0]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- web dashboard sending a relay command ---
    // Browser clicks are authorized by the logged-in PHP session (same origin,
    // cookie sent automatically), so no API key is exposed in client-side JS.
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'unauthorized']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $relay = $data['relay'] ?? '';
    $state = isset($data['state']) ? (int)$data['state'] : null;

    if (!in_array($relay, $allowedRelays, true) || $state === null) {
        http_response_code(400);
        echo json_encode(['error' => 'invalid relay or state']);
        exit;
    }

    // get last row to carry forward other fields
    $stmt = $pdo->query("SELECT * FROM " . TABLE_NAME . " ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch() ?: [
        'ry1' => 0, 'ry2' => 0, 'ry3' => 0, 'ry4' => 0, 'ry5' => 0,
        'ldr' => 0, 'sw1' => 0, 'sw2' => 0,
    ];
    $last[$relay] = $state; // apply the requested change

    $sql = "INSERT INTO " . TABLE_NAME . " (ry1, ry2, ry3, ry4, ry5, ldr, sw1, sw2, created_at)
            VALUES (:ry1, :ry2, :ry3, :ry4, :ry5, :ldr, :sw1, :sw2, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'ry1' => $last['ry1'], 'ry2' => $last['ry2'], 'ry3' => $last['ry3'],
        'ry4' => $last['ry4'], 'ry5' => $last['ry5'],
        'ldr' => $last['ldr'], 'sw1' => $last['sw1'], 'sw2' => $last['sw2'],
    ]);

    echo json_encode(['status' => 'ok']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method not allowed']);
