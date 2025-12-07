<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analisis Sensor Minimal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-900 min-h-screen p-4 md:p-10 font-sans antialiased text-gray-100">
    <div class="max-w-4xl mx-auto space-y-8">
        <header class="text-center bg-gray-800 p-6 rounded-2xl shadow-xl border border-gray-700">
            <h1 class="text-4xl font-extrabold text-white tracking-tight flex items-center justify-center gap-3">
                <i class="fas fa-microchip text-cyan-500"></i> Data Analisis Tubrukan Sensor ESP32
            </h1>
            <p class="text-gray-400 mt-2 text-lg">Konsol Analisis Cerdas untuk Device ID: ESP32_SWITCH_01</p>
        </header>
        <main class="bg-gray-800 rounded-2xl p-8 border border-indigo-600/50 shadow-2xl shadow-indigo-600/20">
            <h2 class="text-2xl font-semibold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-robot text-indigo-600 mr-2"></i> Ajukan Pertanyaan ke Gemini
            </h2>
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-sm font-medium text-gray-300 mb-2">Perintah Analisis (Gunakan bahasa natural):</label>
                    <input type="text" id="user_prompt" name="user_prompt" class="w-full px-5 py-4 bg-gray-700 text-white border border-gray-600 rounded-xl focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 outline-none placeholder-gray-500" placeholder="Contoh: Berapa banyak total insiden pada ESP32_SWITCH_01 di hari Minggu?" required>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition transform hover:scale-[1.01] flex items-center justify-center gap-3 tracking-wider uppercase">
                    <i class="fas fa-brain animate-pulse"></i> Jalankan Analisis Data Cerdas
                </button>
            </form>
        </main>
        <section class="bg-gray-800 rounded-2xl p-8 border border-gray-700 shadow-2xl">
            <h2 class="text-2xl font-semibold text-white mb-4 flex items-center gap-3 border-b border-gray-700 pb-3">
                <i class="fas fa-terminal text-cyan-500"></i> Output Konsol Analisis
            </h2>
            <div id="resultOutput" class="p-6 bg-gray-900 border border-gray-600 rounded-xl text-gray-300 min-h-[100px] overflow-auto whitespace-pre-wrap font-mono text-sm leading-relaxed">
                <span class="text-gray-500">[SYSTEM_LOG] Menunggu input dari pengguna.</span>
            </div>
        </section>
        <footer class="mt-10 text-center text-gray-500 text-xs">
            <p>&copy; 2025 Analisis Data Sensor Cerdas.</p>
        </footer>
    </div>

    <script>
        document.getElementById('analysisForm').onsubmit = async (e) => {
            e.preventDefault();
            const p = document.getElementById('user_prompt').value;
            const r = document.getElementById('resultOutput');
            const btn = e.target.querySelector('button');
            const DEVICE_ID = "ESP32_SWITCH_01";
            r.innerHTML = `<div class="flex items-center gap-3 text-cyan-400 animate-pulse"><i class="fas fa-sync-alt fa-spin"></i> Memproses via API Handler...</div>`;
            btn.disabled = true;
            btn.className = 'w-full bg-gray-600 text-white font-bold py-4 px-4 rounded-xl shadow-lg transition duration-300 flex items-center justify-center gap-3 cursor-not-allowed';
            try {
                const res = await fetch('api_handler.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'prompt=' + encodeURIComponent(p) // Mengirim prompt sebagai data POST
                });
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                const text = await res.text();
                r.innerHTML = `<div class="flex items-start gap-3"><i class="fas fa-check-circle text-green-500 mt-1 text-xl flex-shrink-0"></i><div class="flex-grow"><strong class="text-white">Analisis Selesai (dari Backend):</strong><p class="mt-1">${text}</p></div></div>`;
            } catch (err) {
                console.error("Fetch Error:", err);
                r.innerHTML = `<div class="flex items-center gap-3 text-red-500"><i class="fas fa-exclamation-triangle"></i> [ERROR] Gagal memproses data melalui 'api_handler.php'.</div>`;
            } finally {
                btn.disabled = false;
                btn.className = 'w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition duration-300 transform hover:scale-[1.01] flex items-center justify-center gap-3 tracking-wider uppercase';
            }
        };
    </script>
</body>
</html>