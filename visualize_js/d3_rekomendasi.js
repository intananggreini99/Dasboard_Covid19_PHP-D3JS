/* ==========================================================================
 * Sistem Rekomendasi — halaman rekomendasi.php
 * Data: connectDB/get_recommendation.php
 *   1) Level situasi & paket tindakan (berbasis aturan)
 *   2) Peringatan dini berbasis tren
 *   3) Peringkat prioritas wilayah (AHP + TOPSIS)
 * Semua teks dari data dimasukkan lewat .text() (textContent), bukan innerHTML.
 * ========================================================================== */
(function () {
    const API_URL = "connectDB/get_recommendation.php";
    const root = document.querySelector(".rec-root");
    if (!root || typeof d3 === "undefined") {
        console.error("Halaman rekomendasi: elemen .rec-root atau D3 tidak ditemukan.");
        return;
    }

    // ---------- Token warna (didefinisikan di <style> rekomendasi.php) ----------
    const css = getComputedStyle(root);
    const tok = (name, fallback) => (css.getPropertyValue(name) || "").trim() || fallback;
    const COLOR = {
        text: tok("--rec-text", "#e5e7eb"),
        text2: tok("--rec-text-2", "#94a3b8"),
        grid: tok("--rec-grid", "#1f2937"),
        surface: tok("--rec-surface", "#000000"),
        weight: tok("--rec-weight", "#94a3b8"),
        level: {
            1: tok("--rec-l1", "#0aac23"),
            2: tok("--rec-l2", "#fbb315"),
            3: tok("--rec-l3", "#f18a59"),
            4: tok("--rec-l4", "#dc3c3d")
        },
        tier: {
            UTAMA: tok("--rec-tier-utama", "#f87171"),
            MENENGAH: tok("--rec-tier-menengah", "#dc2626"),
            RUTIN: tok("--rec-tier-rutin", "#991b1b")
        }
    };
    const SEVERITY = {
        tinggi: { label: "Tinggi", icon: "▲", color: COLOR.level[4], order: 0 },
        sedang: { label: "Sedang", icon: "●", color: COLOR.level[2], order: 1 }
    };
    const sev = s => SEVERITY[s] || { label: s, icon: "●", color: COLOR.text2, order: 2 };

    // ---------- Format angka gaya Indonesia ----------
    const loc = d3.formatLocale({ decimal: ",", thousands: ".", grouping: [3], currency: ["Rp", ""] });
    const f0 = loc.format(",.0f");
    const f2 = loc.format(",.2f");
    const f3 = loc.format(",.3f");
    const fPct = v => (v === null || v === undefined) ? "–" : (v > 0 ? "+" : "") + f0(v) + "%";
    const fShare = loc.format(".1%");

    // Nama panjang dipendekkan hanya untuk label grafik (tabel & detail memakai nama lengkap)
    const SHORT_NAME = {
        "Daerah Istimewa Yogyakarta": "DI Yogyakarta",
        "Kepulauan Bangka Belitung": "Kep. Bangka Belitung"
    };
    const shortName = n => SHORT_NAME[n] || n;

    // ---------- State ----------
    const urlProv = new URLSearchParams(window.location.search).get("prov");
    const state = { data: null, week: null, pw: null, selected: urlProv, ahpDirty: false };

    // ---------- Tooltip bersama ----------
    d3.selectAll(".rec-tooltip").remove();
    const tooltip = d3.select("body").append("div")
        .attr("class", "rec-tooltip")
        .style("position", "fixed")
        .style("pointer-events", "none")
        .style("background", "#020617")
        .style("color", COLOR.text)
        .style("border", "1px solid #4b5563")
        .style("border-radius", "6px")
        .style("padding", "6px 10px")
        .style("font-size", "11px")
        .style("line-height", "1.45")
        .style("box-shadow", "0 10px 15px -3px rgba(0,0,0,0.4)")
        .style("opacity", 0)
        .style("z-index", 60)
        .style("max-width", "280px");

    function showTooltip(event, build) {
        tooltip.selectAll("*").remove();
        build(tooltip);
        moveTooltip(event);
        tooltip.style("opacity", 1);
    }
    function moveTooltip(event) {
        const node = tooltip.node();
        const pad = 14;
        let x = (event.clientX ?? 0) + pad;
        let y = (event.clientY ?? 0) + pad;
        const w = node.offsetWidth, h = node.offsetHeight;
        if (x + w > window.innerWidth - 8) x = (event.clientX ?? 0) - w - pad;
        if (y + h > window.innerHeight - 8) y = (event.clientY ?? 0) - h - pad;
        tooltip.style("left", x + "px").style("top", y + "px");
    }
    function hideTooltip() { tooltip.style("opacity", 0); }

    // Elemen kecil yang sering dipakai
    function chip(sel, color, label) {
        const s = sel.append("span").attr("class", "rec-chip");
        s.append("i").style("background", color);
        s.append("span").text(label);
        return s;
    }
    const tierLabel = code => ({ UTAMA: "Prioritas Utama", MENENGAH: "Prioritas Menengah", RUTIN: "Pemantauan Rutin" }[code] || code);

    // ---------- Ambil data ----------
    function setStatus(text) { d3.select("#rec-status").text(text); }
    function showError(msg) {
        d3.select("#rec-error").classed("hidden", false).text(msg);
    }
    function hideError() { d3.select("#rec-error").classed("hidden", true).text(""); }

    function load() {
        const params = new URLSearchParams();
        if (state.week !== null) params.set("week", state.week);
        if (state.pw) params.set("pw", state.pw);
        setStatus("Memuat…");
        fetch(`${API_URL}?${params.toString()}`)
            .then(res => res.json()
                .catch(() => ({ error: `HTTP ${res.status}`, message: "Respons server bukan JSON." }))
                .then(json => ({ ok: res.ok, json })))
            .then(({ ok, json }) => {
                if (!ok || json.error) {
                    throw new Error(`${json.error || "Kesalahan"}: ${json.message || ""}`);
                }
                state.data = json;
                state.week = json.meta.week.week_no;
                state.ahpDirty = false;
                if (!json.provinces.some(p => p.province === state.selected)) {
                    state.selected = json.provinces.length ? json.provinces[0].province : null;
                }
                hideError();
                renderAll();
            })
            .catch(err => {
                console.error("Gagal memuat rekomendasi:", err);
                showError(`Gagal memuat rekomendasi. ${err.message}`);
                setStatus("");
            });
    }

    function renderAll() {
        const d = state.data;
        setStatus(d.meta.ahp_source === "simulasi" ? "Bobot: simulasi (belum disimpan)" : "Bobot: database");
        renderWeekSelect();
        renderKpis();
        renderLegend();
        renderRanking();
        renderDetail();
        renderAlerts();
        renderAhp();
        renderTable();
    }

    function select(province, scroll) {
        state.selected = province;
        updateRankingSelection();
        renderDetail();
        renderTableSelection();
        if (scroll && window.innerWidth < 1280) {
            document.getElementById("detail-section").scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }

    // ---------- Pilihan minggu ----------
    function renderWeekSelect() {
        const sel = d3.select("#rec-week");
        sel.selectAll("option")
            .data(state.data.meta.weeks, w => w.week_no)
            .join("option")
            .attr("value", w => w.week_no)
            .text(w => w.label);
        sel.property("value", state.week);
        sel.on("change", function () {
            state.week = +this.value;
            load();
        });
    }

    // ---------- KPI ----------
    function renderKpis() {
        const d = state.data;
        const s = d.summary;

        // Level situasi
        const lv = d3.select("#kpi-level");
        lv.selectAll("*").remove();
        const list = lv.append("div").attr("class", "space-y-1");
        d.levels.forEach(l => {
            const row = list.append("div").attr("class", "flex items-center justify-between gap-2");
            chip(row, COLOR.level[l.level], `${l.label} · ${l.name}`);
            row.append("span").attr("class", "text-sm font-bold text-slate-100")
                .text(f0(s.level_counts[l.level] || 0));
        });
        if (d.meta.unavailable_indicators.length) {
            lv.append("p").attr("class", "mt-2 text-[11px] text-slate-500")
                .text(`Belum tersedia: ${d.meta.unavailable_indicators.join(", ")} — level bersifat indikatif.`);
        }

        // Peringatan dini
        const al = d3.select("#kpi-alert");
        al.selectAll("*").remove();
        const big = al.append("div").attr("class", "flex items-baseline gap-2");
        big.append("span").attr("class", "text-3xl font-bold text-slate-100").text(f0(s.provinces_with_alerts));
        big.append("span").attr("class", "text-xs text-slate-400")
            .text(`provinsi · ${f0(s.alerts_total)} peringatan aktif`);
        const byCode = al.append("div").attr("class", "mt-2 space-y-0.5 text-[11px]");
        d.alert_rules.filter(r => (s.alerts_by_code[r.code] || 0) > 0).forEach(r => {
            const row = byCode.append("div").attr("class", "flex justify-between gap-2");
            const left = row.append("span").attr("class", "text-slate-300");
            left.append("span").style("color", sev(r.severity).color).text(sev(r.severity).icon + " ");
            left.append("span").text(r.name);
            row.append("span").attr("class", "font-semibold text-slate-100").text(f0(s.alerts_by_code[r.code]));
        });
        if (!s.alerts_total) {
            byCode.append("div").attr("class", "text-slate-500").text("Tidak ada peringatan pada minggu ini.");
        }

        // Prioritas utama
        const pr = d3.select("#kpi-priority");
        pr.selectAll("*").remove();
        const top = d.provinces.filter(p => p.priority.code === "UTAMA");
        if (!top.length) {
            pr.append("p").attr("class", "text-xs text-slate-500").text("Belum ada provinsi dengan aktivitas kasus.");
        }
        const ol = pr.append("ol").attr("class", "space-y-0.5 text-xs");
        top.forEach(p => {
            const li = ol.append("li").attr("class", "flex justify-between gap-2");
            li.append("button").attr("type", "button")
                .attr("class", "text-left text-slate-100 hover:text-red-300")
                .text(`${p.rank}. ${p.province}`)
                .on("click", () => select(p.province, true));
            li.append("span").attr("class", "text-slate-400").text(f3(p.score));
        });

        // AHP
        const ah = d3.select("#kpi-ahp");
        ah.selectAll("*").remove();
        const ok = d.ahp.consistent;
        const crRow = ah.append("div").attr("class", "flex items-baseline gap-2");
        crRow.append("span").attr("class", "text-3xl font-bold text-slate-100").text(f3(d.ahp.cr));
        const badge = crRow.append("span").attr("class", "text-xs text-slate-300");
        badge.append("span").style("color", ok ? COLOR.level[1] : COLOR.level[4]).text(ok ? "✓ " : "✕ ");
        badge.append("span").text(ok ? "CR konsisten (< 0,10)" : "CR tidak konsisten (≥ 0,10)");
        const best = d.ahp.criteria.slice().sort((a, b) => b.weight - a.weight)[0];
        ah.append("p").attr("class", "mt-2 text-[11px] text-slate-400")
            .text(`Kriteria terberat: ${best.name} (${fShare(best.weight)}). ` +
                (d.meta.ahp_source === "simulasi" ? "Sumber: simulasi." : "Sumber: database."));
    }

    // ---------- Legenda peringkat ----------
    function renderLegend() {
        const lg = d3.select("#ranking-legend");
        lg.selectAll("*").remove();
        const st = state.data.meta.settings;
        chip(lg, COLOR.tier.UTAMA, `Prioritas Utama (1–${st.priority_top_n})`);
        chip(lg, COLOR.tier.MENENGAH, `Menengah (${st.priority_top_n + 1}–${st.priority_mid_n})`);
        chip(lg, COLOR.tier.RUTIN, "Pemantauan Rutin");
        const note = lg.append("span").attr("class", "text-[11px] text-slate-400");
        note.text("L1–L4 = level situasi · ▲ n = jumlah peringatan");
    }

    // Potong label agar tidak melewati lebar maksimum (diukur dari teks sebenarnya)
    function fitText(selection, maxWidth) {
        selection.each(function () {
            const node = this;
            const full = node.textContent;
            if (node.getComputedTextLength() <= maxWidth) return;
            let txt = full;
            while (txt.length > 1 && node.getComputedTextLength() > maxWidth) {
                txt = txt.slice(0, -1);
                node.textContent = txt.trimEnd() + "…";
            }
            d3.select(node).append("title").text(full);
        });
    }

    // ---------- Grafik peringkat (bar horizontal) ----------
    function barPath(x0, x1, y, h, r) {
        const w = Math.max(x1 - x0, 0);
        const rr = Math.min(r, w, h / 2);
        return `M${x0},${y}H${x1 - rr}A${rr},${rr} 0 0 1 ${x1},${y + rr}` +
            `V${y + h - rr}A${rr},${rr} 0 0 1 ${x1 - rr},${y + h}H${x0}Z`;
    }

    let rankingWidth = 0;
    function renderRanking() {
        const el = document.getElementById("rec-ranking");
        const data = state.data.provinces;
        const width = Math.max(el.clientWidth || 600, 320);
        rankingWidth = width;
        const rowH = 24;
        const margin = { top: 22, right: 56, bottom: 6 };
        const labelW = Math.min(232, Math.max(170, width * 0.38));
        const height = margin.top + data.length * rowH + margin.bottom;
        const x = d3.scaleLinear().domain([0, 1]).range([labelW, width - margin.right]);

        const container = d3.select(el);
        container.selectAll("*").remove();
        const svg = container.append("svg")
            .attr("width", width)
            .attr("height", height)
            .attr("role", "list")
            .attr("aria-label", "Peringkat prioritas provinsi");

        // Grid & sumbu atas (resesif)
        const axis = d3.axisTop(x).tickValues([0, 0.25, 0.5, 0.75, 1]).tickFormat(f2)
            .tickSize(-(data.length * rowH));
        const ag = svg.append("g").attr("transform", `translate(0,${margin.top})`).call(axis);
        ag.select(".domain").remove();
        ag.selectAll(".tick line").attr("stroke", COLOR.grid);
        ag.selectAll(".tick text").attr("fill", COLOR.text2).attr("font-size", 10);
        svg.append("text")
            .attr("x", labelW).attr("y", 9)
            .attr("fill", COLOR.text2).attr("font-size", 10)
            .text("Skor TOPSIS");

        const rows = svg.selectAll("g.rec-row")
            .data(data, d => d.province)
            .join("g")
            .attr("class", "rec-row")
            .attr("transform", (d, i) => `translate(0,${margin.top + i * rowH})`)
            .attr("tabindex", 0)
            .attr("role", "listitem")
            .attr("aria-label", d => `${d.rank}. ${d.province}: ${d.priority.label}, ${d.level.label}, ` +
                `skor ${f3(d.score)}, ${d.alerts.length} peringatan`)
            .style("cursor", "pointer");

        // Latar baris = area klik/hover (lebih besar dari batang)
        rows.append("rect")
            .attr("class", "rec-row-bg")
            .attr("x", 0).attr("y", 1)
            .attr("width", width).attr("height", rowH - 2)
            .attr("rx", 4)
            .attr("fill", d => d.province === state.selected ? "#1e293b" : "transparent");

        rows.append("text")
            .attr("x", 4).attr("y", rowH / 2).attr("dy", "0.35em")
            .attr("fill", COLOR.text2).attr("font-size", 11)
            .text(d => d.rank);

        rows.append("text")
            .attr("class", "rec-name")
            .attr("x", 28).attr("y", rowH / 2).attr("dy", "0.35em")
            .attr("fill", COLOR.text).attr("font-size", 12)
            .attr("font-weight", d => d.province === state.selected ? 700 : 400)
            .text(d => shortName(d.province))
            .call(fitText, labelW - 44 - 28 - 8);

        // Level situasi: kotak warna status + label teks
        const lvlX = labelW - 44;
        rows.append("rect")
            .attr("x", lvlX).attr("y", rowH / 2 - 5)
            .attr("width", 10).attr("height", 10).attr("rx", 2)
            .attr("fill", d => COLOR.level[d.level.level]);
        rows.append("text")
            .attr("x", lvlX + 14).attr("y", rowH / 2).attr("dy", "0.35em")
            .attr("fill", COLOR.text2).attr("font-size", 11)
            .text(d => `L${d.level.level}`);

        // Batang skor
        rows.append("path")
            .attr("d", d => barPath(x(0), Math.max(x(d.score), x(0) + (d.score > 0 ? 2 : 0)), 6, rowH - 12, 4))
            .attr("fill", d => COLOR.tier[d.priority.code]);

        // Penanda peringatan dini
        const alertText = rows.filter(d => d.alerts.length > 0)
            .append("text")
            .attr("x", d => x(d.score) + 6).attr("y", rowH / 2).attr("dy", "0.35em")
            .attr("font-size", 11);
        alertText.append("tspan")
            .attr("fill", d => d.alerts.some(a => a.severity === "tinggi") ? SEVERITY.tinggi.color : SEVERITY.sedang.color)
            .text("▲");
        alertText.append("tspan")
            .attr("fill", COLOR.text2)
            .text(d => ` ${d.alerts.length}`);

        rows
            .on("pointerenter", function (event, d) {
                if (d.province !== state.selected) d3.select(this).select(".rec-row-bg").attr("fill", "#0f172a");
                showTooltip(event, t => {
                    t.append("div").style("font-weight", 700).style("font-size", "13px").text(f3(d.score));
                    t.append("div").style("color", COLOR.text2).text(`Skor TOPSIS · peringkat ${d.rank}`);
                    t.append("div").style("font-weight", 600).style("margin-top", "4px").text(d.province);
                    t.append("div").text(`${d.priority.label} · ${d.level.label} (${d.level.name})`);
                    t.append("div").text(`Peringatan dini: ${d.alerts.length ? d.alerts.map(a => a.name).join(", ") : "tidak ada"}`);
                    const crit = t.append("div").style("margin-top", "4px").style("color", COLOR.text2);
                    crit.append("div").text("Nilai kriteria yang dipakai TOPSIS:");
                    state.data.ahp.criteria.forEach(c => {
                        crit.append("div").text(`${c.name}: ${f2(d.criteria_values[c.code])} ${c.unit}`);
                    });
                    (d.criteria_notes || []).forEach(n => crit.append("div").style("font-style", "italic").text(n));
                });
            })
            .on("pointermove", moveTooltip)
            .on("pointerleave", function (event, d) {
                if (d.province !== state.selected) d3.select(this).select(".rec-row-bg").attr("fill", "transparent");
                hideTooltip();
            })
            .on("click", (event, d) => select(d.province, true))
            .on("keydown", (event, d) => {
                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    select(d.province, true);
                }
            });
    }

    // Sorot baris terpilih tanpa menggambar ulang (fokus keyboard tetap di tempat)
    function updateRankingSelection() {
        const rows = d3.selectAll("#rec-ranking g.rec-row");
        rows.select(".rec-row-bg").attr("fill", d => d.province === state.selected ? "#1e293b" : "transparent");
        rows.select(".rec-name").attr("font-weight", d => d.province === state.selected ? 700 : 400);
    }

    // Gambar ulang saat lebar kontainer berubah
    const rankingObserver = new ResizeObserver(() => {
        const el = document.getElementById("rec-ranking");
        if (state.data && Math.abs((el.clientWidth || 0) - rankingWidth) > 4) {
            renderRanking();
            renderDetail();
            renderAhpWeights();
        }
    });
    rankingObserver.observe(document.getElementById("rec-ranking"));

    // ---------- Panel detail provinsi ----------
    function renderDetail() {
        const box = d3.select("#rec-detail");
        box.selectAll("*").remove();
        const d = state.data.provinces.find(p => p.province === state.selected);
        if (!d) {
            box.append("p").attr("class", "text-slate-400").text("Pilih provinsi pada grafik peringkat.");
            return;
        }
        const total = state.data.provinces.length;

        const head = box.append("div").attr("class", "flex items-start justify-between gap-2");
        head.append("h3").attr("class", "text-lg font-semibold text-slate-50").text(d.province);
        head.append("span").attr("class", "text-[11px] text-slate-400 mt-1").text(d.island || "");

        const chips = box.append("div").attr("class", "mt-1 flex flex-wrap gap-3");
        chip(chips, COLOR.tier[d.priority.code], d.priority.label);
        chip(chips, COLOR.level[d.level.level], `${d.level.label} — ${d.level.name}`);

        const stats = box.append("div").attr("class", "mt-3 grid grid-cols-3 gap-2 text-center");
        [
            [`${d.rank}/${total}`, "Peringkat"],
            [f3(d.score), "Skor TOPSIS"],
            [f0(d.alerts.length), "Peringatan"]
        ].forEach(([v, k]) => {
            const c = stats.append("div").attr("class", "rounded-md border border-slate-700 py-2");
            c.append("div").attr("class", "text-base font-bold text-slate-50").text(v);
            c.append("div").attr("class", "text-[10px] text-slate-400").text(k);
        });

        box.append("p").attr("class", "mt-3 text-xs text-slate-300 leading-relaxed").text(d.summary_text);
        (d.criteria_notes || []).forEach(n => {
            box.append("p").attr("class", "mt-1 text-[11px] italic text-slate-500").text(`Catatan: ${n}`);
        });

        // Tren insiden
        box.append("h4").attr("class", "mt-4 text-xs font-semibold text-slate-300")
            .text("Tren insiden kasus 7 hari (per 100 ribu penduduk)");
        const spark = box.append("div").attr("class", "w-full");
        renderSparkline(spark.node(), d);

        // Indikator level situasi
        box.append("h4").attr("class", "mt-4 text-xs font-semibold text-slate-300").text("Indikator level situasi");
        const tbl = box.append("table").attr("class", "w-full mt-1 text-[11px]");
        d.level.by_indicator.forEach(ind => {
            const tr = tbl.append("tr").attr("class", "border-b border-slate-800");
            tr.append("td").attr("class", "py-1 pr-2 text-slate-300").text(ind.name);
            if (!ind.available) {
                tr.append("td").attr("class", "py-1 text-slate-500").attr("colspan", 2).text("data belum tersedia");
                return;
            }
            tr.append("td").attr("class", "py-1 pr-2 text-slate-100 font-semibold whitespace-nowrap").text(f2(ind.value));
            const td = tr.append("td").attr("class", "py-1");
            chip(td, COLOR.level[ind.level], `L${ind.level}`);
            if (ind.next_min !== null) {
                td.append("span").attr("class", "ml-2 text-slate-500")
                    .text(`L${ind.next_level} mulai ${f0(ind.next_min)}`);
            }
        });
        box.append("p").attr("class", "mt-1 text-[10px] text-slate-500")
            .text("Satuan: per 100 ribu penduduk per minggu.");

        // Peringatan dini
        box.append("h4").attr("class", "mt-4 text-xs font-semibold text-slate-300").text("Peringatan dini");
        if (!d.alerts.length) {
            box.append("p").attr("class", "text-[11px] text-slate-500").text("Tidak ada peringatan aktif pada minggu ini.");
        } else {
            const ul = box.append("ul").attr("class", "mt-1 space-y-1.5");
            d.alerts.forEach(a => {
                const li = ul.append("li").attr("class", "text-[11px]");
                const t = li.append("div").attr("class", "font-semibold text-slate-100");
                t.append("span").style("color", sev(a.severity).color).text(sev(a.severity).icon + " ");
                t.append("span").text(`${a.name} · ${sev(a.severity).label}`);
                li.append("div").attr("class", "text-slate-400").text(a.message);
            });
        }

        // Rekomendasi tindakan (dikelompokkan menurut sumber)
        box.append("h4").attr("class", "mt-4 text-xs font-semibold text-slate-300").text("Rekomendasi tindakan");
        const groups = d3.groups(d.actions, a => `${a.source}|${a.ref}`);
        const srcName = { level: "Level situasi", alert: "Peringatan dini", priority: "Prioritas wilayah" };
        groups.forEach(([, items]) => {
            const g = box.append("div").attr("class", "mt-2");
            g.append("div").attr("class", "text-[10px] uppercase tracking-wide text-slate-500")
                .text(`${srcName[items[0].source] || items[0].source} · ${items[0].label}`);
            const ul = g.append("ul").attr("class", "mt-1 space-y-1");
            items.forEach(a => {
                const li = ul.append("li").attr("class", "flex gap-2 text-[11px] text-slate-200");
                li.append("span").attr("class", "text-slate-500").attr("aria-hidden", "true").text("☐");
                li.append("span").text(a.text);
            });
        });
    }

    // Garis tren kecil dengan crosshair
    function renderSparkline(node, d) {
        const width = Math.max(node.clientWidth || 300, 220);
        const height = 96;
        const m = { top: 14, right: 10, bottom: 18, left: 30 };
        const hist = d.history;
        const x = d3.scaleLinear().domain(d3.extent(hist, h => h.week_no)).range([m.left, width - m.right]);
        const ymax = d3.max(hist, h => h.cases_per_100k) || 1;
        const y = d3.scaleLinear().domain([0, ymax * 1.1]).nice(3).range([height - m.bottom, m.top]);

        const svg = d3.select(node).append("svg").attr("width", width).attr("height", height);
        const yAxis = d3.axisLeft(y).ticks(3).tickFormat(loc.format(",.0f")).tickSize(-(width - m.left - m.right));
        const yg = svg.append("g").attr("transform", `translate(${m.left},0)`).call(yAxis);
        yg.select(".domain").remove();
        yg.selectAll(".tick line").attr("stroke", COLOR.grid);
        yg.selectAll(".tick text").attr("fill", COLOR.text2).attr("font-size", 9);

        const first = hist[0], last = hist[hist.length - 1];
        [first, last].forEach((h, i) => {
            svg.append("text")
                .attr("x", x(h.week_no)).attr("y", height - 4)
                .attr("text-anchor", i === 0 ? "start" : "end")
                .attr("fill", COLOR.text2).attr("font-size", 9)
                .text(`Minggu ${h.week_no}`);
        });

        svg.append("path")
            .datum(hist)
            .attr("fill", "none")
            .attr("stroke", "#cbd5e1")
            .attr("stroke-width", 2)
            .attr("stroke-linejoin", "round")
            .attr("d", d3.line().x(h => x(h.week_no)).y(h => y(h.cases_per_100k)));

        // Minggu terpilih
        const cur = hist.find(h => h.week_no === state.week);
        if (cur) {
            svg.append("circle")
                .attr("cx", x(cur.week_no)).attr("cy", y(cur.cases_per_100k)).attr("r", 4.5)
                .attr("fill", COLOR.text).attr("stroke", COLOR.surface).attr("stroke-width", 2);
        }

        const readout = svg.append("text").attr("x", m.left).attr("y", 9)
            .attr("fill", COLOR.text2).attr("font-size", 10)
            .text(cur ? `Minggu ${cur.week_no}: ${f2(cur.cases_per_100k)}` : "");
        const focusLine = svg.append("line").attr("y1", m.top).attr("y2", height - m.bottom)
            .attr("stroke", "#64748b").attr("stroke-dasharray", "3 3").style("opacity", 0);
        const focusDot = svg.append("circle").attr("r", 4).attr("fill", "#cbd5e1")
            .attr("stroke", COLOR.surface).attr("stroke-width", 2).style("opacity", 0);

        svg.append("rect")
            .attr("x", m.left).attr("y", 0).attr("width", width - m.left - m.right).attr("height", height)
            .attr("fill", "transparent")
            .on("pointermove", event => {
                const [px] = d3.pointer(event);
                const wk = Math.round(x.invert(px));
                const h = hist.find(v => v.week_no === wk);
                if (!h) return;
                focusLine.attr("x1", x(wk)).attr("x2", x(wk)).style("opacity", 1);
                focusDot.attr("cx", x(wk)).attr("cy", y(h.cases_per_100k)).style("opacity", 1);
                readout.attr("fill", COLOR.text).text(`Minggu ${wk}: ${f2(h.cases_per_100k)} per 100 ribu`);
            })
            .on("pointerleave", () => {
                focusLine.style("opacity", 0);
                focusDot.style("opacity", 0);
                readout.attr("fill", COLOR.text2).text(cur ? `Minggu ${cur.week_no}: ${f2(cur.cases_per_100k)}` : "");
            });
    }

    // ---------- Tabel peringatan dini ----------
    function renderAlerts() {
        const d = state.data;
        d3.select("#alert-sub").text(
            `${f0(d.summary.provinces_with_alerts)} provinsi · ${f0(d.summary.alerts_total)} peringatan aktif · ${d.meta.week.label}`);

        const rows = [];
        d.provinces.forEach(p => p.alerts.forEach(a => rows.push({ p, a })));
        rows.sort((r1, r2) => sev(r1.a.severity).order - sev(r2.a.severity).order || r1.p.rank - r2.p.rank);

        const body = d3.select("#alert-body");
        body.selectAll("*").remove();
        if (!rows.length) {
            body.append("tr").append("td").attr("colspan", 4).attr("class", "py-3 text-slate-500")
                .text("Tidak ada peringatan dini aktif pada minggu ini.");
        }
        rows.forEach(({ p, a }) => {
            const tr = body.append("tr")
                .attr("class", "border-t border-slate-800 hover:bg-slate-900 cursor-pointer align-top")
                .attr("tabindex", 0)
                .on("click", () => select(p.province, true))
                .on("keydown", event => { if (event.key === "Enter") select(p.province, true); });
            tr.append("td").attr("class", "py-1.5 pr-3 text-slate-100 whitespace-nowrap").text(p.province);
            tr.append("td").attr("class", "py-1.5 pr-3 text-slate-200").text(a.name);
            const td = tr.append("td").attr("class", "py-1.5 pr-3 whitespace-nowrap text-slate-200");
            td.append("span").style("color", sev(a.severity).color).text(sev(a.severity).icon + " ");
            td.append("span").text(sev(a.severity).label);
            tr.append("td").attr("class", "py-1.5 text-slate-400").text(a.message);
        });

        const rl = d3.select("#alert-rules");
        rl.selectAll("*").remove();
        d.alert_rules.forEach(r => {
            const li = rl.append("li");
            li.append("span").attr("class", "text-slate-300").text(`${r.name}${r.is_active ? "" : " (nonaktif)"}: `);
            li.append("span").text(r.description);
        });
    }

    // ---------- AHP: bobot, CR, editor simulasi ----------
    const SAATY = [9, 8, 7, 6, 5, 4, 3, 2, 1, 1 / 2, 1 / 3, 1 / 4, 1 / 5, 1 / 6, 1 / 7, 1 / 8, 1 / 9];

    function renderAhp() {
        const d = state.data;
        d3.select("#ahp-sub").text(d.meta.ahp_source === "simulasi"
            ? "Sumber bobot: simulasi — belum disimpan ke database."
            : "Sumber bobot: database (tabel rec_ahp_pairwise).");
        renderAhpWeights();

        const cr = d3.select("#ahp-cr");
        cr.selectAll("*").remove();
        const line = cr.append("div").attr("class", "text-slate-300");
        line.append("span").style("color", d.ahp.consistent ? COLOR.level[1] : COLOR.level[4])
            .text(d.ahp.consistent ? "✓ " : "✕ ");
        line.append("span").text(d.ahp.consistent
            ? "Penilaian konsisten (CR < 0,10)."
            : "Penilaian tidak konsisten (CR ≥ 0,10) — tinjau ulang perbandingan berpasangan.");
        cr.append("div").attr("class", "text-slate-500 text-[11px]")
            .text(`λmax ${f3(d.ahp.lambda_max)} · CI ${f3(d.ahp.ci)} · RI ${f2(d.ahp.ri)} · CR ${f3(d.ahp.cr)}`);

        renderAhpEditor();
    }

    function renderAhpWeights() {
        if (!state.data) return;
        const crit = state.data.ahp.criteria;
        const el = document.getElementById("ahp-weights");
        const width = Math.max(el.clientWidth || 280, 220);
        const rowH = 34;
        const height = crit.length * rowH;
        const x = d3.scaleLinear().domain([0, Math.max(d3.max(crit, c => c.weight), 0.01)]).range([0, width - 52]);

        const c = d3.select(el);
        c.selectAll("*").remove();
        const svg = c.append("svg").attr("width", width).attr("height", height);
        const g = svg.selectAll("g").data(crit).join("g")
            .attr("transform", (d, i) => `translate(0,${i * rowH})`);
        g.append("text").attr("x", 0).attr("y", 11)
            .attr("fill", COLOR.text).attr("font-size", 11)
            .text(d => `${d.code} · ${d.name}`);
        g.append("path")
            .attr("d", d => barPath(0, Math.max(x(d.weight), 2), 16, 10, 4))
            .attr("fill", COLOR.weight);
        g.append("text")
            .attr("x", d => Math.max(x(d.weight), 2) + 6).attr("y", 21).attr("dy", "0.1em")
            .attr("fill", COLOR.text).attr("font-size", 11).attr("font-weight", 600)
            .text(d => fShare(d.weight));
        g.append("rect")
            .attr("x", 0).attr("y", 0).attr("width", width).attr("height", rowH - 2)
            .attr("fill", "transparent")
            .on("pointerenter", (event, d) => showTooltip(event, t => {
                t.append("div").style("font-weight", 700).style("font-size", "13px").text(fShare(d.weight));
                t.append("div").style("color", COLOR.text2).text(`Bobot ${d.code} · ${d.name}`);
                t.append("div").style("margin-top", "4px").text(d.description);
            }))
            .on("pointermove", moveTooltip)
            .on("pointerleave", hideTooltip);
    }

    function saatyLabel(v, a, b) {
        if (Math.abs(v - 1) < 1e-9) return "Sama penting (1)";
        if (v > 1) return `${a} lebih penting (${Math.round(v)})`;
        return `${b} lebih penting (1/${Math.round(1 / v)})`;
    }

    function renderAhpEditor() {
        const crit = state.data.ahp.criteria;
        const matrix = state.data.ahp.matrix;
        const ed = d3.select("#ahp-editor");
        ed.selectAll("*").remove();

        for (let i = 0; i < crit.length; i++) {
            for (let j = i + 1; j < crit.length; j++) {
                const a = crit[i], b = crit[j];
                const current = matrix[i][j];
                const nearest = SAATY.reduce((best, v) =>
                    Math.abs(Math.log(v) - Math.log(current)) < Math.abs(Math.log(best) - Math.log(current)) ? v : best, 1);
                const row = ed.append("div").attr("class", "text-[11px]");
                const lbl = row.append("label").attr("class", "block text-slate-300 mb-0.5")
                    .attr("for", `ahp-${a.code}-${b.code}`);
                lbl.append("b").text(a.code);
                lbl.append("span").text(` ${a.name} vs `);
                lbl.append("b").text(b.code);
                lbl.append("span").text(` ${b.name}`);
                const sel = row.append("select")
                    .attr("id", `ahp-${a.code}-${b.code}`)
                    .attr("class", "rec-select w-full ahp-pair")
                    .on("change", () => {
                        state.ahpDirty = true;
                        d3.select("#ahp-apply").text("Simulasikan peringkat •");
                    });
                sel.selectAll("option").data(SAATY).join("option")
                    .attr("value", v => v >= 1 ? String(v) : v.toFixed(6))
                    .property("selected", v => v === nearest)
                    .text(v => saatyLabel(v, a.code, b.code));
            }
        }
        d3.select("#ahp-apply").text("Simulasikan peringkat");
    }

    d3.select("#ahp-apply").on("click", () => {
        const values = [];
        d3.selectAll("#ahp-editor select.ahp-pair").each(function () { values.push(this.value); });
        if (!values.length) return;
        state.pw = values.join(",");
        load();
    });
    d3.select("#ahp-reset").on("click", () => {
        state.pw = null;
        load();
    });

    // ---------- Tabel lengkap & unduh CSV ----------
    const COLUMNS = [
        { key: "rank", label: "#", get: p => p.rank, fmt: v => v, num: true },
        { key: "province", label: "Provinsi", get: p => p.province },
        { key: "priority", label: "Prioritas", get: p => p.priority.label, chip: p => COLOR.tier[p.priority.code] },
        { key: "level", label: "Level", get: p => `L${p.level.level}`, chip: p => COLOR.level[p.level.level] },
        { key: "cases_week", label: "Kasus 7 hari", get: p => p.indicators.cases_week, fmt: f0, num: true },
        { key: "cases_per_100k", label: "Insiden /100rb", get: p => p.indicators.cases_per_100k, fmt: f2, num: true },
        { key: "deaths_per_100k", label: "Kematian /100rb", get: p => p.indicators.deaths_per_100k, fmt: f2, num: true },
        { key: "pct_change", label: "Perubahan", get: p => p.indicators.pct_change, fmt: fPct, num: true },
        { key: "growth_ratio", label: "Rasio", get: p => p.indicators.growth_ratio, fmt: v => f2(v) + "×", num: true },
        { key: "cfr_pct", label: "CFR %", get: p => p.indicators.cfr_pct, fmt: f2, num: true },
        { key: "active_per_100k", label: "Aktif /100rb", get: p => p.indicators.active_per_100k, fmt: f2, num: true },
        { key: "alerts", label: "Peringatan", get: p => p.alerts.length, fmt: v => v ? `▲ ${v}` : "–", num: true },
        { key: "score", label: "Skor", get: p => p.score, fmt: f3, num: true }
    ];

    function renderTable() {
        const head = d3.select("#rec-table-head");
        head.selectAll("th").data(COLUMNS).join("th")
            .attr("class", c => `py-2 pr-3 font-semibold whitespace-nowrap ${c.num ? "text-right" : ""}`)
            .text(c => c.label);

        const body = d3.select("#rec-table-body");
        body.selectAll("*").remove();
        state.data.provinces.forEach(p => {
            const tr = body.append("tr")
                .attr("class", "rec-trow border-t border-slate-800 hover:bg-slate-900 cursor-pointer")
                .attr("data-province", p.province)
                .on("click", () => select(p.province, true));
            COLUMNS.forEach(c => {
                const td = tr.append("td")
                    .attr("class", `py-1.5 pr-3 whitespace-nowrap ${c.num ? "text-right tabular-nums" : ""} text-slate-200`);
                if (c.chip) {
                    chip(td, c.chip(p), c.get(p));
                } else {
                    const v = c.get(p);
                    td.text(c.fmt ? c.fmt(v) : v);
                }
            });
        });
        renderTableSelection();
    }

    function renderTableSelection() {
        d3.selectAll("#rec-table-body tr.rec-trow")
            .style("background", function () {
                return this.getAttribute("data-province") === state.selected ? "#1e293b" : null;
            });
    }

    d3.select("#rec-download").on("click", () => {
        if (!state.data) return;
        const header = ["peringkat", "provinsi", "pulau", "prioritas", "level", "kasus_7_hari",
            "insiden_per_100rb", "kematian_per_100rb", "perubahan_persen", "rasio_pertumbuhan", "cfr_persen",
            "aktif_per_100rb", "skor_topsis", "peringatan", "rekomendasi_tindakan"];
        const q = v => {
            const s = v === null || v === undefined ? "" : String(v);
            return /[",\n;]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
        };
        const lines = [header.join(",")];
        state.data.provinces.forEach(p => {
            lines.push([
                p.rank, p.province, p.island, p.priority.label, p.level.label,
                p.indicators.cases_week, p.indicators.cases_per_100k, p.indicators.deaths_per_100k,
                p.indicators.pct_change, p.indicators.growth_ratio, p.indicators.cfr_pct,
                p.indicators.active_per_100k, p.score,
                p.alerts.map(a => `${a.name}: ${a.message}`).join(" | "),
                p.actions.map(a => a.text).join(" | ")
            ].map(q).join(","));
        });
        const blob = new Blob(["﻿" + lines.join("\n")], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = `rekomendasi_minggu_${state.week}${state.pw ? "_simulasi" : ""}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });

    load();
})();
