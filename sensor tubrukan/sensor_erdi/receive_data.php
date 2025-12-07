<?php
$servername = "localhost";
$username = "";
$password = "##";
$dbname = "alinarus_sensorir";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500); 
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0;
    $deviceId = isset($_POST['device_id']) ? $_POST['device_id'] : 'UNKNOWN';
    
    // Timestamp dari ESP32 (jika ada)
    $espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
    
    // Validasi timestamp
    $timestamp = $espTimestamp;
    if (empty($espTimestamp) || !strtotime($espTimestamp)) {
        $timestamp = date("Y-m-d H:i:s");
    }

    // Simpan ke database
    $stmt = $conn->prepare("INSERT INTO iot_log (device_id, status, timestamp) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $deviceId, $status, $timestamp);

    if ($stmt->execute()) {
        http_response_code(200);
        echo "Data tubrukan berhasil direkam pada: " . $timestamp;
    } else {
        http_response_code(500);
        echo "Error: Failed to log data.";
    }
    $stmt->close();
} else {
    http_response_code(405); 
    echo "Invalid request method";
}

$conn->close();
?>
