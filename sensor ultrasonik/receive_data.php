<?php
$servername = "localhost";
$username ="";
$password = "";
$dbname = "nias";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500); 
    die("Connection failed: " . $conn->connect_error);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0; // Status event (1=detected)
    $distanceCm = isset($_POST['distance_cm']) ? floatval($_POST['distance_cm']) : NULL; // Nilai jarak (FLOAT)
    $deviceId = isset($_POST['device_id']) ? $_POST['device_id'] : 'UNKNOWN';
    $espTimestamp = isset($_POST['timestamp']) ? trim($_POST['timestamp']) : '';
    
    $timestamp = $espTimestamp;
    if (empty($espTimestamp) || !strtotime($espTimestamp)) {
        $timestamp = date("Y-m-d H:i:s");
    }
    $stmt = $conn->prepare("INSERT INTO sensor_ai (device_id, status, distance_cm, timestamp) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sids", $deviceId, $status, $distanceCm, $timestamp); 
    if ($stmt->execute()) {
        http_response_code(200);
        echo "Data successfully logged. Status: " . $status . ", Distance: " . $distanceCm . " cm.";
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