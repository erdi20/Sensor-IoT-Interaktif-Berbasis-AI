<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis Kelembaban Tanah</title>
    <script type="text/tailwindcss">
        { theme: { extend: { colors: { 'soil-water': '#06b6d4', 'plant-green': '#10b981', 'earth-brown': '#78350f' }, fontFamily: { sans: ['Inter', 'sans-serif'] } } } }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen font-sans text-gray-800">

    <!-- NAVBAR: Clean, Water-Themed Navigation -->
    <nav class="bg-white border-b-4 border-soil-water/80 sticky top-0 z-10 shadow-lg">
        <div class="w-full max-w-xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="text-lg font-bold tracking-tight text-gray-700 flex items-center">
                <i class="fas fa-seedling text-plant-green mr-2"></i> Hydro <span class="text-soil-water">Monitor</span>
            </div>
            <div class="flex space-x-6 text-sm">
                <a href="#dashboard" class="text-soil-water font-semibold hover:text-cyan-700 transition duration-150"><i class="fas fa-tachometer-alt mr-1"></i> Dashboard</a>
                <a href="#log" class="text-gray-500 hover:text-plant-green transition duration-150"><i class="fas fa-history mr-1"></i> Riwayat</a>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="w-full max-w-xl mx-auto px-4 space-y-8 pt-10">
        
        <!-- HEADER: Soil Moisture Focus -->
        <header id="dashboard" class="text-center p-8 rounded-xl bg-white shadow-2xl border-b-8 border-plant-green/70">
            <i class="fas fa-tint text-soil-water text-6xl mb-3"></i>
            <h1 class="text-3xl font-extrabold text-gray-800 tracking-wide">Analisis Kelembaban Tanah Cerdas</h1>
            <p class="text-gray-500 text-sm mt-1">Gunakan Gemini untuk insight irigasi dan pola kekeringan.</p>
        </header>

        <!-- MAIN INTERACTION SECTION: Input Card -->
        <main class="bg-white rounded-xl shadow-xl p-6 border-r-4 border-soil-water">
            <h2 class="text-xl font-semibold text-plant-green mb-5 flex items-center gap-2 border-b border-gray-200 pb-3">
                <i class="fas fa-search text-soil-water"></i> Masukan Query Irigasi
            </h2>
            <form id="analysisForm" class="space-y-6">
                <div>
                    <input type="text" id="user_prompt" name="user_prompt" class="w-full px-4 py-3 border border-gray-300 bg-gray-50 text-gray-800 rounded-lg focus:border-plant-green focus:ring-2 focus:ring-plant-green/50 outline-none transition duration-150" placeholder="Contoh: Apakah tanah perlu disiram sekarang? Berapa banyak?" required>
                </div>
                <button type="submit" id="submitButton" class="w-full bg-soil-water hover:bg-cyan-600 text-white font-extrabold py-3 px-4 rounded-lg shadow-md shadow-soil-water/40 transition duration-200 flex items-center justify-center gap-2">
                    <i class="fas fa-leaf"></i> Analisis Kebutuhan Air
                </button>
            </form>
        </main>

        <!-- ANALYSIS RESULTS SECTION: Report Style -->
        <section id="log" class="bg-white rounded-xl shadow-xl p-6 border-l-4 border-plant-green">
            <h2 class="text-xl font-semibold text-soil-water mb-4 flex items-center gap-2 border-b border-gray-200 pb-3">
                <i class="fas fa-file-alt text-plant-green"></i> Laporan Rekomendasi AI
            </h2>
            <div id="resultOutput" class="p-4 bg-gray-50 border border-gray-200 text-gray-700 min-h-[120px] text-sm leading-relaxed rounded-lg">
                <div class="text-gray-500 italic">SYSTEM: Siap menganalisis data kelembaban.</div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="mt-10 text-center text-gray-400 text-xs">
            <p>Sistem Pemantauan Tanah <span class="text-plant-green">v1.1</span> | Ditenagai oleh AI Gemini</p>
        </footer>
    </div>

    <script>
    function formatResult(d){
        const t = new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
        // Tampilan hasil yang lebih bersih dan ramah-report
        return `<div class="p-3 mb-2 rounded-lg bg-white border-l-4 border-plant-green shadow-sm"><div class="flex items-center justify-between border-b border-gray-100 pb-1 mb-2"><span class="text-xs font-semibold text-soil-water">WAKTU: [${t}]</span><span class="text-xs font-semibold text-plant-green">STATUS: REKOMENDASI DIBERIKAN</span></div><div class="flex items-start gap-2 text-gray-700"><i class="fas fa-hand-holding-water text-soil-water mt-1 flex-shrink-0"></i><p class="whitespace-pre-wrap">${d}</p></div></div>`;
    }

    document.getElementById('analysisForm').onsubmit = async function(e){
        e.preventDefault();
        const p=document.getElementById('user_prompt').value,r=document.getElementById('resultOutput'),b=document.getElementById('submitButton');
        const normalC=['bg-soil-water','hover:bg-cyan-600','shadow-md','shadow-soil-water/40'], loadingC=['bg-gray-400','cursor-not-allowed','shadow-none'];

        b.disabled=true; b.classList.remove(...normalC); b.classList.add(...loadingC);
        b.innerHTML=`<i class="fas fa-spinner fa-spin"></i> Memproses...`;

        r.innerHTML=`<div class="flex items-center gap-3 text-soil-water"><i class="fas fa-sync-alt fa-spin"></i> QUERY: "${p}"... Menganalisis kelembaban...</div>`;

        try {
            // Placeholder for API call
            const res=await fetch('api_handler.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'prompt='+encodeURIComponent(p)});
            if(!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
            r.innerHTML=formatResult(await res.text());
        } catch(err) {
            console.error("Fetch Error:", err);
            r.innerHTML=`<div class="p-3 bg-red-100 text-red-700 border border-red-300 rounded-lg"><span class="font-bold">!!! ERROR !!!</span> Gagal menghubungi API: ${err.message}</div>`;
        } finally {
            b.disabled=false; b.classList.remove(...loadingC); b.classList.add(...normalC);
            b.innerHTML=`<i class="fas fa-leaf"></i> Analisis Kebutuhan Air`;
        }
    };
    </script>
</body>
</html>