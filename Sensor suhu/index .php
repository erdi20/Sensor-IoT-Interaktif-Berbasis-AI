<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis IoT dengan Gemini</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'temp-orange': '#f97316', // Orange-600
                        'data-green': '#14b8a6', // Teal-500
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
<body class="bg-gray-100 min-h-screen py-10 font-sans text-gray-800">
    <div class="w-full max-w-2xl mx-auto px-4 space-y-8">
        <header class="text-center mb-8 bg-white p-6 shadow-md border-b-4 border-temp-orange">
            <i class="fas fa-thermometer-half text-temp-orange text-4xl mb-2"></i>
            <h1 class="text-3xl font-bold text-gray-900 mb-1">
                Analisis Data Suhu & Kelembaban (DHT11)
            </h1>
            <p class="text-gray-500 text-base">Gunakan AI Gemini untuk menganalisis data sensor Anda.</p>
        </header>
        <main class="bg-white rounded-lg shadow-xl p-6 mb-8 border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-700 mb-5 flex items-center gap-2 border-b-2 border-gray-100 pb-3">
                <i class="fas fa-microchip text-data-green"></i> Input Pertanyaan
            </h2>
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-sm font-medium text-gray-700 mb-2">
                        Masukan Analisis Data (Suhu/Kelembaban):
                    </label>
                    <input 
                        type="text" 
                        id="user_prompt" 
                        name="user_prompt" 
                        class="w-full px-4 py-3 border-2 border-gray-300 rounded-md focus:border-data-green focus:ring focus:ring-data-green/50 outline-none transition duration-150"
                        placeholder="Contoh: Berapa rata-rata suhu dalam 1 jam terakhir?" 
                        required
                    >
                </div>
                <button 
                    type="submit" 
                    class="w-full bg-temp-orange hover:bg-orange-700 text-white font-semibold py-3 px-4 rounded-md shadow-lg shadow-temp-orange/40 transition duration-200 flex items-center justify-center gap-2 transform hover:scale-[1.005]"
                >
                    <i class="fas fa-brain"></i> Analisis Data dengan AI
                </button>
            </form>
        </main>
        <section class="bg-white rounded-lg shadow-xl p-6 border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center gap-2 border-b-2 border-gray-100 pb-3">
                <i class="fas fa-laptop-code text-temp-orange"></i> Output Konsol Gemini
            </h2>
            <div 
                id="resultOutput" 
                class="p-4 bg-gray-50 border-l-4 border-data-green text-gray-700 min-h-[100px] font-mono text-sm"
            >
                <div class="text-gray-500 italic">Menunggu input dari pengguna untuk memulai analisis.</div>
            </div>
        </section>
        <footer class="mt-10 text-center text-gray-500 text-sm">
            <p>&copy; 2025 Dashboard IoT. Ditenagai oleh AI Gemini.</p>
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
        submitButton.classList.remove('bg-temp-orange', 'hover:bg-orange-700', 'shadow-temp-orange/40');
        submitButton.classList.add('bg-gray-400', 'cursor-not-allowed', 'shadow-none');
        resultDiv.innerHTML = '<div class="flex items-center gap-3 text-data-green"><i class="fas fa-spinner fa-spin"></i> Memproses data via API Handler...</div>';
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
            resultDiv.innerHTML = `
                <div class="flex items-start gap-3 text-gray-800">
                    <i class="fas fa-robot text-temp-orange mt-1 text-xl flex-shrink-0"></i>
                    <div class="flex-grow">
                        <strong>Gemini Menjawab:</strong>
                        <p class="mt-1">${data}</p>
                    </div>
                </div>`;
        })
        .catch(error => {
            console.error("Fetch Error:", error);
            resultDiv.innerHTML = `
                <div class="flex items-center gap-3 text-red-600">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Terjadi kesalahan saat menghubungi backend: ${error.message}
                </div>`;
        })
        .finally(() => {
            submitButton.disabled = false;
            submitButton.classList.remove('bg-gray-400', 'cursor-not-allowed', 'shadow-none');
            submitButton.classList.add('bg-temp-orange', 'hover:bg-orange-700', 'shadow-temp-orange/40');
        });
    };
    </script>
</body>
</html>