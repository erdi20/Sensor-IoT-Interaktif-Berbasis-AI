<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Analisis Gerak HC-SR505</title>
    <script type="text/tailwindcss">
      { theme: { extend: { colors: { 'security-neon': '#34d399', 'alert-warning': '#facc15' }, fontFamily: { sans: ['Inter', 'sans-serif'], mono: ['Consolas', 'Menlo', 'monospace'] } } } }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
  </head>
  <body class="bg-gray-950 min-h-screen font-sans text-gray-100">
    <nav class="bg-gray-900 border-b border-security-neon/30 shadow-2xl sticky top-0 z-10">
      <div class="w-full max-w-xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="text-sm font-extrabold tracking-widest text-white flex items-center"><i class="fas fa-fingerprint text-security-neon mr-2"></i> PIR <span class="text-gray-500">Analyzer</span></div>
        <div class="flex space-x-6 text-sm">
          <a href="#dashboard" class="text-security-neon font-bold hover:text-white transition duration-150"><i class="fas fa-chart-area mr-1"></i> Dashboard</a>
          <a href="#log" class="text-gray-400 hover:text-security-neon transition duration-150"><i class="fas fa-archive mr-1"></i> Log Data</a>
        </div>
      </div>
    </nav>
    <div class="w-full max-w-xl mx-auto px-4 space-y-8 pt-10">
      <header id="dashboard" class="text-center p-6 rounded-lg border-2 border-security-neon shadow-[0_0_20px_rgba(52,211,153,0.5)] bg-gray-900">
        <i class="fas fa-eye text-security-neon text-5xl mb-3 animate-pulse"></i>
        <h1 class="text-3xl font-extrabold text-white tracking-wider">HC-SR505 PIR ANALYZER</h1>
        <p class="text-gray-400 text-sm">Dashboard Analisis Pola Deteksi Gerak Cerdas.</p>
      </header>
      <main class="bg-gray-900 rounded-lg shadow-xl p-6 border-l-4 border-alert-warning">
        <h2 class="text-xl font-semibold text-alert-warning mb-5 flex items-center gap-2 border-b border-gray-800 pb-3"><i class="fas fa-terminal text-security-neon"></i> Masukan Query Analisis</h2>
        <form id="analysisForm" class="space-y-6">
          <div>
            <input type="text" id="user_prompt" name="user_prompt" class="w-full px-4 py-3 border border-gray-700 bg-gray-950 text-white rounded-md focus:border-security-neon focus:ring-2 focus:ring-security-neon/50 outline-none transition duration-150 font-mono" placeholder="Contoh: Kapan gerakan paling sering terdeteksi?" required />
          </div>
          <button type="submit" id="submitButton" class="w-full bg-security-neon hover:bg-emerald-500 text-gray-950 font-extrabold py-3 px-4 rounded-md shadow-lg shadow-security-neon/40 transition duration-200 flex items-center justify-center gap-2"><i class="fas fa-microchip"></i> Proses dengan Gemini AI</button>
        </form>
      </main>
      <section id="log" class="bg-gray-900 rounded-lg shadow-xl p-6 border-t-4 border-security-neon">
        <h2 class="text-xl font-semibold text-security-neon mb-4 flex items-center gap-2 border-b border-gray-800 pb-3"><i class="fas fa-clipboard-list text-alert-warning"></i> Laporan Log Aktivitas</h2>
        <div id="resultOutput" class="p-4 bg-[#080808] border border-gray-800 text-security-neon min-h-[120px] font-mono text-xs leading-relaxed overflow-x-auto rounded-md shadow-inner">
          <div class="text-gray-600 italic">SYSTEM: Siap menerima data input. Kirimkan query analisis Anda.</div>
        </div>
      </section>
      <footer class="mt-10 text-center text-gray-700 text-xs">
        <p>Sistem Analisis Gerak <span class="text-security-neon">v1.0</span> | Powered by Gemini AI</p>
      </footer>
    </div>
    <script>
      function formatResult(d) {
        const t = new Date().toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit" });
        return `<div class="p-3 mb-2 rounded-sm border border-gray-800 bg-gray-900/50"><div class="flex items-center justify-between border-b border-gray-800 pb-1 mb-2"><span class="text-xs font-semibold text-alert-warning">LOG [${t}]</span><span class="text-xs font-semibold text-security-neon">STATUS: ANALYZED</span></div><div class="flex items-start gap-2 text-gray-300"><span class="text-security-neon flex-shrink-0"> &gt; </span><p class="whitespace-pre-wrap text-white/90">${d}</p></div></div>`;
      }
      document.getElementById("analysisForm").onsubmit = async function (e) {
        e.preventDefault();
        const p = document.getElementById("user_prompt").value,
          r = document.getElementById("resultOutput"),
          b = document.getElementById("submitButton");
        const normalC = ["bg-security-neon", "hover:bg-emerald-500", "shadow-lg", "shadow-security-neon/40"],
          loadingC = ["bg-gray-700", "cursor-not-allowed", "shadow-none"];
        b.disabled = true;
        b.classList.remove(...normalC);
        b.classList.add(...loadingC);
        b.innerHTML = `<i class="fas fa-sync-alt fa-spin"></i> Memproses...`;
        r.innerHTML = `<div class="flex items-center gap-3 text-alert-warning"><i class="fas fa-sync-alt fa-spin"></i> QUERY: "${p}"... Menganalisis data...</div>`;
        try {
          const res = await fetch("api_handler.php", { method: "POST", headers: { "Content-Type": "application/x-www-form-urlencoded" }, body: "prompt=" + encodeURIComponent(p) });
          if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
          r.innerHTML = formatResult(await res.text());
        } catch (err) {
          console.error("Fetch Error:", err);
          r.innerHTML = `<div class="font-mono p-3 bg-red-900/20 text-red-400 border border-red-800 rounded-sm"><span class="text-alert-warning">!!! ERROR !!!</span> Gagal menghubungi API: ${err.message}</div>`;
        } finally {
          b.disabled = false;
          b.classList.remove(...loadingC);
          b.classList.add(...normalC);
          b.innerHTML = `<i class="fas fa-microchip"></i> Proses dengan Gemini AI`;
        }
      };
    </script>
  </body>
</html>
