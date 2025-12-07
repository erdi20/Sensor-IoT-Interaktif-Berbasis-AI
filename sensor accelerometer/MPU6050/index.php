<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis IMU MPU6050</title>
    <script type="text/tailwindcss">
        { theme: { extend: { colors: { 'imu-primary': '#3b82f6', 'imu-motion': '#f97316' }, fontFamily: { sans: ['Inter', 'sans-serif'], mono: ['Consolas', 'Menlo', 'monospace'] } } } }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-950 min-h-screen font-sans text-gray-100">
    <nav class="bg-gray-900 border-b-4 border-imu-primary/50 sticky top-0 z-10 shadow-xl">
        <div class="w-full max-w-xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="text-lg font-bold tracking-wider text-white flex items-center">
                <i class="fas fa-cube text-imu-motion mr-2"></i> IMU <span class="text-imu-primary">Analyzer</span>
            </div>
            <div class="flex space-x-6 text-sm">
                <a href="#dashboard" class="text-imu-primary font-semibold hover:text-white transition duration-150"><i class="fas fa-chart-area mr-1"></i> Data</a>
                <a href="#log" class="text-gray-400 hover:text-imu-motion transition duration-150"><i class="fas fa-history mr-1"></i> Riwayat Sumbu</a>
            </div>
        </div>
    </nav>
    <div class="w-full max-w-xl mx-auto px-4 space-y-8 pt-10">
        <header id="dashboard" class="text-center p-8 rounded-xl bg-gray-900 shadow-2xl border-b-8 border-imu-motion/70">
            <i class="fas fa-compass text-imu-primary text-6xl mb-3 animate-pulse"></i>
            <h1 class="text-3xl font-extrabold text-white tracking-wide">Analisis Gerak 6-Sumbu (MPU6050)</h1>
            <p class="text-gray-400 text-sm mt-1">Identifikasi posisi, rotasi, dan vibrasi dengan Gemini AI.</p>
        </header>
        <main class="bg-gray-900 rounded-xl shadow-xl p-6 border-r-4 border-imu-primary">
            <h2 class="text-xl font-semibold text-imu-primary mb-5 flex items-center gap-2 border-b border-gray-700 pb-3">
                <i class="fas fa-cogs text-imu-motion"></i> Masukan Query Analisis IMU
            </h2>
            <form id="analysisForm" class="space-y-6">
                <div>
                    <input type="text" id="user_prompt" name="user_prompt" class="w-full px-4 py-3 border border-gray-700 bg-gray-950 text-white rounded-lg focus:border-imu-motion focus:ring-2 focus:ring-imu-motion/50 outline-none transition duration-150 font-mono" placeholder="Contoh: Berapa nilai rata-rata Gyro X? Adakah anomali getaran?" required>
                </div>
                <button type="submit" id="submitButton" class="w-full bg-imu-motion hover:bg-orange-600 text-white font-extrabold py-3 px-4 rounded-lg shadow-md shadow-imu-motion/40 transition duration-200 flex items-center justify-center gap-2">
                    <i class="fas fa-microchip"></i> Analisis Data Akselerasi/Rotasi
                </button>
            </form>
        </main>
        <section id="log" class="bg-gray-900 rounded-xl shadow-xl p-6 border-l-4 border-imu-motion">
            <h2 class="text-xl font-semibold text-imu-primary mb-4 flex items-center gap-2 border-b border-gray-700 pb-3">
                <i class="fas fa-chart-line text-imu-motion"></i> Laporan Analisis Gerak AI
            </h2>
            <div id="resultOutput" class="p-4 bg-gray-950 border border-gray-700 text-imu-primary min-h-[120px] text-sm leading-relaxed rounded-lg font-mono">
                <div class="text-gray-600 italic">SYSTEM: Siap menerima data 6-sumbu untuk dianalisis.</div>
            </div>
        </section>
        <footer class="mt-10 text-center text-gray-700 text-xs">
            <p>Sistem Analisis IMU <span class="text-imu-primary">v1.2</span> | Ditenagai oleh AI Gemini</p>
        </footer>
    </div>
    <script>
    function formatResult(d){
        const t = new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
        return `<div class="p-3 mb-2 rounded-lg bg-gray-900/70 border-l-4 border-imu-motion shadow-inner"><div class="flex items-center justify-between border-b border-gray-700 pb-1 mb-2"><span class="text-xs font-semibold text-imu-primary">WAKTU: [${t}]</span><span class="text-xs font-semibold text-imu-motion">STATUS: ANALISIS LENGKAP</span></div><div class="flex items-start gap-2 text-gray-300"><span class="text-imu-motion flex-shrink-0 font-bold"> >> </span><p class="whitespace-pre-wrap text-white/90">${d}</p></div></div>`;
    }
    document.getElementById('analysisForm').onsubmit = async function(e){
        e.preventDefault();
        const p=document.getElementById('user_prompt').value,r=document.getElementById('resultOutput'),b=document.getElementById('submitButton');
        const normalC=['bg-imu-motion','hover:bg-orange-600','shadow-md','shadow-imu-motion/40'], loadingC=['bg-gray-700','cursor-not-allowed','shadow-none'];

        b.disabled=true; b.classList.remove(...normalC); b.classList.add(...loadingC);
        b.innerHTML=`<i class="fas fa-spinner fa-spin"></i> Memproses...`;

        r.innerHTML=`<div class="flex items-center gap-3 text-imu-primary"><i class="fas fa-sync-alt fa-spin"></i> QUERY: "${p}"... Menganalisis data 6-sumbu...</div>`;
        try {
            const res=await fetch('api_handler.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'prompt='+encodeURIComponent(p)});
            if(!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
            r.innerHTML=formatResult(await res.text());
        } catch(err) {
            console.error("Fetch Error:", err);
            r.innerHTML=`<div class="p-3 bg-red-900/30 text-red-400 border border-red-800 rounded-lg"><span class="font-bold text-imu-motion">!!! ERROR !!!</span> Gagal menghubungi API: ${err.message}</div>`;
        } finally {
            b.disabled=false; b.classList.remove(...loadingC); b.classList.add(...normalC);
            b.innerHTML=`<i class="fas fa-microchip"></i> Analisis Data Akselerasi/Rotasi`;
        }
    };
    </script>
</body>
</html>