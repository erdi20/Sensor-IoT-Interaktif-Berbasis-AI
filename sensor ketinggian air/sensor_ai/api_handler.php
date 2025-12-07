<?php
set_time_limit(120);
$servername = 'localhost';
$db_username = '';
$db_password = '##';
$dbname = 'rinanda_sensorai';
// Gemini API
$GEMINI_API_KEY = ''; // <-- ganti
$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $GEMINI_API_KEY;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['prompt'])) {
    http_response_code(400);
    die('Invalid request.');
}
$userPrompt = trim($_POST['prompt']);

$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    error_log('DB Connection failed: ' . $conn->connect_error);
    die('Error 500: Database connection failed.');
}

// Waktu (default hari ini)
$currentTime = new DateTime();
$todayStart = $currentTime->format('Y-m-d 00:00:00');
$todayEnd = $currentTime->format('Y-m-d 23:59:59');

$sqlStartTime = null;
$sqlEndTime = null;
$timeFrameDescription = 'seluruh data historis';

// Deteksi pola waktu seperti "5 menit", "hari ini", "sejak awal"
if (preg_match('/(\d+)\s*(detik|menit|jam)/i', $userPrompt, $matches)) {
    $value = (int)$matches[1];
    $unit = strtolower($matches[2]);
    switch ($unit) {
        case 'detik': $interval = 'SECOND'; break;
        case 'menit': $interval = 'MINUTE'; break;
        case 'jam': $interval = 'HOUR'; break;
        default: $interval = 'MINUTE';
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
    // default: hari ini
    $sqlStartTime = $todayStart;
    $sqlEndTime = $todayEnd;
    $timeFrameDescription = 'hari ini (default)';
}

// Build SQL: ambil kolom voltage_reading
$sql = 'SELECT timestamp, voltage_reading FROM iot_log WHERE 1=1 ';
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
    die('Query prepare failed.');
}

// Bangun rawLog dan statistik
$rawLog = '';
$values = [];
$lastTimestamp = null;
$lastValue = null;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $ts = $row['timestamp'];
        $val = (int)$row['voltage_reading'];
        $rawLog .= $ts . ',' . $val . "\n";
        $values[] = $val;
        $lastTimestamp = $ts;
        $lastValue = $val;
    }
} else {
    $rawLog = ''; // kosong
}

$stmt->close();
$conn->close();

// Hitung statistik (jika ada)
$statsText = '';
if (count($values) > 0) {
    $count = count($values);
    $min = min($values);
    $max = max($values);
    $avg = array_sum($values) / $count;
    $statsText = "Count={$count}, Min={$min}, Max={$max}, Avg=" . round($avg,2) . ", Last={$lastValue} @ {$lastTimestamp}";
} else {
    $statsText = "Tidak ada pembacaan pada rentang waktu: {$timeFrameDescription}.";
    $rawLog = $statsText;
}

// Instruksi sistem untuk AI (konteks water level)
$systemInstruction = "
Anda adalah Asisten Analisis Data IoT berfokus pada SENSOR KETINGGIAN AIR (nilai raw ADC/tegangan).
Rentang Waktu yang Digunakan: **{$timeFrameDescription}**.
Format Data Mentah: 'timestamp,voltage_reading' (nilai integer ADC 0-4095).
Anda HARUS:
1. Hanya gunakan data yang ada dalam bagian 'Data Mentah'.
2. Jika diminta ringkasan/nilai, berikan angka langsung: total pembacaan, min, max, rata-rata, nilai terakhir dan waktu terakhir.
3. Jika pengguna meminta interpretasi (mis. 'apakah air penuh?'), arahkan: Anda hanya boleh menjawab jika ada aturan konversi; jika tidak ada, katakan 'tidak cukup informasi untuk menentukan level persentase'.
Jika data kosong, katakan bahwa tidak ada pembacaan.
";

// Siapkan fullPrompt (kirimkan statistik & data mentah)
$fullPrompt = $systemInstruction . "\n\n"
    . "Ringkasan Statistik: " . $statsText . "\n\n"
    . "Data Mentah (Sudah Difilter untuk Rentang: {$timeFrameDescription}):\n---\n" . ($rawLog ?: "TIDAK ADA DATA") . "\n---\n\n"
    . "Pertanyaan Pengguna:\n" . $userPrompt;

// Jika tidak menaruh API Key, kita bisa fallback dan jawab ringkasan langsung
if (empty($GEMINI_API_KEY)) {
    // Balikkan ringkasan sederhana (tanpa memanggil Gemini)
    if (count($values) > 0) {
        echo "Ringkasan: " . $statsText;
    } else {
        echo $statsText;
    }
    exit;
}

// Siapkan payload untuk Gemini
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

// cURL ke Gemini (retry simple)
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
        if ($retry_count < $max_retries) {
            sleep(pow(2, $retry_count));
        }
    } else {
        break;
    }
} while ($retry_count < $max_retries);

if ($curlError) {
    echo 'Error: Gagal menghubungi Gemini API. (cURL Error: ' . $curlError . ')';
    exit;
}

if ($httpResponseCode == 200) {
    $responseData = json_decode($geminiResponse, true);
    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        echo $responseData['candidates'][0]['content']['parts'][0]['text'];
    } else {
        error_log('Gemini Response Error: ' . $geminiResponse);
        echo 'Error: Respon Gemini tidak valid atau kosong.';
    }
} else {
    error_log('Gemini HTTP Error: Code ' . $httpResponseCode . ' Response: ' . $geminiResponse);
    echo 'Error: Gagal menghubungi Gemini API. HTTP Code: ' . $httpResponseCode;
}
?>
