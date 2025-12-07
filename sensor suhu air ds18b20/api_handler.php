<?php
set_time_limit(120);
$servername = 'localhost';
$db_username = '';  // isi sesuai username, password, database
$db_password = '';
$dbname = '';
// Ganti dengan API Key Gemini kamu yang sebenarnya
$GEMINI_API_KEY = 'isi API Key disini';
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
$currentTime = new DateTime();
$todayStart = $currentTime->format('Y-m-d 00:00:00');
$todayEnd = $currentTime->format('Y-m-d H:i:s');  // Ambil hingga waktu saat ini untuk data real-time
$sqlStartTime = null;
$sqlEndTime = $todayEnd;  // Default: hanya sampai sekarang
$timeFrameDescription = 'hari ini (default)';
if (preg_match('/(\d+)\s*(detik|menit|jam)/i', $userPrompt, $matches)) {
    $value = (int) $matches[1];
    $unit = strtolower($matches[2]);
    switch ($unit) {
        case 'detik':
            $interval = 'SECOND';
            break;
        case 'menit':
            $interval = 'MINUTE';
            break;
        case 'jam':
            $interval = 'HOUR';
            break;
        default:
            $interval = 'MINUTE';
    }
    $endTime = new DateTime();
    $startTime = clone $endTime;
    $startTime->modify("-{$value} {$unit}");
    $sqlStartTime = $startTime->format('Y-m-d H:i:s');
    $sqlEndTime = $endTime->format('Y-m-d H:i:s');
    $timeFrameDescription = "terakhir {$value} {$unit} ({$sqlStartTime} – {$sqlEndTime})";
} elseif (preg_match('/(hari ini|today)/i', $userPrompt)) {
    $sqlStartTime = $todayStart;
    $sqlEndTime = $todayEnd;
    $timeFrameDescription = "hari ini ({$todayStart} – {$todayEnd})";
} elseif (preg_match('/(sampai saat ini|total|keseluruhan|sejak awal)/i', $userPrompt)) {
    $sqlStartTime = null;
    $sqlEndTime = null;
    $timeFrameDescription = 'seluruh data historis';
} else {
    $sqlStartTime = $todayStart;
    $sqlEndTime = $todayEnd;
    $timeFrameDescription = 'hari ini (default)';
}

$sql = 'SELECT timestamp, temperature FROM iot_log WHERE 1=1 ';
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
$sql .= 'ORDER BY timestamp DESC LIMIT 100';
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        // Karena ada LIMIT, kita perlu memastikan bind_param dipanggil dengan parameter yang benar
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
    error_log('SQL Query Failed: ' . $conn->error);
    $rawLog = 'ERROR_DB: Data suhu tidak dapat diambil. (Query Gagal)';
} elseif ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rawLog .= $row['timestamp'] . ',' . $row['temperature'] . "\n";
    }
    $rawLog = implode("\n", array_reverse(explode("\n", trim($rawLog))));
} else {
    $rawLog = "Tidak ada pembacaan suhu yang tercatat dalam rentang waktu: {$timeFrameDescription}.";
}
$stmt->close();
$conn->close();

$systemInstruction = "
Anda adalah Asisten Analisis Data IoT yang sangat terfokus dan akurat dalam bidang monitoring suhu air.
Tugas Anda adalah menganalisis data SUHU AIR dalam Celsius (°C) yang diberikan dalam bagian 'Data Mentah'.
Data ini telah difilter berdasarkan rentang waktu tertentu sesuai permintaan pengguna.
Rentang Waktu yang Digunakan: **{$timeFrameDescription}**.
Format Data Mentah: 'timestamp,temperature'. Temperature adalah suhu air dalam Celsius (nilai float).
Anda HARUS:
1. Hanya menghitung atau menganalisis data yang ada di dalam 'Data Mentah'.
2. Menganalisis data, misalnya:
    - Menghitung suhu rata-rata (mean).
    - Menemukan suhu maksimum (max) dan minimum (min).
    - Menentukan tren suhu (naik/turun/stabil).
3. Memberikan jawaban numerik atau ringkasan singkat yang langsung menjawab pertanyaan, tanpa penjelasan panjang atau asumsi di luar data yang diberikan.
Jika data kosong, jawab sesuai permintaan berdasarkan informasi bahwa tidak ada data suhu dalam rentang waktu tersebut.
";

$fullPrompt = $systemInstruction . "\n\n"
    . "Data Mentah (Sudah Difilter untuk Rentang: {$timeFrameDescription}):\n---\n" . $rawLog . "\n---\n\n"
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
    $should_retry = $curlError || $httpResponseCode === 503;
    if ($should_retry) {
        $retry_count++;
        $waitTime = pow(2, $retry_count) * 5;
        error_log('Gemini API Retry: Attempt ' . $retry_count . ' failed. Code: ' . $httpResponseCode . '. Waiting ' . $waitTime . 's.');
        if ($retry_count < $max_retries) {
            sleep($waitTime);
        }
    } else {
        break;
    }
} while ($retry_count < $max_retries);
if ($curlError) {
    echo 'Error: Gagal menghubungi Gemini API setelah ' . $max_retries . " percobaan. (cURL Error: $curlError)";
    die();
}
if ($httpResponseCode == 200) {
    $responseData = json_decode($geminiResponse, true);
    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        echo $responseData['candidates'][0]['content']['parts'][0]['text'];
    } else {
        error_log('Gemini Response Error: Missing text field or invalid structure. Raw Response: ' . $geminiResponse);
        echo 'Error: Respon Gemini tidak valid atau kosong.';
    }
} else {
    error_log('Gemini HTTP Error: All ' . $max_retries . ' attempts failed. Code: ' . $httpResponseCode . '. Response: ' . $geminiResponse);
    echo 'Error: Gagal menghubungi Gemini API. HTTP Code: ' . $httpResponseCode . ' setelah ' . $max_retries . ' percobaan.';
}
?>