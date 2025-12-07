<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis Kualitas Udara (Debu) GP2Y10</title>
    <script type="text/tailwindcss">
        { theme: { extend: { colors: { 'air-primary': '#10b981', 'dust-alert': '#f59e0b', 'dark-contrast': '#1f2937' }, fontFamily: { sans: ['Inter', 'sans-serif'] } } } }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-blue-50 min-h-screen flex flex-col items-center py-12 font-sans text-dark-contrast">
    <div class="w-full max-w-xl px-4">
        <header class="mb-10 text-center p-6 bg-white rounded-2xl shadow-xl border-b-4 border-air-primary">
            <i class="fas fa-smog text-dust-alert text-5xl mb-3 animate-pulse"></i>
            <h1 class="text-3xl font-extrabold text-dark-contrast tracking-tight">
                Analisis Kualitas Udara (Debu)
            </h1>
            <p class="text-gray-600 mt-1">Gunakan AI Gemini untuk menganalisis kepadatan debu ($\mu \text{g/m}^3$) dari sensor GP2Y1010AU0F.</p>
        </header>
        <main class="bg-white rounded-2xl shadow-xl p-8 mb-8 border-l-8 border-dust-alert/70">
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-base font-bold text-dark-contrast mb-2">
                        <i class="fas fa-question-circle mr-2 text-air-primary"></i>
                        Masukan Query Analisis Debu:
                    </label>
                    <input 
                        type="text" 
                        id="user_prompt" 
                        name="user_prompt" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-4 focus:ring-dust-alert/20 focus:border-dust-alert outline-none transition duration-150"
                        placeholder="Contoh: Berapa rata-rata kepadatan debu hari ini? Nilai tertinggi dalam 1 jam?" 
                        required
                    >
                </div>
                <button 
                    type="submit" 
                    id="submitButton"
                    class="w-full bg-air-primary hover:bg-green-700 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-air-primary/50 transition duration-200 transform hover:scale-[1.01] flex items-center justify-center gap-2"
                >
                    <i class="fas fa-wind"></i>
                    Analisis Kepadatan Debu
                </button>
            </form>
        </main>
        <section class="bg-white rounded-2xl shadow-xl p-8 border-r-8 border-air-primary/70">
            <h2 class="text-xl font-bold text-dark-contrast mb-4 flex items-center gap-2 border-b border-gray-200 pb-3">
                <i class="fas fa-chart-line text-dust-alert"></i>
                Laporan & Rekomendasi Gemini AI
            </h2>
            <div 
                id="resultOutput" 
                class="p-4 bg-gray-100 border border-gray-300 rounded-xl text-dark-contrast min-h-[100px] leading-relaxed"
            >
                Menunggu data kepadatan debu ($\mu \text{g/m}^3$) untuk dianalisis. Coba tanyakan: "Apakah udara bersih?"
            </div>
        </section>
        <footer class="mt-12 text-center text-gray-500 text-xs">
            <p>&copy; 2025 Proyek Udara Bersih. Analisis Kualitas Udara Didukung oleh <span class="text-dark-contrast font-semibold">Gemini AI</span>.</p>
        </footer>
    </div>
    <script>
    document.getElementById('analysisForm').onsubmit = async function(e) {
        e.preventDefault();
        const prompt = document.getElementById('user_prompt').value;
        const resultDiv = document.getElementById('resultOutput');
        const submitButton = document.getElementById('submitButton');
        const loadingHtml = '<div class="flex items-center gap-2 text-dust-alert"><i class="fas fa-spinner fa-spin"></i> Memanggil AI Gemini untuk analisis debu...</div>';
        const initialButtonHtml = '<i class="fas fa-wind"></i> Analisis Kepadatan Debu';
        submitButton.disabled = true;
        submitButton.classList.remove('bg-air-primary', 'hover:bg-green-700');
        submitButton.classList.add('bg-gray-400');
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses Data Udara...';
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
                    <i class="fas fa-robot text-dark-contrast mt-1 flex-shrink-0"></i>
                    <div class="space-y-1">
                        <strong class="text-lg text-dark-contrast">Gemini Merespons:</strong>
                        <p class="whitespace-pre-wrap">${data}</p>
                    </div>
                </div>
            `;
        } catch(error) {
            console.error("Fetch Error:", error);
            resultDiv.innerHTML = `<div class="p-3 bg-red-100 text-dust-alert border border-dust-alert/50 rounded-lg"><span class="font-bold">!!! ERROR !!!</span> Terjadi kesalahan jaringan: ${error.message}</div>`;
        } finally {
            submitButton.disabled = false;
            submitButton.classList.remove('bg-gray-400');
            submitButton.classList.add('bg-air-primary', 'hover:bg-green-700');
            submitButton.innerHTML = initialButtonHtml;
        }
    };
    </script>
</body>
</html>