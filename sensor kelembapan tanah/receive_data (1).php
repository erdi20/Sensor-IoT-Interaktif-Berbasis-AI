<?php
header("Content-Type: application/json");
$servername = "localhost";
$username   = "";
$password   = "";
$dbname     = "_tbl_sensor";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status"  => "error",
        "message" => "Koneksi database gagal"
    ]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "status"  => "ready",
        "message" => "Gunakan metode POST untuk mengirim data"
    ]);
    exit;
}
if (!isset($_POST['moisture_level']) || !isset($_POST['device_id'])) {
    echo json_encode([
        "status"  => "error",
        "message" => "Parameter 'device_id' dan 'moisture_level' wajib dikirim"
    ]);
    exit;
}
$moisture  = intval($_POST['moisture_level']);
$device    = $conn->real_escape_string($_POST['device_id']);
$timestamp = (!empty($_POST['timestamp']) && $_POST['timestamp'] != "0000-00-00 00:00:00")
    ? $conn->real_escape_string($_POST['timestamp'])
    : date("Y-m-d H:i:s");
$sql  = "INSERT INTO iot_log (device_id, moisture_level, time_stamp) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Prepare gagal: " . $conn->error
    ]);
    exit;
}
$stmt->bind_param("sis", $device, $moisture, $timestamp);
if ($stmt->execute()) {
    echo json_encode([
        "status"  => "success",
        "message" => "Data tersimpan",
        "device"  => $device,
        "level"   => $moisture,
        "time"    => $timestamp
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Query gagal: " . $stmt->error
    ]);
}
$stmt->close();
$conn->close();
?>
