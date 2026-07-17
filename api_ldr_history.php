<?php
// Returns the last 50 rows (id, ldr, created_at) in chronological order,
// for plotting the LDR line chart on the dashboard.
header('Content-Type: application/json');
require 'db_connect.php';

$sql = "SELECT ldr, created_at FROM (
            SELECT ldr, created_at, id FROM " . TABLE_NAME . "
            ORDER BY id DESC LIMIT 50
        ) t ORDER BY id ASC";
$stmt = $pdo->query($sql);
echo json_encode($stmt->fetchAll());
