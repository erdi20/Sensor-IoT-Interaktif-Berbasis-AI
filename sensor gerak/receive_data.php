<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$servername = "localhost";
$username   = "";
$password   = "";
$dbname     = "rochil_sensor_ia";
// --- Koneksi ke Database ---
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die("❌ Database Connection Failed: " . $conn->connect_error);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("❌ Invalid Request Method. Use POST.");
}
$status       = isset($_POST['status']) ? intval($_POST['status']) : 0;
$deviceId     = isset($_POST['device_id']) ? trim($_POST['device_id']) : 'UNKNOWN';
$espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
date_default_timezone_set('Asia/Jakarta');
if (empty($espTimestamp) || $espTimestamp === "0000-00-00 00:00:00" || !strtotime($espTimestamp)) {
    $timestamp = date("Y-m-d H:i:s");
} else {
    $timestamp = $espTimestamp;
}
// --- Pastikan tabel ada ---
$tableCheck = $conn->query("SHOW TABLES LIKE 'iot_log'");
if ($tableCheck->num_rows === 0) {
    http_response_code(500);
    die("❌ Error: Tabel 'iot_log' tidak ditemukan di database '$dbname'.");
}
// --- Coba simpan data ---
$stmt = $conn->prepare("INSERT INTO iot_log (device_id, status, timestamp) VALUES (?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    die("❌ SQL Prepare Error: " . $conn->error);
}
$stmt->bind_param("sis", $deviceId, $status, $timestamp);
if ($stmt->execute()) {
    http_response_code(200);
    echo "✅ Success: Data logged. Device = {$deviceId}, Status = {$status}, Time = {$timestamp}";
} else {
    http_response_code(500);
    echo "❌ Execute Error: " . $stmt->error;
}
$stmt->close();
$conn->close();
?>
