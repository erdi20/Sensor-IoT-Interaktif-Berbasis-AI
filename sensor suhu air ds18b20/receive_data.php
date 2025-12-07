<?php
$servername = 'localhost';
$username = '';  // isi sesuai username, password, database
$password = '';
$dbname = '';
// Koneksi Database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die('Connection failed: ' . $conn->connect_error);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : null;
    $deviceId = isset($_POST['device_id']) ? $_POST['device_id'] : 'UNKNOWN';
    $espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
    $timestamp = $espTimestamp;
    if (empty($espTimestamp) || !strtotime($espTimestamp)) {
        $timestamp = date('Y-m-d H:i:s');
    }
    if ($temperature === null) {
        http_response_code(400);
        error_log("Bad Request: Missing or invalid 'temperature' data.");
        die("Error: Missing or invalid 'temperature' data.");
    }
    $stmt = $conn->prepare('INSERT INTO iot_log (device_id, temperature, timestamp) VALUES (?, ?, ?)');
    $stmt->bind_param('sds', $deviceId, $temperature, $timestamp);
    if ($stmt->execute()) {
        http_response_code(200);
        echo 'Temperature (' . $temperature . ' C) successfully logged with timestamp: ' . $timestamp;
    } else {
        http_response_code(500);
        error_log('DB Execution Error: ' . $stmt->error);
        echo 'Error: Failed to log temperature data.';
    }
    $stmt->close();
} else {
    http_response_code(405);
    echo 'Invalid request method';
}
$conn->close();
?>