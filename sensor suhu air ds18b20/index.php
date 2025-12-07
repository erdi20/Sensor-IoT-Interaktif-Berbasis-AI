<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis Suhu Air DS18B20</title>
    <script type="text/tailwindcss">
        { theme: { extend: { colors: { 'water-cold': '#06b6d4', 'temp-alert': '#ef4444', 'deep-navy': '#1e3a8a' }, fontFamily: { sans: ['Inter', 'sans-serif'] } } } }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen flex flex-col items-center py-12 font-sans text-gray-800">
    <div class="w-full max-w-xl px-4">
        <header class="mb-10 text-center p-6 bg-white rounded-2xl shadow-xl border-b-4 border-water-cold">
            <i class="fas fa-temperature-full text-temp-alert text-5xl mb-3"></i>
            <h1 class="text-3xl font-extrabold text-deep-navy tracking-tight">
                Analisis Data Suhu Air
            </h1>
            <p class="text-gray-600 mt-1">Identifikasi fluktuasi dan anomali suhu air real-time menggunakan AI Gemini.</p>
        </header>
        <main class="bg-white rounded-2xl shadow-xl p-8 mb-8 border-l-8 border-temp-alert/70">
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-base font-bold text-deep-navy mb-2">
                        <i class="fas fa-question-circle mr-2 text-water-cold"></i>
                        Masukan Query Analisis Suhu:
                    </label>
                    <input 
                        type="text" 
                        id="user_prompt" 
                        name="user_prompt" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-4 focus:ring-temp-alert/20 focus:border-temp-alert outline-none transition duration-150"
                        placeholder="Contoh: Berapa suhu rata-rata air dalam 1 jam terakhir dan trennya?" 
                        required
                    >
                </div>
                <button 
                    type="submit" 
                    id="submitButton"
                    class="w-full bg-temp-alert hover:bg-red-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-temp-alert/50 transition duration-200 transform hover:scale-[1.01] flex items-center justify-center gap-2"
                >
                    <i class="fas fa-fire-alt"></i>
                    Analisis Fluktuasi Suhu
                </button>
            </form>
        </main>
        <section class="bg-white rounded-2xl shadow-xl p-8 border-r-8 border-water-cold/70">
            <h2 class="text-xl font-bold text-deep-navy mb-4 flex items-center gap-2 border-b border-gray-200 pb-3">
                <i class="fas fa-chart-line text-water-cold"></i>
                Laporan & Rekomendasi Gemini AI
            </h2>
            <div 
                id="resultOutput" 
                class="p-4 bg-gray-50 border border-gray-300 rounded-xl text-gray-700 min-h-[100px] leading-relaxed"
            >
                Menunggu data suhu air untuk dianalisis. Coba tanyakan: "Apakah suhu melebihi batas aman?"
            </div>
        </section>
        <footer class="mt-12 text-center text-gray-500 text-xs">
            <p>&copy; 2025 Proyek Akuatik. Analisis Suhu DS18B20 Didukung oleh <span class="text-deep-navy font-semibold">Gemini AI</span>.</p>
        </footer>
    </div>

    <script>
    document.getElementById('analysisForm').onsubmit = async function(e) {
        e.preventDefault();
        const prompt = document.getElementById('user_prompt').value;
        const resultDiv = document.getElementById('resultOutput');
        const submitButton = document.getElementById('submitButton');
        const loadingHtml = '<div class="flex items-center gap-2 text-temp-alert"><i class="fas fa-spinner fa-spin"></i> Memanggil AI Gemini untuk analisis suhu...</div>';
        const initialButtonHtml = '<i class="fas fa-fire-alt"></i> Analisis Fluktuasi Suhu';
        submitButton.disabled = true;
        submitButton.classList.remove('bg-temp-alert', 'hover:bg-red-600');
        submitButton.classList.add('bg-gray-400');
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses Data Suhu...';
        resultDiv.innerHTML = loadingHtml;
        try {
            const res = await fetch('api_handler.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'prompt=' + encodeURIComponent(prompt)
            });
            if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
            const data = await res.text();
            resultDiv.innerHTML = `
                <div class="flex items-start gap-2">
                    <i class="fas fa-robot text-deep-navy mt-1 flex-shrink-0"></i>
                    <div class="space-y-1">
                        <strong class="text-lg text-deep-navy">Gemini Merespons:</strong>
                        <p class="whitespace-pre-wrap">${data}</p>
                    </div>
                </div>
            `;
        } catch(error) {
            console.error("Fetch Error:", error);
            resultDiv.innerHTML = `<div class="p-3 bg-red-100 text-temp-alert border border-temp-alert/50 rounded-lg"><span class="font-bold">!!! ERROR !!!</span> Terjadi kesalahan jaringan: ${error.message}</div>`;
        } finally {
            submitButton.disabled = false;
            submitButton.classList.remove('bg-gray-400');
            submitButton.classList.add('bg-temp-alert', 'hover:bg-red-600');
            submitButton.innerHTML = initialButtonHtml;
        }
    };
    </script>
</body>
</html>