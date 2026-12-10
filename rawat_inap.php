<?php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Rawat Inap RS — Dashboard Covid-19 D3JS</title>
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
        .ri-table th { position: sticky; top: 0; background: #0b1120; }
        .ri-bar { height: 6px; border-radius: 3px; background: #1f2937; overflow: hidden; }
        .ri-bar > i { display: block; height: 100%; background: #0aac23; }
        input[type=file]::file-selector-button {
            margin-right: 10px; padding: 4px 10px; border-radius: 6px; border: 0;
            background: #334155; color: #e5e7eb; font-size: 12px; cursor: pointer;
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
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="index.php">Home</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="maps.php">Map Distibution Cases</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="rekomendasi.php">Sistem Rekomendasi</a></button>
                <button class="btn-nav w-full bg-gray-700 hover:bg-gray-700 text-white py-2 rounded-md"><a href="rawat_inap.php">Data Rawat Inap RS</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="lineChart.php">Total New Cases by Date</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="barChart.php">Total New Cases by Province</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="donuts.php">Total Recovered VS Total Deaths</a></button>
                <button class="btn-nav w-full bg-black hover:bg-gray-700 text-white py-2 rounded-md"><a href="scoreCard.php">Total Cases Confirmed</a></button>
            </nav>
            <footer class="absolute inset-x-0 bottom-0 bg-red-900  text-center py-3 text-xs text-white">
                © 2025 Intan Dwi Anggreini | SDT A
            </footer>
        </div>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="bg-black min-h-screen ml-[25px] p-3 md:p-4 overflow-auto md:pl-64">
        <header class="py-4 mb-3">
            <h2 class="text-red-600 text-xl md:text-2xl font-bold">Data Rawat Inap RS</h2>
            <p class="mt-1 text-xs text-slate-400 max-w-3xl">
                Indikator ketiga level situasi (Kepmenkes HK.01.07/MENKES/4805/2021): pasien COVID-19 baru yang masuk
                rawat inap RS per 100 ribu penduduk per minggu. Data ini tidak ada di dataset publik, jadi diisi Dinas
                Kesehatan dari laporan RS Online/SIRS Kemenkes. Setelah diunggah, nilainya langsung dipakai
                <a href="rekomendasi.php" class="text-red-300 hover:text-white underline">Sistem Rekomendasi</a>.
            </p>
            <p class="mt-2 text-xs text-amber-300/90 max-w-3xl">
                Selama data belum diunggah, dashboard menampilkan <b>estimasi</b> (tanda ≈): 20% × kasus konfirmasi baru,
                sesuai proporsi kasus berat dan kritis menurut WHO-China Joint Mission (2020). Data asli yang diunggah
                selalu menggantikan estimasi untuk provinsi-minggu yang sama. Proporsi diatur lewat
                <code>hosp_estimate_rate</code> di tabel <code>rec_settings</code> (0 = matikan estimasi).
            </p>
        </header>

        <div id="ri-error" class="hidden mb-4 rounded-lg border border-red-700 bg-red-950/60 p-3 text-sm text-red-200"></div>

        <div class="grid gap-4 grid-cols-1 xl:grid-cols-3">
            <!-- CAKUPAN DATA -->
            <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 xl:col-span-2">
                <h3 class="text-sm md:text-base font-semibold">Cakupan data</h3>
                <p id="ri-period" class="text-[11px] text-slate-400"></p>

                <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-md border border-slate-700 p-3">
                        <div id="kpi-weeks" class="text-2xl font-bold text-slate-100">–</div>
                        <div class="text-[11px] text-slate-400">provinsi-minggu lengkap</div>
                    </div>
                    <div class="rounded-md border border-slate-700 p-3">
                        <div id="kpi-prov" class="text-2xl font-bold text-slate-100">–</div>
                        <div class="text-[11px] text-slate-400">provinsi punya data</div>
                    </div>
                    <div class="rounded-md border border-slate-700 p-3">
                        <div id="kpi-days" class="text-2xl font-bold text-slate-100">–</div>
                        <div class="text-[11px] text-slate-400">nilai harian tersimpan</div>
                    </div>
                </div>

                <div class="mt-4 max-h-[60vh] overflow-auto">
                    <table class="ri-table w-full text-left text-xs">
                        <thead class="text-slate-400">
                            <tr>
                                <th class="py-2 pr-3 font-medium">Provinsi</th>
                                <th class="py-2 pr-3 font-medium w-48">Minggu lengkap</th>
                                <th class="py-2 pr-3 font-medium text-right">Hari terisi</th>
                                <th class="py-2 font-medium text-right">Tanggal terakhir</th>
                            </tr>
                        </thead>
                        <tbody id="ri-body"></tbody>
                    </table>
                </div>
            </section>

            <div class="space-y-4 xl:col-span-1">
                <!-- UNGGAH -->
                <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4">
                    <h3 class="text-sm md:text-base font-semibold">Unggah laporan</h3>
                    <ol class="mt-2 space-y-1.5 text-xs text-slate-300 list-decimal list-inside">
                        <li><a href="connectDB/upload_rawat_inap.php?action=template"
                               class="text-red-300 hover:text-white underline">Unduh template CSV</a>
                            (34 provinsi × setiap tanggal; data yang sudah tersimpan ikut terisi).</li>
                        <li>Isi kolom <code class="text-slate-100">pasien_masuk_rawat_inap</code>. Kosongkan tanggal yang belum dilaporkan; jangan diisi 0.</li>
                        <li>Unggah file. Boleh sebagian (mis. satu provinsi); data baru menimpa tanggal yang sama.</li>
                    </ol>

                    <form id="ri-form" class="mt-3 space-y-2" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload">
                        <input id="ri-file" type="file" name="berkas" accept=".csv,text/csv" required
                               class="block w-full text-xs text-slate-300">
                        <div id="ri-token-wrap" class="hidden">
                            <label for="ri-token" class="block text-[11px] text-slate-400">Token unggah</label>
                            <input id="ri-token" type="password" autocomplete="off"
                                   class="mt-0.5 w-full rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-xs">
                        </div>
                        <button id="ri-submit" type="submit"
                                class="px-3 py-1.5 rounded-md text-xs font-semibold bg-red-600 hover:bg-red-500 text-white
                                       disabled:opacity-50 disabled:cursor-not-allowed">Unggah &amp; hitung ulang</button>
                        <p id="ri-auth-note" class="hidden text-[11px] text-amber-300"></p>
                    </form>
                    <div id="ri-result" class="mt-3 text-xs" aria-live="polite"></div>
                </section>

                <!-- ATURAN -->
                <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 text-xs text-slate-300">
                    <h3 class="text-sm font-semibold text-slate-100">Aturan pengolahan</h3>
                    <ul class="mt-2 space-y-1 list-disc list-inside">
                        <li>Satu minggu dihitung hanya bila <b>ketujuh harinya terisi</b>, agar angka mingguan tidak tampak lebih kecil.</li>
                        <li>Pemisah koma atau titik koma; tanggal YYYY-MM-DD atau DD/MM/YYYY (format Excel Indonesia).</li>
                        <li>File dengan kesalahan (provinsi tidak dikenal, nilai negatif/desimal, baris ganda) ditolak utuh.</li>
                        <li>Provinsi-minggu tanpa data tetap dinilai dari kasus dan kematian.</li>
                    </ul>
                    <table class="mt-3 w-full text-[11px]">
                        <thead class="text-slate-400"><tr>
                            <th class="text-left font-medium py-1">Rawat inap /100rb/minggu</th>
                            <th class="font-medium">L1</th><th class="font-medium">L2</th>
                            <th class="font-medium">L3</th><th class="font-medium">L4</th>
                        </tr></thead>
                        <tbody class="text-center text-slate-200"><tr class="border-t border-slate-800">
                            <td class="text-left py-1 text-slate-400">Ambang</td>
                            <td>&lt; 5</td><td>5–&lt;10</td><td>10–&lt;30</td><td>≥ 30</td>
                        </tr></tbody>
                    </table>
                </section>

                <!-- KELOLA -->
                <section class="bg-black border border-slate-700 rounded-lg p-3 md:p-4 text-xs">
                    <h3 class="text-sm font-semibold text-slate-100">Kelola data</h3>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <button id="ri-recompute" type="button"
                                class="px-3 py-1.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100">Hitung ulang mingguan</button>
                        <span class="text-[11px] text-slate-500">dipakai setelah tabel mingguan di-import ulang</span>
                    </div>
                    <div class="mt-3 border-t border-slate-800 pt-3">
                        <label for="ri-confirm" class="block text-[11px] text-slate-400">
                            Hapus semua data rawat inap: ketik <b class="text-slate-200">HAPUS</b>
                        </label>
                        <div class="mt-1 flex gap-2">
                            <input id="ri-confirm" type="text" autocomplete="off"
                                   class="w-28 rounded-md border border-slate-700 bg-slate-900 px-2 py-1">
                            <button id="ri-reset" type="button" disabled
                                    class="px-3 py-1.5 rounded-md bg-red-900 hover:bg-red-800 text-red-100
                                           disabled:opacity-40 disabled:cursor-not-allowed">Hapus</button>
                        </div>
                    </div>
                    <p id="ri-manage-result" class="mt-2 text-[11px] text-slate-300" aria-live="polite"></p>
                </section>
            </div>
        </div>
    </main>
</div>

<script>
(function () {
    const API = "connectDB/upload_rawat_inap.php";
    const num = new Intl.NumberFormat("id-ID");
    const $ = id => document.getElementById(id);
    let auth = { allowed: true, token_required: false };

    function fmtDate(s) {
        if (!s) return "–";
        const [y, m, d] = s.split("-");
        return `${d}/${m}/${y}`;
    }
    function el(tag, cls, text) {
        const e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }
    function showError(msg) {
        const box = $("ri-error");
        box.textContent = msg;
        box.classList.toggle("hidden", !msg);
    }

    async function loadStatus() {
        try {
            const res = await fetch(`${API}?action=status`, { cache: "no-store" });
            const d = await res.json();
            if (!res.ok) throw new Error(d.message || `HTTP ${res.status}`);
            showError("");
            render(d);
        } catch (e) {
            showError(`Gagal memuat status data: ${e.message}`);
        }
    }

    function render(d) {
        const s = d.summary;
        $("ri-period").textContent =
            `Periode ${fmtDate(d.period.start)} – ${fmtDate(d.period.end)} · ${num.format(s.weeks_total / s.provinces_total)} minggu × ${s.provinces_total} provinsi`;
        $("kpi-weeks").textContent = `${num.format(s.weeks_filled)} / ${num.format(s.weeks_total)}`;
        $("kpi-prov").textContent = `${s.provinces_covered} / ${s.provinces_total}`;
        $("kpi-days").textContent = num.format(s.days_stored);

        const body = $("ri-body");
        body.replaceChildren();
        d.provinces.slice()
            .sort((a, b) => b.weeks_filled - a.weeks_filled || a.province.localeCompare(b.province, "id"))
            .forEach(p => {
                const tr = el("tr", "border-b border-slate-800");
                tr.append(el("td", "py-1.5 pr-3 text-slate-200", p.province));
                const td = el("td", "py-1.5 pr-3");
                const wrap = el("div", "flex items-center gap-2");
                const bar = el("div", "ri-bar flex-1");
                const fill = el("i");
                fill.style.width = `${(p.weeks_filled / p.weeks_total) * 100}%`;
                bar.append(fill);
                wrap.append(bar, el("span", p.weeks_filled ? "text-slate-100 w-10 text-right" : "text-slate-500 w-10 text-right",
                    `${p.weeks_filled}/${p.weeks_total}`));
                td.append(wrap);
                tr.append(td);
                tr.append(el("td", "py-1.5 pr-3 text-right text-slate-300", p.days_filled ? num.format(p.days_filled) : "–"));
                tr.append(el("td", "py-1.5 text-right text-slate-400", fmtDate(p.last_date)));
                body.append(tr);
            });

        auth = d.upload;
        $("ri-token-wrap").classList.toggle("hidden", !auth.token_required);
        const note = $("ri-auth-note");
        note.textContent = auth.reason || "";
        note.classList.toggle("hidden", !auth.reason);
        $("ri-submit").disabled = !auth.allowed;
        $("ri-recompute").disabled = !auth.allowed;
    }

    function renderResult(box, d) {
        box.replaceChildren();
        box.append(el("p", d.ok ? "font-semibold text-green-400" : "font-semibold text-red-300", d.message || ""));
        if (d.ok && d.rows_read !== undefined) {
            box.append(el("p", "mt-1 text-slate-400",
                `${num.format(d.rows_read)} baris dibaca · ${num.format(d.rows_filled)} terisi · ${num.format(d.rows_empty)} kosong`));
        }
        if (d.weekly) {
            const w = d.weekly;
            box.append(el("p", "mt-1 text-slate-300",
                `${num.format(w.weeks_filled)} provinsi-minggu lengkap di ${w.provinces_covered} provinsi; ` +
                `minggu ${w.last_week}: ${w.last_week_provinces} provinsi.` +
                (w.partial_weeks ? ` ${w.partial_weeks} minggu belum lengkap 7 hari sehingga belum dihitung.` : "")));
        }
        const list = (items, cls) => {
            if (!items || !items.length) return;
            const ul = el("ul", `mt-1 list-disc list-inside space-y-0.5 ${cls}`);
            items.forEach(t => ul.append(el("li", "", t)));
            box.append(ul);
        };
        list(d.errors, "text-red-200");
        list(d.warnings, "text-amber-300");
    }

    async function post(form, box) {
        if (auth.token_required) form.append("token", $("ri-token").value);
        const res = await fetch(API, { method: "POST", body: form });
        let d;
        try { d = await res.json(); } catch (_) { d = { ok: false, message: `HTTP ${res.status}` }; }
        renderResult(box, d);
        if (d.ok) loadStatus();
        return d;
    }

    $("ri-form").addEventListener("submit", async ev => {
        ev.preventDefault();
        const btn = $("ri-submit");
        btn.disabled = true;
        btn.textContent = "Memproses…";
        try {
            const d = await post(new FormData(ev.target), $("ri-result"));
            if (d.ok) $("ri-file").value = "";
        } catch (e) {
            renderResult($("ri-result"), { ok: false, message: e.message });
        } finally {
            btn.disabled = !auth.allowed;
            btn.textContent = "Unggah & hitung ulang";
        }
    });

    $("ri-recompute").addEventListener("click", () => {
        const f = new FormData();
        f.append("action", "recompute");
        post(f, $("ri-manage-result")).catch(e => { $("ri-manage-result").textContent = e.message; });
    });

    $("ri-confirm").addEventListener("input", ev => {
        $("ri-reset").disabled = ev.target.value !== "HAPUS" || !auth.allowed;
    });
    $("ri-reset").addEventListener("click", () => {
        const f = new FormData();
        f.append("action", "reset");
        f.append("konfirmasi", $("ri-confirm").value);
        post(f, $("ri-manage-result")).then(d => {
            if (d.ok) { $("ri-confirm").value = ""; $("ri-reset").disabled = true; }
        }).catch(e => { $("ri-manage-result").textContent = e.message; });
    });

    loadStatus();
})();
</script>

</body>
</html>
