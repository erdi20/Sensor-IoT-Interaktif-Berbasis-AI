<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis IoT — Water Level</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Konfigurasi Tema Tailwind CSS Kustom untuk warna air -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'water-blue': '#0ea5e9', // Sky-500
                        'accent-green': '#10b981', // Emerald-500
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen py-10 font-sans text-gray-800">

    <div class="w-full max-w-3xl mx-auto px-4 space-y-8">
        <!-- HEADER (Tema Terang & Fokus) -->
        <header class="text-center mb-8 bg-white p-8 rounded-3xl shadow-xl border-t-4 border-water-blue/80">
            <i class="fas fa-water text-water-blue text-5xl mb-3 animate-pulse"></i>
            <h1 class="text-3xl font-extrabold text-gray-900 mb-1">
                Analisis Ketinggian Air
            </h1>
            <p class="text-gray-500 text-base">Menganalisis data sensor ADC mentah (0-4095) menggunakan kecerdasan buatan.</p>
        </header>

        <!-- MAIN INTERACTION SECTION - Card Elegan -->
        <main class="bg-white rounded-3xl shadow-2xl p-8 border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center gap-2 border-b pb-3">
                <i class="fas fa-search text-water-blue"></i> Ajukan Pertanyaan
            </h2>
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-sm font-medium text-gray-700 mb-2">
                        Perintah Analisis Spesifik:
                    </label>
                    <input 
                        type="text" 
                        id="user_prompt" 
                        name="user_prompt" 
                        class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-accent-green focus:border-accent-green outline-none transition duration-150 shadow-inner"
                        placeholder="Contoh: Berapa rata-rata level air dalam 30 menit terakhir?" 
                        required
                    >
                </div>
                <button 
                    type="submit" 
                    class="w-full bg-accent-green hover:bg-emerald-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-accent-green/40 transition duration-200 flex items-center justify-center gap-2 transform hover:scale-[1.01]"
                >
                    <i class="fas fa-chart-line"></i> Analisis Data
                </button>
            </form>
        </main>

        <!-- ANALYSIS RESULTS SECTION - Output Console -->
        <section class="bg-white rounded-3xl shadow-2xl p-8 border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center gap-2 border-b pb-3">
                <i class="fas fa-comments text-accent-green"></i> Hasil Analisis AI
            </h2>
            <div 
                id="resultOutput" 
                class="p-5 bg-water-blue/5 border border-water-blue/30 rounded-xl text-gray-700 min-h-[100px] leading-relaxed"
            >
                <div class="text-gray-500 italic">Analisis siap dieksekusi. Masukkan pertanyaan di atas.</div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="mt-10 text-center text-gray-400 text-sm">
            <p>Sistem Pemantauan Level Air &copy; 2025.</p>
        </footer>
    </div>

    <script>
    document.getElementById('analysisForm').onsubmit = function(e) {
        e.preventDefault();
        const prompt = document.getElementById('user_prompt').value;
        const resultDiv = document.getElementById('resultOutput');
        const submitButton = e.target.querySelector('button');

        // Nonaktifkan tombol dan tampilkan loading
        submitButton.disabled = true;
        submitButton.classList.remove('bg-accent-green', 'hover:bg-emerald-600', 'shadow-accent-green/40');
        submitButton.classList.add('bg-gray-400', 'cursor-not-allowed');

        resultDiv.innerHTML = '<div class="flex items-center gap-3 text-water-blue"><i class="fas fa-spinner fa-spin"></i> Memproses data via API Handler...</div>';

        fetch('api_handler.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'prompt=' + encodeURIComponent(prompt)
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(data => {
            // Tampilkan hasil sukses
            resultDiv.innerHTML = `
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-accent-green mt-1 text-xl flex-shrink-0"></i>
                    <div class="flex-grow">
                        <strong>Hasil Analisis:</strong>
                        <p class="mt-1">${data}</p>
                    </div>
                </div>`;
        })
        .catch(error => {
            console.error("Fetch Error:", error);
            // Tampilkan pesan error
            resultDiv.innerHTML = `
                <div class="flex items-center gap-3 text-red-600">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Terjadi kesalahan saat menghubungi backend: ${error.message}
                </div>`;
        })
        .finally(() => {
            // Aktifkan kembali tombol
            submitButton.disabled = false;
            submitButton.classList.remove('bg-gray-400', 'cursor-not-allowed');
            submitButton.classList.add('bg-accent-green', 'hover:bg-emerald-600', 'shadow-accent-green/40');
        });
    };
    </script>
</body>
</html>