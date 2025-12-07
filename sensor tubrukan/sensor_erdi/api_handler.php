<?php
set_time_limit(120);

$servername = 'localhost';
$db_username = '';
$db_password = '##';
$dbname = 'alinarus_sensorir';

// API Key Gemini
$GEMINI_API_KEY = '';
$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $GEMINI_API_KEY;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['prompt'])) {
    http_response_code(400);
    error_log('API Handler Error: Invalid request method or missing prompt.');
    die('Invalid request.');
}

$userPrompt = trim($_POST['prompt']);

$conn = new mysqli($servername, $db_username, $db_password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    error_log('FATAL ERROR: Database Connection failed: ' . $conn->connect_error);
    die('Error 500: Database connection failed.');
}

// --- Parsing waktu ---
$currentTime = new DateTime();
$todayStart = $currentTime->format('Y-m-d 00:00:00');
$todayEnd = $currentTime->format('Y-m-d 23:59:59');

$sqlStartTime = null;
$sqlEndTime = null;
$timeFrameDescription = 'keseluruhan data';

// Deteksi pola waktu
if (preg_match('/(\d+)\s*(detik|menit|jam)/i', $userPrompt, $matches)) {
    $value = (int) $matches[1];
    $unit = strtolower($matches[2]);

    switch ($unit) {
        case 'detik': $interval = 'SECOND'; break;
        case 'menit': $interval = 'MINUTE'; break;
        case 'jam':   $interval = 'HOUR'; break;
        default:      $interval = 'MINUTE';
    }

    $endTime = new DateTime();
    $startTime = clone $endTime;
    $startTime->modify("-{$value} {$interval}");

    $sqlStartTime = $startTime->format('Y-m-d H:i:s');
    $sqlEndTime = $endTime->format('Y-m-d H:i:s');
    $timeFrameDescription = "terakhir {$value} {$unit} ({$sqlStartTime} – {$sqlEndTime})";

} elseif (preg_match('/(hari ini|today)/i', $userPrompt)) {
    $sqlStartTime = $todayStart;
    $sqlEndTime = $todayEnd;
    $timeFrameDescription = "hari ini ({$todayStart} – {$todayEnd})";

} elseif (preg_match('/(sampai saat ini|total|keseluruhan|sejak awal)/i', $userPrompt)) {
    $timeFrameDescription = 'seluruh data historis';

} else {
    $sqlStartTime = $todayStart;
    $sqlEndTime = $todayEnd;
    $timeFrameDescription = 'hari ini (default)';
}

// Query data IoT – status 1 = sensor tubrukan ditekan
$sql = 'SELECT timestamp, status FROM iot_log WHERE status = 1 ';
$params = [];
$types = '';

if ($sqlStartTime !== null) {
    $sql .= 'AND timestamp >= ? ';
    $params[] = $sqlStartTime;
    $types .= 's';
}
if ($sqlEndTime !== null) {
    $sql .= 'AND timestamp <= ? ';
    $params[] = $sqlEndTime;
    $types .= 's';
}
$sql .= 'ORDER BY timestamp ASC';

$stmt = $conn->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    error_log('SQL Prepare Error: ' . $conn->error);
    $result = false;
}

$rawLog = '';
if ($result === false) {
    $rawLog = 'ERROR_DB: Data tidak dapat diambil. (Query Gagal)';
} elseif ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rawLog .= $row['timestamp'] . ',' . $row['status'] . "\n";
    }
} else {
    $rawLog = "Tidak ada deteksi tubrukan (status=1) pada rentang waktu: {$timeFrameDescription}.";
}

$stmt->close();
$conn->close();

// --- Instruksi khusus untuk analisis sensor tubrukan ---
$systemInstruction = "
Anda adalah Asisten Analisis Data IoT khusus SENSOR TUBRUKAN (switch sensor).
Status 1 = sensor tertekan / ada tubrukan.
Analisis hanya berdasarkan data pada bagian 'Data Mentah'.

Anda WAJIB:
1. Menghitung jumlah total deteksi tubrukan.
2. Jika diminta, hitung frekuensi rata-rata / interval waktu.
3. Jangan membuat asumsi yang tidak ada dalam data.
4. Jika tidak ada data, jawab secara langsung bahwa tidak ada tubrukan dalam rentang waktu tersebut.
";

$fullPrompt = $systemInstruction . "\n\n"
    . "Data Mentah (Rentang: {$timeFrameDescription}):\n---\n" . $rawLog . "\n---\n\n"
    . "Pertanyaan Pengguna:\n" . $userPrompt;

$payload = json_encode([
    'contents' => [
        [
            'parts' => [
                ['text' => $fullPrompt]
            ]
        ]
    ],
    'generationConfig' => [
        'temperature' => 0.1
    ]
]);

// --- KIRIM KE API GEMINI + retry ---
$max_retries = 3;
$retry_count = 0;
$httpResponseCode = 0;
$geminiResponse = '';
$curlError = '';

do {
    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 50);

    $geminiResponse = curl_exec($ch);
    $httpResponseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError || $httpResponseCode === 503) {
        $retry_count++;
        $waitTime = pow(2, $retry_count) * 5;
        error_log("Gemini API Retry {$retry_count}, waiting {$waitTime}s.");
        if ($retry_count < $max_retries) sleep($waitTime);
    } else break;

} while ($retry_count < $max_retries);

if ($curlError) {
    echo "Error: Gagal menghubungi Gemini API setelah {$max_retries} percobaan.";
    die();
}

if ($httpResponseCode == 200) {
    $responseData = json_decode($geminiResponse, true);
    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        echo $responseData['candidates'][0]['content']['parts'][0]['text'];
    } else {
        echo 'Error: Respon Gemini tidak valid.';
    }
} else {
    echo "Error: HTTP {$httpResponseCode}. Gagal menghubungi Gemini API.";
}
?>
