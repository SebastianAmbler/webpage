<?php
// Returns the most recent row = current status of everything.
// Used by the dashboard to refresh switch indicators without reloading the page.
header('Content-Type: application/json');
require 'db_connect.php';

$stmt = $pdo->query("SELECT * FROM " . TABLE_NAME . " ORDER BY id DESC LIMIT 1");
$row = $stmt->fetch();

echo json_encode($row ?: [
    'ry1' => 0, 'ry2' => 0, 'ry3' => 0, 'ry4' => 0, 'ry5' => 0,
    'ldr' => 0, 'sw1' => 0, 'sw2' => 0,
]);
