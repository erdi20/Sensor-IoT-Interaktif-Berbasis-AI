<?php
if (basename($_SERVER['PHP_SELF']) === 'api_handler.php' || isset($_POST['prompt'])) {
    set_time_limit(120);
    $servername = 'localhost';
    $db_username = '';
    $db_password = '';
    $dbname     = '_tbl_sensor';

    // API KEY GEMINI (punya kamu)
    $GEMINI_API_KEY = '';
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $GEMINI_API_KEY;
    $userPrompt = isset($_POST['prompt']) ? trim($_POST['prompt']) : null;
    $conn = new mysqli($servername, $db_username, $db_password, $dbname);
    if ($conn->connect_error) {
        error_log('Database Error: ' . $conn->connect_error);
        die('Error: Koneksi database gagal');
    }
    if ($userPrompt !== null) {
        $currentTime = new DateTime();
        $todayStart = $currentTime->format('Y-m-d 00:00:00');
        $todayEnd   = $currentTime->format('Y-m-d H:i:s');

        $sqlStartTime = null;
        $sqlEndTime   = null;
        $timeFrameDescription = 'keseluruhan data';
        if (preg_match('/(\d+)\s*(detik|menit|jam)/i', $userPrompt, $matches)) {
            $value = (int)$matches[1];
            $unit  = strtolower($matches[2]);
            $endTime = new DateTime();
            $startTime = clone $endTime;
            $startTime->modify("-{$value} {$unit}");
            $sqlStartTime = $startTime->format('Y-m-d H:i:s');
            $sqlEndTime   = $endTime->format('Y-m-d H:i:s');
            $timeFrameDescription = "terakhir {$value} {$unit}";
        } elseif (preg_match('/(hari ini|today)/i', $userPrompt)) {
            $sqlStartTime = $todayStart;
            $sqlEndTime   = $todayEnd;
            $timeFrameDescription = "hari ini";
        } else {
            $sqlStartTime = $todayStart;
            $sqlEndTime   = $todayEnd;
            $timeFrameDescription = 'hari ini (default)';
        }
        $sql = "SELECT time_stamp, moisture_level FROM iot_log WHERE 1=1 ";
        $params = [];
        $types  = '';
        if ($sqlStartTime !== null) {
            $sql .= "AND time_stamp >= ? ";
            $params[] = $sqlStartTime;
            $types .= 's';
        }
        if ($sqlEndTime !== null) {
            $sql .= "AND time_stamp <= ? ";
            $params[] = $sqlEndTime;
            $types .= 's';
        }
        $sql .= "ORDER BY time_stamp ASC";
        $stmt = $conn->prepare($sql);
        $rawLog = "";
        if ($stmt) {
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $rawLog .= $row['time_stamp'] . "," . $row['moisture_level'] . "\n";
                }
            } else {
                $rawLog = "Tidak ada data kelembapan tanah untuk: {$timeFrameDescription}.";
            }
            $stmt->close();
        } else {
            $rawLog = "ERROR: Query gagal dijalankan!";
        }
        $conn->close();
        $systemInstruction = "
Anda adalah Asisten Analisis Data IoT Pertanian yang fokus pada data kelembapan tanah.
Range sensor: 0 (kering) - 4095 (basah).
Analisis hanya berdasarkan 'Data Mentah'.

Tugas:
1. Hitung rata-rata, minimum, dan maksimum moisture_level.
2. Jelaskan kondisi tanah berdasarkan statistik.
3. Berikan jawaban singkat dan langsung menjawab pertanyaan pengguna.
4. Rentang waktu analisis: {$timeFrameDescription}.
";
        $fullPrompt = $systemInstruction .
            "\n\nData Mentah:\n---\n{$rawLog}\n---\n\nPertanyaan Pengguna:\n{$userPrompt}";
        $payload = json_encode([
            "contents" => [
                [
                    "parts" => [
                        ["text" => $fullPrompt]
                    ]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.1
            ]
        ]);
        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode == 200) {
            $json = json_decode($response, true);
            if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
                echo $json['candidates'][0]['content']['parts'][0]['text'];
            } else {
                echo "Error: Struktur respon Gemini tidak valid.";
            }
        } else {
            echo "Error API Gemini. HTTP Code: " . $httpCode;
        }
        die();
    }
}
?>
