<?php
// receive_data.php
header('Content-Type: application/json; charset=utf-8');

// Database
$servername = "localhost";
$username = "";
$password = "##";
$dbname = "rinanda_sensorai";

// koneksi
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'DB connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'error','message'=>'Invalid request method']);
    $conn->close();
    exit;
}

// Ambil data POST (safely)
$voltageReading = isset($_POST['voltage_reading']) ? intval($_POST['voltage_reading']) : null;
$deviceId = isset($_POST['device_id']) ? substr(trim($_POST['device_id']),0,64) : 'UNKNOWN';
$espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';

if ($voltageReading === null) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Missing voltage_reading']);
    $conn->close();
    exit;
}

// Validasi timestamp (jika disediakan), else pakai server time
$timestamp = date("Y-m-d H:i:s");
if (!empty($espTimestamp)) {
    // terima jika strtotime valid
    if (strtotime($espTimestamp)) {
        $timestamp = date("Y-m-d H:i:s", strtotime($espTimestamp));
    }
}

// Insert ke DB (kolom: device_id, voltage_reading, timestamp)
$stmt = $conn->prepare("INSERT INTO iot_log (device_id, voltage_reading, timestamp) VALUES (?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'Prepare failed: '.$conn->error]);
    $conn->close();
    exit;
}
$stmt->bind_param("sis", $deviceId, $voltageReading, $timestamp);

if ($stmt->execute()) {
    http_response_code(200);
    echo json_encode(['status'=>'ok','message'=>"Recorded voltage_reading={$voltageReading}", 'timestamp'=>$timestamp]);
} else {
    http_response_code(500);
    error_log("DB Execution Error: " . $stmt->error);
    echo json_encode(['status'=>'error','message'=>'DB insert failed']);
}

$stmt->close();
$conn->close();
?>
