<?php
// ... Konfigurasi Database ...
$servername = "localhost";
$username = ""; //isi sesuai username, password, database
$password = "#5x#";
$dbname = "melinda";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500); 
    die("Connection failed: " . $conn->connect_error);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : NULL;
    $humidity = isset($_POST['humidity']) ? floatval($_POST['humidity']) : NULL;
    $deviceId = isset($_POST['device_id']) ? $_POST['device_id'] : 'UNKNOWN';
    $espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
    // Validasi format timestamp
    $timestamp = $espTimestamp;
    if (empty($espTimestamp) || !strtotime($espTimestamp)) {
        $timestamp = date("Y-m-d H:i:s");
    }
    $stmt = $conn->prepare("INSERT INTO iot_dht_log (device_id, temperature, humidity, timestamp) VALUES (?, ?, ?, ?)");
    // Tipe parameter: s=string, d=double/float, s=string. Sesuaikan dengan kolom Anda.
    $stmt->bind_param("sdds", $deviceId, $temperature, $humidity, $timestamp); 
    if ($stmt->execute()) {
        http_response_code(200);
        echo "Data Suhu/Kelembaban berhasil dicatat: T={$temperature}°C, H={$humidity}%.";
    } else {
        http_response_code(500);
        error_log("DB Execution Error: " . $stmt->error);
        echo "Error: Gagal mencatat data.";
    }
    $stmt->close();
} else {
    http_response_code(405); 
    echo "Invalid request method";
}
$conn->close();
?>