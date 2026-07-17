<?php
// ------------------------------------------------------------
// Database connection settings
// Replace with your actual host / database name / username / password
// ------------------------------------------------------------
$host = 'localhost';
$dbname = 'myweb';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]));
}

// IMPORTANT: change this table name to match your actual table
define('TABLE_NAME', 'tbl_iot');

// Shared secret used ONLY by the ESP32 (api_receive.php). The web dashboard
// authorizes relay commands via the PHP login session instead, so this key is
// never exposed in the browser.
define('API_KEY', 'CYVCitIJfpgxHWUkA8xV3q7fJmyufbIB5Te5Rabv');
