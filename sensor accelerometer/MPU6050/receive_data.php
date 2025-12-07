<?php
$servername = 'localhost';
$username = '';  // isi sesuai username, password, database
$password = '';
$dbname = '';
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    error_log('DB Connection failed: ' . $conn->connect_error);
    die('Connection failed: ' . $conn->connect_error);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data IMU 6-sumbu
    $deviceId = isset($_POST['device_id']) ? $_POST['device_id'] : 'UNKNOWN';
    $accelX = isset($_POST['ax']) ? floatval($_POST['ax']) : null;
    $accelY = isset($_POST['ay']) ? floatval($_POST['ay']) : null;
    $accelZ = isset($_POST['az']) ? floatval($_POST['az']) : null;
    $gyroX = isset($_POST['gx']) ? floatval($_POST['gx']) : null;
    $gyroY = isset($_POST['gy']) ? floatval($_POST['gy']) : null;
    $gyroZ = isset($_POST['gz']) ? floatval($_POST['gz']) : null;
    $espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
    $timestamp = $espTimestamp;
    if (empty($espTimestamp) || !strtotime($espTimestamp)) {
        $timestamp = date('Y-m-d H:i:s');
    }
    // accel_x, accel_y, accel_z, gyro_x, gyro_y, gyro_z
    $sql = 'INSERT INTO iot_log (device_id, accel_x, accel_y, accel_z, gyro_x, gyro_y, gyro_z, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    $stmt = $conn->prepare($sql);
    // Tipe parameter: s (string), d (double/float), s (string)
    // total 1 s, 6 d, 1 s -> sdddddds
    $stmt->bind_param('sdddddds', $deviceId, $accelX, $accelY, $accelZ, $gyroX, $gyroY, $gyroZ, $timestamp);
    if ($stmt->execute()) {
        http_response_code(200);
        echo 'Data IMU 6-axis berhasil dicatat pada: ' . $timestamp;
    } else {
        http_response_code(500);
        error_log('DB Execution Error: ' . $stmt->error);
        echo 'Error: Gagal mencatat data IMU. Pastikan skema database sudah benar (6 kolom accel/gyro).';
    }
    $stmt->close();
} else {
    http_response_code(405);
    echo 'Invalid request method';
}
$conn->close();
?>