/* ==========================================================================
 * Panel ringkas Sistem Rekomendasi di index.php
 * Menampilkan provinsi Prioritas Utama minggu terakhir (AHP + TOPSIS),
 * level situasinya, dan jumlah peringatan dini. Detail di rekomendasi.php.
 * ========================================================================== */
(function () {
    const el = document.getElementById("rec-mini");
    if (!el || typeof d3 === "undefined") return;

    // Token warna sama dengan rekomendasi.php
    const COLOR = {
        text: "#e5e7eb",
        text2: "#94a3b8",
        grid: "#1f2937",
        level: { 1: "#0aac23", 2: "#fbb315", 3: "#f18a59", 4: "#dc3c3d" },
        tier: { UTAMA: "#f87171", MENENGAH: "#dc2626", RUTIN: "#991b1b" },
        sevHigh: "#dc3c3d",
        sevMid: "#fbb315"
    };
    const loc = d3.formatLocale({ decimal: ",", thousands: ".", grouping: [3], currency: ["Rp", ""] });
    const f3 = loc.format(",.3f");
    const SHORT_NAME = { "Daerah Istimewa Yogyakarta": "DI Yogyakarta", "Kepulauan Bangka Belitung": "Kep. Bangka Belitung" };

    d3.selectAll(".rec-mini-tooltip").remove();
    const tooltip = d3.select("body").append("div")
        .attr("class", "rec-mini-tooltip")
        .style("position", "fixed")
        .style("pointer-events", "none")
        .style("background", "#020617")
        .style("color", COLOR.text)
        .style("border", "1px solid #4b5563")
        .style("border-radius", "6px")
        .style("padding", "6px 10px")
        .style("font-size", "11px")
        .style("line-height", "1.45")
        .style("opacity", 0)
        .style("z-index", 60)
        .style("max-width", "260px");

    function barPath(x0, x1, y, h, r) {
        const w = Math.max(x1 - x0, 0);
        const rr = Math.min(r, w, h / 2);
        return `M${x0},${y}H${x1 - rr}A${rr},${rr} 0 0 1 ${x1},${y + rr}` +
            `V${y + h - rr}A${rr},${rr} 0 0 1 ${x1 - rr},${y + h}H${x0}Z`;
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

    fetch("connectDB/get_recommendation.php")
        .then(res => res.json().then(json => ({ ok: res.ok, json })))
        .then(({ ok, json }) => {
            if (!ok || json.error) throw new Error(json.message || json.error || "Respons tidak valid");
            draw(json);
        })
        .catch(err => {
            console.error("Gagal memuat ringkasan rekomendasi:", err);
            d3.select("#rec-mini-sub").text("Data rekomendasi belum tersedia — import database/03_rekomendasi_setup.sql.");
        });

    function draw(data) {
        const s = data.summary;
        const levelText = data.levels
            .filter(l => (s.level_counts[l.level] || 0) > 0)
            .map(l => `${s.level_counts[l.level]} provinsi ${l.label}`)
            .join(", ");
        d3.select("#rec-mini-sub").text(
            `${data.meta.week.label} · ${levelText} · ${s.provinces_with_alerts} provinsi dengan peringatan dini`);

        let top = data.provinces.filter(p => p.priority.code === "UTAMA");
        if (!top.length) top = data.provinces.slice(0, 5);

        renderResponsive("#rec-mini", (width) => {
            const container = d3.select(el);
            container.selectAll("*").remove();

            const rowH = 28;
            const marginTop = 4;
            const height = marginTop + top.length * rowH;
            const labelW = Math.min(220, Math.max(160, width * 0.36));
            const x = d3.scaleLinear().domain([0, 1]).range([labelW, width - 60]);

            const svg = container.append("svg")
                .attr("width", width)
                .attr("height", height)
                .attr("role", "list")
                .attr("aria-label", "Provinsi prioritas utama");

            const rows = svg.selectAll("a")
                .data(top)
                .join("a")
                .attr("href", d => `rekomendasi.php?prov=${encodeURIComponent(d.province)}`)
                .attr("role", "listitem")
                .attr("aria-label", d => `${d.rank}. ${d.province}: skor ${f3(d.score)}, ${d.level.label}, ${d.alerts.length} peringatan`)
                .append("g")
                .attr("transform", (d, i) => `translate(0,${marginTop + i * rowH})`);

            rows.append("rect")
                .attr("x", 0).attr("y", 1).attr("width", width).attr("height", rowH - 2).attr("rx", 4)
                .attr("fill", "transparent");

            // grid ringan pada 0,5 dan 1
            [0.5, 1].forEach(v => {
                svg.insert("line", ":first-child")
                    .attr("x1", x(v)).attr("x2", x(v)).attr("y1", marginTop).attr("y2", height)
                    .attr("stroke", COLOR.grid);
            });

            rows.append("text").attr("x", 4).attr("y", rowH / 2).attr("dy", "0.35em")
                .attr("fill", COLOR.text2).attr("font-size", 11).text(d => d.rank);
            rows.append("text").attr("x", 24).attr("y", rowH / 2).attr("dy", "0.35em")
                .attr("fill", COLOR.text).attr("font-size", 12)
                .text(d => SHORT_NAME[d.province] || d.province)
                .call(fitText, labelW - 44 - 24 - 8);

            const lvlX = labelW - 44;
            rows.append("rect").attr("x", lvlX).attr("y", rowH / 2 - 5).attr("width", 10).attr("height", 10)
                .attr("rx", 2).attr("fill", d => COLOR.level[d.level.level]);
            rows.append("text").attr("x", lvlX + 14).attr("y", rowH / 2).attr("dy", "0.35em")
                .attr("fill", COLOR.text2).attr("font-size", 11).text(d => `L${d.level.level}`);

            rows.append("path")
                .attr("d", d => barPath(x(0), Math.max(x(d.score), x(0) + 2), 7, rowH - 14, 4))
                .attr("fill", d => COLOR.tier[d.priority.code]);

            const al = rows.filter(d => d.alerts.length > 0).append("text")
                .attr("x", d => x(d.score) + 6).attr("y", rowH / 2).attr("dy", "0.35em").attr("font-size", 11);
            al.append("tspan")
                .attr("fill", d => d.alerts.some(a => a.severity === "tinggi") ? COLOR.sevHigh : COLOR.sevMid)
                .text("▲");
            al.append("tspan").attr("fill", COLOR.text2).text(d => ` ${d.alerts.length}`);

            rows
                .on("pointerenter", function (event, d) {
                    d3.select(this).select("rect").attr("fill", "#0f172a");
                    tooltip.selectAll("*").remove();
                    tooltip.append("div").style("font-weight", 700).style("font-size", "13px").text(f3(d.score));
                    tooltip.append("div").style("color", COLOR.text2).text(`Skor TOPSIS · peringkat ${d.rank}`);
                    tooltip.append("div").style("font-weight", 600).style("margin-top", "4px").text(d.province);
                    tooltip.append("div").text(`${d.level.label} (${d.level.name})`);
                    tooltip.append("div").text(d.alerts.length
                        ? `Peringatan: ${d.alerts.map(a => a.name).join(", ")}`
                        : "Tidak ada peringatan dini");
                    const first = d.actions.find(a => a.source === "alert") || d.actions[0];
                    if (first) {
                        tooltip.append("div").style("margin-top", "4px").style("color", COLOR.text2)
                            .text(`Tindakan: ${first.text}`);
                    }
                    tooltip.style("opacity", 1)
                        .style("left", (event.clientX + 12) + "px").style("top", (event.clientY + 12) + "px");
                })
                .on("pointermove", event => {
                    tooltip.style("left", (event.clientX + 12) + "px").style("top", (event.clientY + 12) + "px");
                })
                .on("pointerleave", function () {
                    d3.select(this).select("rect").attr("fill", "transparent");
                    tooltip.style("opacity", 0);
                });

        });

        // Legenda di bawah grafik (HTML)
        const legend = d3.select(el.parentNode).selectAll("div.rec-mini-legend").data([0]).join("div")
            .attr("class", "rec-mini-legend mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-400");
        legend.selectAll("*").remove();
        const item = (color, label) => {
            const s = legend.append("span").attr("class", "inline-flex items-center gap-1.5");
            s.append("i").style("display", "inline-block").style("width", "10px").style("height", "10px")
                .style("border-radius", "2px").style("background", color);
            s.append("span").text(label);
        };
        item(COLOR.tier.UTAMA, "Batang = skor TOPSIS (Prioritas Utama)");
        item(COLOR.level[1], "Kotak = level situasi (L1–L4)");
        legend.append("span").text("▲ n = jumlah peringatan dini");
    }
})();
