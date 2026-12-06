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
                <p class="text-xs text-slate-400 mt-1">
                    Pendukung keputusan untuk Dinas Kesehatan: level situasi &amp; paket tindakan,
                    peringatan dini berbasis tren, dan peringkat prioritas wilayah (AHP + TOPSIS).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <label for="rec-week" class="text-slate-400">Minggu evaluasi</label>
                <select id="rec-week" class="rec-select"></select>
                <span id="rec-status" class="text-slate-400" aria-live="polite">Memuat…</span>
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
                            Klik provinsi untuk melihat rekomendasinya.</p>
                    </div>
                    <div id="ranking-legend" class="flex flex-wrap gap-3"></div>
                </div>
                <div id="rec-ranking" class="w-full"></div>
            </section>

            <section id="detail-section" class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 xl:col-span-1">
                <div id="rec-detail" class="text-sm"></div>
            </section>
        </div>

        <!-- PERINGATAN DINI + AHP -->
        <div class="grid gap-4 grid-cols-1 xl:grid-cols-3 mb-4">
            <section id="alert-section" class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 xl:col-span-2">
                <h3 class="text-sm md:text-base font-semibold">Peringatan Dini Berbasis Tren</h3>
                <p id="alert-sub" class="text-[11px] text-slate-400 mb-2"></p>
                <div class="overflow-auto max-h-[420px]">
                    <table class="rec-table w-full text-left text-xs">
                        <thead class="text-slate-400">
                            <tr>
                                <th class="py-2 pr-3 font-semibold">Provinsi</th>
                                <th class="py-2 pr-3 font-semibold">Peringatan</th>
                                <th class="py-2 pr-3 font-semibold">Tingkat</th>
                                <th class="py-2 font-semibold">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody id="alert-body"></tbody>
                    </table>
                </div>
                <details class="mt-3 text-[11px] text-slate-400">
                    <summary class="cursor-pointer text-slate-300">Aturan peringatan yang dipakai</summary>
                    <ul id="alert-rules" class="mt-2 space-y-1 list-disc pl-4"></ul>
                </details>
            </section>

            <section id="ahp-section" class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 xl:col-span-1">
                <h3 class="text-sm md:text-base font-semibold">Bobot Kriteria (AHP)</h3>
                <p id="ahp-sub" class="text-[11px] text-slate-400 mb-2"></p>
                <div id="ahp-weights" class="w-full"></div>
                <div id="ahp-cr" class="mt-2 text-xs"></div>

                <h4 class="mt-4 text-xs font-semibold text-slate-300">Simulasi perbandingan berpasangan</h4>
                <p class="text-[11px] text-slate-400 mb-2">
                    Skala Saaty: 1 = sama penting, 3 = sedikit lebih penting, 5 = lebih penting,
                    7 = sangat lebih penting, 9 = mutlak lebih penting (2, 4, 6, 8 = nilai antara).
                    Simulasi tidak disimpan; bobot permanen diubah lewat tabel <code>rec_ahp_pairwise</code>.
                </p>
                <div id="ahp-editor" class="space-y-2"></div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button id="ahp-apply" type="button"
                            class="px-3 py-1.5 rounded-md text-xs bg-red-600 hover:bg-red-500 text-white font-semibold">
                        Simulasikan peringkat
                    </button>
                    <button id="ahp-reset" type="button"
                            class="px-3 py-1.5 rounded-md text-xs bg-slate-700 hover:bg-slate-600 text-slate-100">
                        Kembali ke bobot database
                    </button>
                </div>
            </section>
        </div>

        <!-- TABEL LENGKAP -->
        <section id="table-section" class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 mb-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                <h3 class="text-sm md:text-base font-semibold">Tabel Rekomendasi Seluruh Provinsi</h3>
                <button id="rec-download" type="button"
                        class="px-3 py-1.5 rounded-md text-xs bg-slate-700 hover:bg-slate-600 text-slate-100">
                    Unduh CSV
                </button>
            </div>
            <div class="overflow-auto max-h-[520px]">
                <table class="rec-table w-full text-left text-xs">
                    <thead class="text-slate-400">
                        <tr id="rec-table-head"></tr>
                    </thead>
                    <tbody id="rec-table-body"></tbody>
                </table>
            </div>
        </section>

        <!-- METODOLOGI -->
        <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 mb-6 text-xs text-slate-400">
            <h3 class="text-sm font-semibold text-slate-200 mb-2">Cara kerja &amp; keterbatasan</h3>
            <ul class="list-disc pl-4 space-y-1">
                <li><b class="text-slate-300">Level situasi</b> ditentukan dari ambang kasus konfirmasi dan kematian per 100 ribu penduduk
                    per minggu (Kepmenkes HK.01.07/MENKES/4805/2021, mengacu WHO). Level keseluruhan = level tertinggi
                    dari indikator yang tersedia. Data rawat inap, positivity rate, dan BOR belum tersedia, sehingga level
                    bersifat <i>indikatif</i>.</li>
                <li><b class="text-slate-300">Peringatan dini</b> membaca tren mingguan (kenaikan beruntun, lonjakan, kematian naik,
                    mendekati ambang, CFR di atas rata-rata nasional). Ambang setiap aturan ada di tabel <code>rec_alert_rules</code>.</li>
                <li><b class="text-slate-300">Peringkat prioritas</b> bersifat relatif antarprovinsi pada minggu yang sama: bobot kriteria
                    dari AHP, peringkat dari TOPSIS. Bobot bawaan adalah contoh awal dan sebaiknya diganti dengan penilaian pakar Dinkes.
                    Angka dari kasus yang sangat sedikit tidak stabil, sehingga pada TOPSIS rasio pertumbuhan dinetralkan
                    bila kasus minggu itu &lt; 10 dan CFR diganti CFR nasional bila total kasus &lt; 50 (dapat diubah di <code>rec_settings</code>).</li>
                <li><b class="text-slate-300">Paket tindakan</b> (tabel <code>rec_actions</code>) adalah template awal yang dapat
                    disesuaikan dengan regulasi dan kebijakan daerah. Rekomendasi adalah bahan pertimbangan; keputusan tetap di tangan Dinkes.</li>
                <li>Data tahun 2020 dengan kapasitas testing yang masih rendah; angka kasus mencerminkan kasus yang terdeteksi.</li>
            </ul>
        </section>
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
