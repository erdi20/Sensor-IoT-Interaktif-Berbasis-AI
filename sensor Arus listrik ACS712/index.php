<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis Arus Listrik (ACS712)</title>
    <script type="text/tailwindcss">
        { theme: { extend: { colors: { 'power-blue': '#3b82f6', 'energy-alert': '#f97316', 'dark-bg': '#1f2937' }, fontFamily: { sans: ['Inter', 'sans-serif'] } } } }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-900 min-h-screen flex flex-col items-center py-12 font-sans text-white">
    <div class="w-full max-w-xl px-4">
        <header class="mb-10 text-center p-6 bg-gray-800 rounded-2xl shadow-xl border-b-4 border-power-blue">
            <i class="fas fa-bolt text-energy-alert text-5xl mb-3 animate-pulse"></i>
            <h1 class="text-3xl font-extrabold text-white tracking-tight">
                Analisis Data Arus Listrik (ACS712)
            </h1>
            <p class="text-gray-400 mt-1">Gunakan AI Gemini untuk menganalisis pola konsumsi Arus (Amper) dari sensor ACS712.</p>
        </header>
        <main class="bg-gray-800 rounded-2xl shadow-xl p-8 mb-8 border-l-8 border-energy-alert/70">
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-base font-bold text-white mb-2">
                        <i class="fas fa-question-circle mr-2 text-power-blue"></i>
                        Masukan Query Analisis Arus:
                    </label>
                    <input 
                        type="text" 
                        id="user_prompt" 
                        name="user_prompt" 
                        class="w-full px-4 py-3 border border-gray-600 bg-gray-700 text-white rounded-xl focus:ring-4 focus:ring-energy-alert/20 focus:border-energy-alert outline-none transition duration-150"
                        placeholder="Contoh: Berapa rata-rata Arus (A) hari ini? Kapan konsumsi daya mencapai puncaknya?" 
                        required
                    >
                </div>
                <button 
                    type="submit" 
                    id="submitButton"
                    class="w-full bg-power-blue hover:bg-blue-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-power-blue/50 transition duration-200 transform hover:scale-[1.01] flex items-center justify-center gap-2"
                >
                    <i class="fas fa-charging-station"></i>
                    Analisis Pola Arus Listrik
                </button>
            </form>
        </main>
        <section class="bg-gray-800 rounded-2xl shadow-xl p-8 border-r-8 border-power-blue/70">
            <h2 class="text-xl font-bold text-white mb-4 flex items-center gap-2 border-b border-gray-700 pb-3">
                <i class="fas fa-chart-bar text-energy-alert"></i>
                Wawasan & Rekomendasi Gemini AI
            </h2>
            <div 
                id="resultOutput" 
                class="p-4 bg-gray-700 border border-gray-600 rounded-xl text-gray-200 min-h-[100px] leading-relaxed"
            >
                Menunggu data Arus (Amper) untuk dianalisis. Coba tanyakan: "Apakah ada lonjakan Arus dalam 24 jam terakhir?"
            </div>
        </section>
        <footer class="mt-12 text-center text-gray-500 text-xs">
            <p>&copy; 2025 Proyek Daya. Analisis ACS712 Didukung oleh <span class="text-power-blue font-semibold">Gemini AI</span>.</p>
        </footer>
    </div>
    <script>
    document.getElementById('analysisForm').onsubmit = async function(e) {
        e.preventDefault();
        const prompt = document.getElementById('user_prompt').value;
        const resultDiv = document.getElementById('resultOutput');
        const submitButton = document.getElementById('submitButton');
        const loadingHtml = '<div class="flex items-center gap-2 text-energy-alert"><i class="fas fa-spinner fa-spin"></i> Memanggil AI Gemini untuk analisis daya...</div>';
        const initialButtonHtml = '<i class="fas fa-charging-station"></i> Analisis Pola Arus Listrik';
        submitButton.disabled = true;
        submitButton.classList.remove('bg-power-blue', 'hover:bg-blue-600');
        submitButton.classList.add('bg-gray-500'); // Disabled color
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses Data Arus...';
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
                    <i class="fas fa-robot text-power-blue text-lg mt-1 flex-shrink-0"></i>
                    <div class="space-y-1">
                        <strong class="text-lg text-white">Gemini Merespons:</strong>
                        <p class="whitespace-pre-wrap">${data}</p>
                    </div>
                </div>
            `;
        } catch(error) {
            console.error("Fetch Error:", error);
            resultDiv.innerHTML = `<div class="p-3 bg-red-800 text-red-300 border border-red-500 rounded-lg"><span class="font-bold">!!! ERROR !!!</span> Terjadi kesalahan jaringan: ${error.message}</div>`;
        } finally {
            submitButton.disabled = false;
            submitButton.classList.remove('bg-gray-500');
            submitButton.classList.add('bg-power-blue', 'hover:bg-blue-600');
            submitButton.innerHTML = initialButtonHtml;
        }
    };
    </script>
</body>
</html>