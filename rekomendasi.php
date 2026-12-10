<?php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sistem Rekomendasi — Dashboard Covid-19 D3JS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        body, html {
            overflow-x: hidden;
        }

        /* Token warna sistem rekomendasi.
           Level situasi = palet status (selalu disertai label "Level n").
           Kategori prioritas = satu rona merah bertingkat (terang = paling mendesak). */
        .rec-root {
            --rec-surface: #000000;
            --rec-text: #e5e7eb;
            --rec-text-2: #94a3b8;
            --rec-grid: #1f2937;
            --rec-border: #334155;
            --rec-l1: #0aac23;
            --rec-l2: #fbb315;
            --rec-l3: #f18a59;
            --rec-l4: #dc3c3d;
            --rec-tier-utama: #f87171;
            --rec-tier-menengah: #dc2626;
            --rec-tier-rutin: #991b1b;
            --rec-weight: #94a3b8;
        }
        .rec-row:focus { outline: none; }
        .rec-row:focus-visible .rec-row-bg { stroke: #e5e7eb; stroke-width: 1.5; }
        .rec-table th { position: sticky; top: 0; background: #0b1120; }
        .rec-chip {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 11px; font-weight: 600; color: var(--rec-text);
            white-space: nowrap;
        }
        .rec-chip i {
            display: inline-block; width: 10px; height: 10px; border-radius: 2px;
        }
        .rec-dialog {
            /* margin:auto ditulis eksplisit: reset Tailwind (margin 0) menghilangkan posisi tengah bawaan <dialog> */
            margin: auto;
            width: min(1240px, 95vw);
            max-width: 95vw;
            max-height: 90vh;
            padding: 0;
            border: 1px solid #334155;
            border-radius: 10px;
            background: #000000;
            color: #e5e7eb;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
        }
        .rec-dialog::backdrop { background: rgba(2, 6, 23, 0.75); }
        .rec-dialog[open] { animation: rec-pop 0.15s ease-out; }
        @keyframes rec-pop {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to   { opacity: 1; transform: none; }
        }
        select.rec-select {
            background: #0f172a; color: #e5e7eb; border: 1px solid #334155;
            border-radius: 6px; padding: 4px 8px; font-size: 12px;
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100">

<div class="relative min-h-screen">

    <!-- SIDEBAR -->
    <aside class="fixed inset-y-0 left-0 w-64 bg-red-800 text-white z-50 shadow-lg flex flex-col">
        <div class="space-y-4">
            <div class="mx-3 py-3 border-b border-white border-slate-700">
                <h1 class="my-2 text-lg text-white font-semibold">Visualization Chart</h1>
            </div>

            <nav class="flex flex-wrap justify-centerspace-y-2 space-y-4 text-sm px-[25px]">
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('map-section')"><a href="index.php">Home</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('map-section')"><a href="maps.php">Map Distibution Cases</a></button>
                <button class="btn-nav w-full bg-gray-700 hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('rekomendasi-section')"><a href="rekomendasi.php">Sistem Rekomendasi</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="rawat_inap.php">Data Rawat Inap RS</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('line-section')"><a href="lineChart.php">Total New Cases by Date</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('bar-section')"><a href="barChart.php">Total New Cases by Province</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('donut-section')"><a href="donuts.php">Total Recovered VS Total Deaths</a></button>
                <button class=" btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"
                        onclick="scrollToSection('score-section')"><a href="scoreCard.php">Total Cases Confirmed</a></button>
            </nav>
            <footer class="absolute inset-x-0 bottom-0 bg-red-900  text-center py-3 text-xs text-white">
                © 2025 Intan Dwi Anggreini | SDT A
            </footer>
        </div>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="rec-root bg-black min-h-screen ml-[25px] p-3 md:p-4 overflow-auto md:pl-64">
        <header id="rekomendasi-section" class="py-4 mb-3 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-red-600 text-xl md:text-2xl font-bold hover:text-white">
                    <a href="rekomendasi.php">Sistem Rekomendasi Penanganan COVID-19</a>
                </h2>
                
            </div>
            <div class="flex flex-col items-start gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <label for="rec-week" class="text-slate-400">Minggu evaluasi</label>
                    <select id="rec-week" class="rec-select"></select>
                    <span id="rec-status" class="text-slate-400" aria-live="polite">Memuat…</span>
                </div>
                <button id="rec-table-open" type="button" aria-haspopup="dialog" aria-controls="rec-table-dialog" disabled
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-xs font-semibold
                               bg-red-600 hover:bg-red-500 text-white disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                        <path d="M3 10h18M3 15h18M9 4v16"></path>
                    </svg>
                    View Tabel Rekomendasi
                </button>
            </div>
        </header>

        <div id="rec-error" class="hidden mb-4 rounded-lg border border-red-700 bg-red-950/60 p-3 text-sm text-red-200"></div>

        <!-- KPI -->
        <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 mb-4">
            <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Level situasi</h3>
                <div id="kpi-level" class="mt-2"></div>
            </section>
            <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Peringatan dini</h3>
                <div id="kpi-alert" class="mt-2"></div>
            </section>
            <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Prioritas utama</h3>
                <div id="kpi-priority" class="mt-2"></div>
            </section>
            <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Bobot AHP</h3>
                <div id="kpi-ahp" class="mt-2"></div>
            </section>
        </div>

        <!-- PERINGKAT + DETAIL -->
        <div class="grid gap-4 grid-cols-1 xl:grid-cols-3 mb-4">
            <section id="ranking-section" class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 xl:col-span-2">
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                    <div>
                        <h3 class="text-sm md:text-base font-semibold">Peringkat Prioritas Wilayah (AHP + TOPSIS)</h3>
                        <p class="text-[11px] text-slate-400">Panjang batang = skor TOPSIS (0–1, makin panjang makin mendesak).
                            Arahkan kursor ke provinsi untuk melihat peringatan dini; klik untuk melihat rekomendasinya.</p>
                    </div>
                    <div id="ranking-legend" class="flex flex-wrap gap-3"></div>
                </div>
                <div id="rec-ranking" class="w-full"></div>
            </section>

            <section id="detail-section" class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 xl:col-span-1">
                <div id="rec-detail" class="text-sm"></div>
            </section>
        </div>

        <!-- POP-UP: TABEL REKOMENDASI SELURUH PROVINSI (dibuka lewat tombol View) -->
        <dialog id="rec-table-dialog" class="rec-dialog" aria-labelledby="rec-table-title">
            <div class="flex flex-col max-h-[88vh]">
                <div class="flex flex-wrap items-start justify-between gap-3 px-4 pt-4 pb-3 border-b border-slate-700">
                    <div>
                        <h3 id="rec-table-title" class="text-sm md:text-base font-semibold text-slate-50">
                            Tabel Rekomendasi Seluruh Provinsi
                        </h3>
                        <p id="rec-table-sub" class="text-[11px] text-slate-400"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="rec-download" type="button"
                                class="px-3 py-1.5 rounded-md text-xs bg-slate-700 hover:bg-slate-600 text-slate-100">
                            Unduh CSV
                        </button>
                        <button id="rec-table-close" type="button" aria-label="Tutup tabel"
                                class="w-8 h-8 inline-flex items-center justify-center rounded-md text-lg leading-none
                                       bg-slate-800 hover:bg-slate-700 text-slate-200">&times;</button>
                    </div>
                </div>
                <div class="overflow-auto px-4 pb-4">
                    <table class="rec-table w-full text-left text-xs">
                        <thead class="text-slate-400">
                            <tr id="rec-table-head"></tr>
                        </thead>
                        <tbody id="rec-table-body"></tbody>
                    </table>
                </div>
                <p class="px-4 pb-3 text-[11px] text-slate-500">Klik baris untuk menampilkan rekomendasi provinsi tersebut.</p>
            </div>
        </dialog>
    </main>
</div>

<!-- D3 -->
<script src="https://d3js.org/d3.v7.min.js"></script>

<script>
// helper scroll ke section (dipakai tombol sidebar)
function scrollToSection(id) {
    const el = document.getElementById(id);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>

<!-- Script visualisasi sistem rekomendasi -->
<script src="visualize_js/d3_rekomendasi.js"></script>

</body>
</html>
