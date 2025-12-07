<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis IoT Sensor Ultrasonik</title>
    <script type="text/tailwindcss">
        {
            theme: {
                extend: {
                    colors: {
                        'ultrasonic-primary': '#14b8a6', // Cyan/Teal-500, Mewakili Gelombang
                        'measurement-accent': '#facc15', // Amber/Yellow-400, Mewakili Data Penting
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-900 min-h-screen py-10 font-sans text-gray-100">
    <div class="w-full max-w-2xl mx-auto px-4 space-y-8">
        <header class="text-center mb-8 bg-gray-800 p-8 shadow-[0_0_20px_rgba(20,184,166,0.4)] border border-ultrasonic-primary/50">
            <i class="fas fa-wave-square text-ultrasonic-primary text-5xl mb-3 animate-pulse"></i>
            <h1 class="text-3xl font-extrabold text-white mb-1">
                Analisis Data Jarak Sensor Ultrasonik
            </h1>
            <p class="text-gray-400 text-base">Gunakan AI Gemini untuk menganalisis pembacaan jarak (cm).</p>
        </header>
        <main class="bg-gray-800 rounded-lg shadow-2xl p-6 mb-8 border border-gray-700">
            <h2 class="text-xl font-semibold text-measurement-accent mb-5 flex items-center gap-2 border-b-[1px] border-gray-700 pb-3">
                <i class="fas fa-ruler-combined text-ultrasonic-primary"></i> Input Pertanyaan Analisis
            </h2>
            <form id="analysisForm" class="space-y-6">
                <div>
                    <label for="user_prompt" class="block text-sm font-medium text-gray-400 mb-2">
                        Masukan Pertanyaan Analisis (Jarak/Kecepatan):
                    </label>
                    <input 
                        type="text" 
                        id="user_prompt" 
                        name="user_prompt" 
                        class="w-full px-4 py-3 border-[3px] border-gray-600 bg-gray-900 text-white rounded-md focus:border-ultrasonic-primary focus:ring-[4px] focus:ring-ultrasonic-primary/50 outline-none transition duration-150"
                        placeholder="Contoh: Berapa rata-rata jarak yang diukur dalam 10 menit terakhir?" 
                        required
                    >
                </div>
                <button 
                    type="submit" 
                    class="w-full bg-ultrasonic-primary hover:bg-teal-600 text-gray-900 font-bold py-3 px-4 rounded-md shadow-lg shadow-ultrasonic-primary/40 transition duration-200 flex items-center justify-center gap-2 transform hover:scale-[1.005]"
                >
                    <i class="fas fa-calculator"></i> Proses Data dengan AI
                </button>
            </form>
        </main>
        <section class="bg-gray-800 rounded-lg shadow-2xl p-6 border border-gray-700">
            <h2 class="text-xl font-semibold text-measurement-accent mb-4 flex items-center gap-2 border-b-[1px] border-gray-700 pb-3">
                <i class="fas fa-robot text-ultrasonic-primary"></i> Output Konsol Gemini
            </h2>
            <div 
                id="resultOutput" 
                class="p-4 bg-[#0b1b2f] border-l-[4px] border-measurement-accent text-gray-300 min-h-[100px] font-mono text-sm leading-relaxed"
            >
                <div class="text-gray-500 italic">Menunggu input dari pengguna untuk memulai analisis jarak.</div>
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
        submitButton.disabled = true;
        submitButton.classList.remove('bg-ultrasonic-primary', 'hover:bg-teal-600', 'shadow-ultrasonic-primary/40');
        submitButton.classList.add('bg-gray-600', 'cursor-not-allowed', 'shadow-none');
        resultDiv.innerHTML = '<div class="flex items-center gap-3 text-measurement-accent"><i class="fas fa-spinner fa-spin"></i> Memproses data via API Handler...</div>';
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
                <div class="flex items-start gap-3 text-gray-300">
                    <i class="fas fa-robot text-ultrasonic-primary mt-1 text-xl flex-shrink-0"></i>
                    <div class="flex-grow">
                        <strong>Gemini Menjawab:</strong>
                        <p class="mt-1">${data}</p>
                    </div>
                </div>`;
        })
        .catch(error => {
            console.error("Fetch Error:", error);
            resultDiv.innerHTML = `
                <div class="flex items-center gap-3 text-red-500">
                    <i class="fas fa-exclamation-triangle"></i> 
                    [ERROR KONEKSI] Gagal menghubungi backend: ${error.message}
                </div>`;
        })
        .finally(() => {
            submitButton.disabled = false;
            submitButton.classList.remove('bg-gray-600', 'cursor-not-allowed', 'shadow-none');
            submitButton.classList.add('bg-ultrasonic-primary', 'hover:bg-teal-600', 'shadow-ultrasonic-primary/40');
        });
    };
    </script>
</body>
</html>