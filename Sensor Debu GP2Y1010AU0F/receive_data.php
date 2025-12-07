<?php
$servername = "localhost";
$username = ""; //isi sesuai username, password, database
$password = "";
$dbname = "";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500); 
    die("Connection failed: " . $conn->connect_error);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dustDensity = isset($_POST['dust_density']) ? floatval($_POST['dust_density']) : 0.0;
    $deviceId = isset($_POST['device_id']) ? $_POST['device_id'] : 'UNKNOWN';
    $espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
    $timestamp = $espTimestamp;
    if (empty($espTimestamp) || !strtotime($espTimestamp)) {
        $timestamp = date("Y-m-d H:i:s");
    }
    $stmt = $conn->prepare("INSERT INTO iot_log (device_id, dust_density, timestamp) VALUES (?, ?, ?)");
    $stmt->bind_param("sfs", $deviceId, $dustDensity, $timestamp); 
    if ($stmt->execute()) {
        http_response_code(200);
        echo "Data Kepadatan Debu: {$dustDensity} ug/m3 logged successfully with timestamp: " . $timestamp;
    } else {
        http_response_code(500);
        error_log("DB Execution Error: " . $stmt->error);
        echo "Error: Failed to log data.";
    }
    $stmt->close();
} else {
    http_response_code(405); 
    echo "Invalid request method";
}
$conn->close();
?>