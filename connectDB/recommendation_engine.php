<?php
/**
 * Engine Sistem Rekomendasi Dashboard COVID-19
 * ------------------------------------------------------------------
 * Tiga komponen rekomendasi:
 *   1. Level situasi & paket tindakan (berbasis aturan / ambang indikator)
 *   2. Peringatan dini berbasis tren
 *   3. Peringkat prioritas wilayah (AHP untuk bobot + TOPSIS untuk peringkat)
 *
 * Semua fungsi di file ini murni (tidak mengakses database) sehingga mudah diuji.
 * Data & konfigurasi dimuat oleh get_recommendation.php dari tabel MySQL.
 * Kompatibel PHP 7.4+.
 */

// Random Index (Saaty) untuk menghitung Consistency Ratio AHP
const REC_AHP_RI = [1 => 0.0, 2 => 0.0, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24,
                    7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49];

const REC_PRIORITY_LABELS = [
    'UTAMA'    => 'Prioritas Utama',
    'MENENGAH' => 'Prioritas Menengah',
    'RUTIN'    => 'Pemantauan Rutin',
];

/** Huruf kecil yang aman untuk UTF-8 walau ekstensi mbstring tidak aktif */
function rec_lower(string $text): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

/** Format angka gaya Indonesia: 1.234,56 */
function rec_fmt($value, int $decimals = 2): string
{
    return number_format((float)$value, $decimals, ',', '.');
}

/* =====================================================================
 * KOMPONEN 3a — AHP: bobot kriteria dari matriks perbandingan berpasangan
 * ===================================================================== */

/**
 * @param array $criteria  daftar kriteria terurut, tiap item minimal ['code' => 'C1', ...]
 * @param array $pairwise  peta "A|B" => nilai kepentingan A terhadap B (skala Saaty)
 * @return array matriks lengkap, bobot (eigenvector utama), lambda_max, CI, RI, CR
 */
function rec_ahp(array $criteria, array $pairwise): array
{
    $codes = array_column($criteria, 'code');
    $n = count($codes);
    $matrix = [];
    $missing = [];

    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            if ($i === $j) {
                $matrix[$i][$j] = 1.0;
                continue;
            }
            $a = $codes[$i];
            $b = $codes[$j];
            if (isset($pairwise["$a|$b"]) && (float)$pairwise["$a|$b"] > 0) {
                $matrix[$i][$j] = (float)$pairwise["$a|$b"];
            } elseif (isset($pairwise["$b|$a"]) && (float)$pairwise["$b|$a"] > 0) {
                $matrix[$i][$j] = 1.0 / (float)$pairwise["$b|$a"];
            } else {
                $matrix[$i][$j] = 1.0;            // belum diisi -> dianggap sama penting
                if ($i < $j) {
                    $missing[] = "$a-$b";
                }
            }
        }
    }

    // Eigenvector utama dengan power iteration
    $w = array_fill(0, $n, 1.0 / max($n, 1));
    for ($iter = 0; $iter < 1000; $iter++) {
        $next = [];
        for ($i = 0; $i < $n; $i++) {
            $sum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $sum += $matrix[$i][$j] * $w[$j];
            }
            $next[$i] = $sum;
        }
        $total = array_sum($next);
        $delta = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $next[$i] /= $total;
            $delta = max($delta, abs($next[$i] - $w[$i]));
        }
        $w = $next;
        if ($delta < 1e-12) {
            break;
        }
    }

    // lambda_max = rata-rata (A·w)_i / w_i
    $lambda = 0.0;
    for ($i = 0; $i < $n; $i++) {
        $aw = 0.0;
        for ($j = 0; $j < $n; $j++) {
            $aw += $matrix[$i][$j] * $w[$j];
        }
        $lambda += $aw / $w[$i];
    }
    $lambda /= max($n, 1);

    // max(0, ..) menghindari CI negatif kecil akibat pembulatan floating point
    $ci = $n > 2 ? max(0.0, ($lambda - $n) / ($n - 1)) : 0.0;
    $ri = REC_AHP_RI[$n] ?? 1.49;
    $cr = $ri > 0 ? $ci / $ri : 0.0;

    $weights = [];
    foreach ($codes as $i => $code) {
        $weights[$code] = $w[$i];
    }

    return [
        'codes'      => $codes,
        'matrix'     => $matrix,
        'weights'    => $weights,
        'lambda_max' => $lambda,
        'ci'         => $ci,
        'ri'         => $ri,
        'cr'         => $cr,
        'consistent' => $cr < 0.1,
        'missing'    => $missing,
    ];
}

/* =====================================================================
 * KOMPONEN 3b — TOPSIS: skor kedekatan ke solusi ideal
 * ===================================================================== */

/**
 * @param array $alternatives [id => [kodeKriteria => nilai]]
 * @param array $criteria     daftar ['code' => .., 'type' => 'benefit'|'cost']
 * @param array $weights      [kodeKriteria => bobot]
 * @return array [id => ['score', 'd_plus', 'd_minus', 'weighted' => [kode => v]]]
 */
function rec_topsis(array $alternatives, array $criteria, array $weights): array
{
    // 1) Normalisasi vektor
    $norm = [];
    foreach ($criteria as $c) {
        $sumSq = 0.0;
        foreach ($alternatives as $vals) {
            $sumSq += pow((float)$vals[$c['code']], 2);
        }
        $norm[$c['code']] = sqrt($sumSq);
    }

    // 2) Matriks ternormalisasi terbobot + solusi ideal positif/negatif
    $weighted = [];
    $idealPos = [];
    $idealNeg = [];
    foreach ($criteria as $c) {
        $code = $c['code'];
        $col = [];
        foreach ($alternatives as $id => $vals) {
            $r = $norm[$code] > 0 ? (float)$vals[$code] / $norm[$code] : 0.0;
            $weighted[$id][$code] = $r * (float)$weights[$code];
            $col[] = $weighted[$id][$code];
        }
        $isCost = ($c['type'] ?? 'benefit') === 'cost';
        $idealPos[$code] = $isCost ? min($col) : max($col);
        $idealNeg[$code] = $isCost ? max($col) : min($col);
    }

    // 3) Jarak ke solusi ideal & skor preferensi
    $result = [];
    foreach ($weighted as $id => $v) {
        $dPlus = 0.0;
        $dMinus = 0.0;
        foreach ($criteria as $c) {
            $code = $c['code'];
            $dPlus += pow($v[$code] - $idealPos[$code], 2);
            $dMinus += pow($v[$code] - $idealNeg[$code], 2);
        }
        $dPlus = sqrt($dPlus);
        $dMinus = sqrt($dMinus);
        $result[$id] = [
            'score'    => ($dPlus + $dMinus) > 0 ? $dMinus / ($dPlus + $dMinus) : 0.0,
            'd_plus'   => $dPlus,
            'd_minus'  => $dMinus,
            'weighted' => $v,
        ];
    }
    return $result;
}

/* =====================================================================
 * KOMPONEN 1 — Level situasi berbasis aturan
 * ===================================================================== */

/**
 * @param array $row         satu baris indikator mingguan
 * @param array $indicators  [kode => ['name','unit','bands' => [['level','min','max'], ...]]]
 * @return array level keseluruhan + rincian per indikator
 */
function rec_level(array $row, array $indicators): array
{
    $details = [];
    $overall = null;

    foreach ($indicators as $code => $ind) {
        $available = array_key_exists($code, $row) && $row[$code] !== null;
        $value = $available ? (float)$row[$code] : null;
        $level = null;
        $nextMin = null;
        $nextLevel = null;

        if ($available) {
            foreach ($ind['bands'] as $band) {
                $max = $band['max'];
                if ($value >= $band['min'] && ($max === null || $value < $max)) {
                    $level = (int)$band['level'];
                }
            }
            if ($level === null) {          // di bawah ambang terendah
                $level = (int)$ind['bands'][0]['level'];
            }
            foreach ($ind['bands'] as $band) {
                if ((int)$band['level'] === $level + 1) {
                    $nextMin = (float)$band['min'];
                    $nextLevel = $level + 1;
                }
            }
            $overall = $overall === null ? $level : max($overall, $level);
        }

        $details[] = [
            'code'       => $code,
            'name'       => $ind['name'],
            'unit'       => $ind['unit'],
            'available'  => $available,
            'estimated'  => $available && !empty($row['estimated'][$code]),
            'value'      => $value,
            'level'      => $level,
            'next_level' => $nextLevel,
            'next_min'   => $nextMin,
        ];
    }

    return ['level' => $overall ?? 1, 'by_indicator' => $details];
}

/* =====================================================================
 * KOMPONEN 2 — Peringatan dini berbasis tren
 * ===================================================================== */

/**
 * @param array $history     baris-baris satu provinsi, terurut menurut week_no
 * @param int   $idx         indeks minggu yang dievaluasi di $history
 * @param array $rules       aturan aktif dari rec_alert_rules, dikunci kode
 * @param array $levelInfo   hasil rec_level() untuk minggu tsb
 * @param float $nationalCfr CFR nasional (%) pada minggu yang sama
 * @return array daftar peringatan ['code','name','severity','message']
 */
function rec_alerts(array $history, int $idx, array $rules, array $levelInfo, float $nationalCfr): array
{
    $row = $history[$idx];
    $alerts = [];
    $push = function ($code, $message) use (&$alerts, $rules) {
        $alerts[] = [
            'code'     => $code,
            'name'     => $rules[$code]['name'],
            'severity' => $rules[$code]['severity'],
            'message'  => $message,
            'rule'     => rec_rule_text($rules[$code]),
        ];
    };

    // Kenaikan kasus beruntun
    if (isset($rules['KENAIKAN_BERUNTUN'])) {
        $r = $rules['KENAIKAN_BERUNTUN'];
        $k = max(1, (int)$r['consecutive_weeks']);
        $ok = $idx - $k + 1 >= 0 && (int)$row['cases_week'] >= (int)$r['min_count'];
        $changes = [];
        for ($j = $idx - $k + 1; $ok && $j <= $idx; $j++) {
            $pc = $history[$j]['pct_change'];
            if ($pc === null || (float)$pc <= (float)$r['threshold_value']) {
                $ok = false;
            } else {
                $changes[] = '+' . rec_fmt($pc, 0) . '%';
            }
        }
        if ($ok) {
            $push('KENAIKAN_BERUNTUN', sprintf(
                'Kasus naik %s minggu berturut-turut (%s); minggu ini %s kasus.',
                $k, implode(', lalu ', $changes), rec_fmt($row['cases_week'], 0)
            ));
        }
    }

    // Lonjakan mingguan
    if (isset($rules['LONJAKAN'])) {
        $r = $rules['LONJAKAN'];
        if ((float)$row['growth_ratio'] >= (float)$r['threshold_value']
            && (int)$row['cases_week'] >= (int)$r['min_count']) {
            $push('LONJAKAN', sprintf(
                'Kasus melonjak dari %s menjadi %s dalam seminggu (rasio %s×).',
                rec_fmt($row['cases_prev_week'], 0), rec_fmt($row['cases_week'], 0), rec_fmt($row['growth_ratio'], 2)
            ));
        }
    }

    // Kematian mingguan meningkat
    if (isset($rules['KEMATIAN_NAIK'])) {
        $r = $rules['KEMATIAN_NAIK'];
        $now = (int)$row['deaths_week'];
        $prev = (int)$row['deaths_prev_week'];
        if ($now >= (int)$r['min_count'] && $now > $prev * (1 + (float)$r['threshold_value'] / 100)) {
            $push('KEMATIAN_NAIK', sprintf(
                'Kematian mingguan naik dari %s menjadi %s.', rec_fmt($prev, 0), rec_fmt($now, 0)
            ));
        }
    }

    // Mendekati ambang level berikutnya (hanya bila level keseluruhan akan naik)
    if (isset($rules['MENDEKATI_AMBANG'])) {
        $r = $rules['MENDEKATI_AMBANG'];
        foreach ($levelInfo['by_indicator'] as $ind) {
            if (!$ind['available'] || $ind['next_min'] === null || $ind['next_min'] <= 0) {
                continue;
            }
            if ($ind['next_level'] <= $levelInfo['level']) {
                continue;
            }
            $ratio = $ind['value'] / $ind['next_min'];
            if ($ratio >= (float)$r['threshold_value'] && $ratio < 1) {
                $push('MENDEKATI_AMBANG', sprintf(
                    '%s %s %s%s — sudah %s%% dari batas Level %s (%s).',
                    $ind['name'], rec_fmt($ind['value'], 2), $ind['unit'], !empty($ind['estimated']) ? ' (estimasi)' : '',
                    rec_fmt($ratio * 100, 0), $ind['next_level'], rec_fmt($ind['next_min'], 0)
                ));
            }
        }
    }

    // CFR jauh di atas rata-rata nasional
    if (isset($rules['CFR_TINGGI']) && $nationalCfr > 0) {
        $r = $rules['CFR_TINGGI'];
        $cfr = (float)$row['cfr_pct'];
        if ((int)$row['total_cases'] >= (int)$r['min_count'] && $cfr > (float)$r['threshold_value'] * $nationalCfr) {
            $push('CFR_TINGGI', sprintf(
                'CFR %s%% dibanding rata-rata nasional %s%% (%s×).',
                rec_fmt($cfr, 2), rec_fmt($nationalCfr, 2), rec_fmt($cfr / $nationalCfr, 2)
            ));
        }
    }

    return $alerts;
}

/**
 * Kalimat aturan peringatan yang mudah dibaca, memakai nilai ambang sebenarnya
 * dari tabel rec_alert_rules (dipakai pada tooltip dan detail peringatan).
 */
function rec_rule_text(array $r): string
{
    $t = (float)$r['threshold_value'];
    $m = (int)$r['min_count'];
    $k = max(1, (int)$r['consecutive_weeks']);
    switch ($r['code']) {
        case 'KENAIKAN_BERUNTUN':
            return sprintf('Kasus mingguan naik lebih dari %s%% selama %d minggu berturut-turut, minimal %s kasus pada minggu berjalan.',
                rec_fmt($t, 0), $k, rec_fmt($m, 0));
        case 'LONJAKAN':
            return sprintf('Kasus minggu ini mencapai %s× kasus minggu lalu atau lebih, minimal %s kasus pada minggu berjalan.',
                rec_fmt($t, 1), rec_fmt($m, 0));
        case 'KEMATIAN_NAIK':
            return sprintf('Kematian mingguan naik lebih dari %s%% dibanding minggu lalu, minimal %s kematian pada minggu berjalan.',
                rec_fmt($t, 0), rec_fmt($m, 0));
        case 'MENDEKATI_AMBANG':
            return sprintf('Indikator level (kasus atau kematian per 100 ribu) sudah mencapai %s%% dari batas bawah level berikutnya.',
                rec_fmt($t * 100, 0));
        case 'CFR_TINGGI':
            return sprintf('CFR kumulatif lebih dari %s× CFR nasional pada minggu yang sama, untuk provinsi dengan minimal %s total kasus.',
                rec_fmt($t, 1), rec_fmt($m, 0));
        default:
            return (string)($r['description'] ?? '');
    }
}

/* =====================================================================
 * PERAKIT — menggabungkan ketiga komponen menjadi satu rekomendasi
 * ===================================================================== */

/**
 * @param array    $rows    seluruh baris covid19_weekly_indicators
 * @param array    $config  levels, thresholds, actions, alert_rules, criteria, pairwise, settings
 * @param int|null $week    minggu yang dievaluasi (null = minggu terakhir)
 * @param array|null $pairwiseOverride matriks simulasi (tidak disimpan)
 */
function rec_build(array $rows, array $config, ?int $week = null, ?array $pairwiseOverride = null): array
{
    // ---------- Normalisasi baris & kelompokkan per provinsi ----------
    // Proporsi kasus baru yang diperkirakan masuk rawat inap RS bila Dinkes belum melaporkan data.
    // Bawaan 0,20 ≈ kasus berat (13,8%) + kritis (6,1%) pada Report of the WHO-China Joint Mission (Feb 2020).
    // 0 = estimasi dimatikan (indikator tampil "belum dilaporkan").
    $hospRate = (float)($config['settings']['hosp_estimate_rate'] ?? 0.2);
    $hospRate = max(0.0, min(1.0, $hospRate));

    $intFields = ['week_no', 'population', 'cases_week', 'deaths_week', 'cases_prev_week',
                  'deaths_prev_week', 'total_cases', 'total_deaths', 'active_cases'];
    $floatFields = ['cases_per_100k', 'deaths_per_100k', 'active_per_100k', 'cfr_pct', 'growth_ratio'];
    $byProvince = [];
    $weeks = [];
    foreach ($rows as $r) {
        foreach ($intFields as $f) {
            $r[$f] = (int)$r[$f];
        }
        foreach ($floatFields as $f) {
            $r[$f] = (float)$r[$f];
        }
        $r['pct_change'] = ($r['pct_change'] === null || $r['pct_change'] === '') ? null : (float)$r['pct_change'];
        // Kolom rawat inap RS bersifat opsional: tidak ada / NULL = belum ada data provinsi-minggu tsb
        foreach (['hosp_week' => 'int', 'hosp_per_100k' => 'float'] as $f => $type) {
            if (array_key_exists($f, $r)) {
                $r[$f] = ($r[$f] === null || $r[$f] === '') ? null : ($type === 'int' ? (int)$r[$f] : (float)$r[$f]);
            }
        }
        // Belum ada laporan rawat inap -> estimasi dari kasus baru (ditandai; data asli selalu diutamakan)
        $r['estimated'] = [];
        if ($hospRate > 0 && (!isset($r['hosp_per_100k']) || $r['hosp_per_100k'] === null)) {
            $r['hosp_week'] = (int)round($r['cases_week'] * $hospRate);
            $r['hosp_per_100k'] = round($r['cases_per_100k'] * $hospRate, 4);
            $r['estimated']['hosp_per_100k'] = true;
        }
        $byProvince[$r['province']][] = $r;
        $weeks[$r['week_no']] = ['week_no' => $r['week_no'], 'week_start' => $r['week_start'], 'week_end' => $r['week_end']];
    }
    ksort($weeks);
    foreach ($byProvince as &$hist) {
        usort($hist, function ($a, $b) { return $a['week_no'] <=> $b['week_no']; });
    }
    unset($hist);

    if (!$weeks) {
        throw new RuntimeException('Tabel covid19_weekly_indicators kosong.');
    }
    $week = $week ?? max(array_keys($weeks));
    if (!isset($weeks[$week])) {
        throw new InvalidArgumentException("Minggu ke-$week tidak ada di data.");
    }
    $weekInfo = $weeks[$week];
    $weekInfo['label'] = rec_week_label($weekInfo);

    // ---------- Konfigurasi ----------
    $settings = $config['settings'];
    $topN = (int)($settings['priority_top_n'] ?? 5);
    $midN = (int)($settings['priority_mid_n'] ?? 12);
    $growthCap = (float)($settings['topsis_growth_cap'] ?? 3);
    $minCasesGrowth = (int)($settings['topsis_min_cases_growth'] ?? 10);
    $minCasesCfr = (int)($settings['topsis_min_cases_cfr'] ?? 50);

    $levels = [];
    foreach ($config['levels'] as $l) {
        $levels[(int)$l['level']] = $l;
    }

    $indicators = [];
    foreach ($config['thresholds'] as $t) {
        $code = $t['indicator_code'];
        $indicators[$code]['name'] = $t['indicator_name'];
        $indicators[$code]['unit'] = $t['unit'];
        $indicators[$code]['source'] = $t['source'];
        $indicators[$code]['bands'][] = [
            'level' => (int)$t['level'],
            'min'   => (float)$t['min_value'],
            'max'   => ($t['max_value'] === null || $t['max_value'] === '') ? null : (float)$t['max_value'],
        ];
    }
    foreach ($indicators as &$ind) {
        usort($ind['bands'], function ($a, $b) { return $a['level'] <=> $b['level']; });
    }
    unset($ind);

    $rules = [];
    foreach ($config['alert_rules'] as $r) {
        if ((int)$r['is_active'] === 1) {
            $rules[$r['code']] = $r;
        }
    }

    $actionsBy = [];
    foreach ($config['actions'] as $a) {
        $actionsBy[$a['category']][(string)$a['ref_code']][] = $a;
    }
    foreach ($actionsBy as &$cat) {
        foreach ($cat as &$list) {
            usort($list, function ($a, $b) { return (int)$a['sort_order'] <=> (int)$b['sort_order']; });
        }
        unset($list);
    }
    unset($cat);

    $criteria = $config['criteria'];
    usort($criteria, function ($a, $b) { return (int)$a['sort_order'] <=> (int)$b['sort_order']; });

    // ---------- AHP ----------
    $pairwise = [];
    foreach ($config['pairwise'] as $p) {
        $pairwise[$p['criterion_a'] . '|' . $p['criterion_b']] = (float)$p['value'];
    }
    $ahpSource = 'database';
    if ($pairwiseOverride !== null) {
        $pairwise = $pairwiseOverride;
        $ahpSource = 'simulasi';
    }
    $ahp = rec_ahp($criteria, $pairwise);

    // ---------- Nilai nasional minggu ini ----------
    $nat = ['cases_week' => 0, 'deaths_week' => 0, 'population' => 0, 'total_cases' => 0, 'total_deaths' => 0];
    $current = [];
    foreach ($byProvince as $prov => $hist) {
        foreach ($hist as $i => $r) {
            if ($r['week_no'] === $week) {
                $current[$prov] = $i;
                foreach ($nat as $k => $_) {
                    $nat[$k] += $r[$k];
                }
            }
        }
    }
    $nationalCfr = $nat['total_cases'] > 0 ? $nat['total_deaths'] / $nat['total_cases'] * 100 : 0.0;

    // Cakupan data tiap indikator level pada minggu ini (mis. rawat inap RS hanya diisi sebagian provinsi)
    $coverage = [];
    $estimatedCount = [];
    foreach ($indicators as $code => $ind) {
        $n = 0;
        $e = 0;
        foreach ($current as $prov => $i) {
            $row = $byProvince[$prov][$i];
            if (array_key_exists($code, $row) && $row[$code] !== null) {
                $n++;
                if (!empty($row['estimated'][$code])) {
                    $e++;
                }
            }
        }
        $coverage[$code] = $n;
        $estimatedCount[$code] = $e;
    }
    $unavailable = [];
    $coverageOut = [];
    foreach ($indicators as $code => $ind) {
        if ($coverage[$code] === 0) {
            $unavailable[] = $ind['name'];
        }
        $coverageOut[] = ['code' => $code, 'name' => $ind['name'], 'available' => $coverage[$code],
                          'estimated' => $estimatedCount[$code], 'total' => count($current)];
    }

    // ---------- Komponen 1 & 2 + nilai kriteria ----------
    $alternatives = [];
    $partial = [];
    foreach ($current as $prov => $i) {
        $row = $byProvince[$prov][$i];
        $levelInfo = rec_level($row, $indicators);
        $alerts = rec_alerts($byProvince[$prov], $i, $rules, $levelInfo, $nationalCfr);

        // Nilai kriteria untuk TOPSIS. Angka dari kasus yang sangat sedikit tidak stabil
        // (mis. 3 kematian dari 11 kasus = CFR 27%), jadi dinetralkan dan dicatat alasannya.
        $vals = [];
        $notes = [];
        foreach ($criteria as $c) {
            $v = (float)$row[$c['field']];
            if ($c['field'] === 'growth_ratio') {
                if ($row['cases_week'] < $minCasesGrowth) {
                    if (abs($v - 1.0) > 1e-9) {
                        $notes[] = sprintf('%s dinetralkan (= 1) karena kasus minggu ini < %d.', $c['name'], $minCasesGrowth);
                    }
                    $v = 1.0;
                } elseif ($v > $growthCap) {
                    $notes[] = sprintf('%s dibatasi %s× (nilai asli %s×).', $c['name'], rec_fmt($growthCap, 1), rec_fmt($v, 2));
                    $v = $growthCap;
                }
            } elseif ($c['field'] === 'cfr_pct' && $row['total_cases'] < $minCasesCfr) {
                if ($row['total_cases'] > 0 && abs($v - $nationalCfr) > 1e-9) {
                    $notes[] = sprintf('%s memakai CFR nasional (%s%%) karena total kasus < %d.',
                        $c['name'], rec_fmt($nationalCfr, 2), $minCasesCfr);
                }
                $v = $row['total_cases'] > 0 ? $nationalCfr : 0.0;
            }
            $vals[$c['code']] = $v;
        }
        $alternatives[$prov] = $vals;
        $partial[$prov] = ['row' => $row, 'level' => $levelInfo, 'alerts' => $alerts, 'notes' => $notes];
    }

    // ---------- Komponen 3: TOPSIS ----------
    $topsis = rec_topsis($alternatives, $criteria, $ahp['weights']);
    $order = array_keys($topsis);
    usort($order, function ($a, $b) use ($topsis, $partial) {
        $cmp = $topsis[$b]['score'] <=> $topsis[$a]['score'];
        if ($cmp !== 0) {
            return $cmp;
        }
        $cmp = $partial[$b]['row']['cases_per_100k'] <=> $partial[$a]['row']['cases_per_100k'];
        return $cmp !== 0 ? $cmp : strcmp($a, $b);
    });

    // Peringkat per kriteria (1 = paling mendesak)
    $criterionRank = [];
    foreach ($criteria as $c) {
        $code = $c['code'];
        $ids = array_keys($alternatives);
        $raw = [];
        foreach ($ids as $id) {
            $raw[$id] = (float)$alternatives[$id][$code];      // nilai yang dipakai TOPSIS
        }
        usort($ids, function ($a, $b) use ($raw, $c) {
            return ($c['type'] ?? 'benefit') === 'cost' ? $raw[$a] <=> $raw[$b] : $raw[$b] <=> $raw[$a];
        });
        foreach ($ids as $pos => $id) {
            $criterionRank[$id][$code] = $pos + 1;
        }
    }

    $total = count($order);
    $provinces = [];
    $summary = [
        'level_counts'         => array_fill_keys(array_keys($levels), 0),
        'priority_counts'      => array_fill_keys(array_keys(REC_PRIORITY_LABELS), 0),
        'alerts_total'         => 0,
        'provinces_with_alerts'=> 0,
        'alerts_by_code'       => array_fill_keys(array_keys($rules), 0),
    ];

    foreach ($order as $pos => $prov) {
        $rank = $pos + 1;
        $row = $partial[$prov]['row'];
        $levelInfo = $partial[$prov]['level'];
        $alerts = $partial[$prov]['alerts'];
        $score = $topsis[$prov]['score'];

        // Kategori prioritas berdasarkan peringkat; wilayah tanpa kasus baru & tanpa kasus aktif = rutin
        $hasActivity = $row['cases_week'] > 0 || $row['active_cases'] > 0;
        if (!$hasActivity || $score <= 0) {
            $tier = 'RUTIN';
        } elseif ($rank <= $topN) {
            $tier = 'UTAMA';
        } elseif ($rank <= $midN) {
            $tier = 'MENENGAH';
        } else {
            $tier = 'RUTIN';
        }

        // Pendorong skor: dua kriteria dengan kontribusi terbobot terbesar
        $contrib = $topsis[$prov]['weighted'];
        arsort($contrib);
        $drivers = [];
        foreach ($contrib as $code => $v) {
            if ($v <= 0 || count($drivers) >= 2) {
                continue;
            }
            foreach ($criteria as $c) {
                if ($c['code'] === $code) {
                    $drivers[] = [
                        'code'  => $code,
                        'name'  => $c['name'],
                        'unit'  => $c['unit'],
                        'value' => round($alternatives[$prov][$code], 4),
                        'rank'  => $criterionRank[$prov][$code],
                    ];
                }
            }
        }

        // Paket tindakan: level -> peringatan -> prioritas (tanpa duplikat)
        $actions = [];
        $seen = [];
        $addActions = function ($category, $ref, $label) use (&$actions, &$seen, $actionsBy) {
            foreach ($actionsBy[$category][(string)$ref] ?? [] as $a) {
                if (isset($seen[$a['action_text']])) {
                    continue;
                }
                $seen[$a['action_text']] = true;
                $actions[] = ['source' => $category, 'ref' => (string)$ref, 'label' => $label, 'text' => $a['action_text']];
            }
        };
        $lvl = $levelInfo['level'];
        $addActions('level', $lvl, $levels[$lvl]['label'] ?? "Level $lvl");
        foreach ($alerts as $al) {
            $addActions('alert', $al['code'], $al['name']);
        }
        $addActions('priority', $tier, REC_PRIORITY_LABELS[$tier]);

        // Ringkasan naratif
        $text = sprintf('Peringkat %d dari %d (%s, skor TOPSIS %s). %s — %s.',
            $rank, $total, REC_PRIORITY_LABELS[$tier], rec_fmt($score, 3),
            $levels[$lvl]['label'] ?? "Level $lvl", $levels[$lvl]['name'] ?? '');
        if ($alerts) {
            $text .= sprintf(' %d peringatan dini aktif: %s.', count($alerts),
                implode(', ', array_unique(array_column($alerts, 'name'))));
        } else {
            $text .= ' Tidak ada peringatan dini aktif.';
        }
        if ($drivers) {
            $parts = [];
            foreach ($drivers as $d) {
                $parts[] = sprintf('%s %s %s (urutan ke-%d dari %d)',
                    rec_lower($d['name']), rec_fmt($d['value'], 2), $d['unit'], $d['rank'], $total);
            }
            $text .= ' Pendorong utama skor: ' . implode(' dan ', $parts) . '.';
        }

        $history = [];
        foreach ($byProvince[$prov] as $h) {
            $history[] = ['week_no' => $h['week_no'], 'cases_per_100k' => round($h['cases_per_100k'], 4)];
        }

        $criteriaValues = [];
        foreach ($criteria as $c) {
            $criteriaValues[$c['code']] = round($alternatives[$prov][$c['code']], 4);
        }

        $provinces[] = [
            'province'        => $prov,
            'island'          => $row['island'],
            'population'      => $row['population'],
            'rank'            => $rank,
            'score'           => round($score, 6),
            'priority'        => ['code' => $tier, 'label' => REC_PRIORITY_LABELS[$tier]],
            'level'           => [
                'level'        => $lvl,
                'label'        => $levels[$lvl]['label'] ?? "Level $lvl",
                'name'         => $levels[$lvl]['name'] ?? '',
                'by_indicator' => $levelInfo['by_indicator'],
            ],
            'alerts'          => $alerts,
            'drivers'         => $drivers,
            'criteria_values' => $criteriaValues,
            'criteria_ranks'  => $criterionRank[$prov],
            'criteria_notes'  => $partial[$prov]['notes'],
            'indicators'      => [
                'cases_week'       => $row['cases_week'],
                'cases_prev_week'  => $row['cases_prev_week'],
                'deaths_week'      => $row['deaths_week'],
                'deaths_prev_week' => $row['deaths_prev_week'],
                'total_cases'      => $row['total_cases'],
                'total_deaths'     => $row['total_deaths'],
                'active_cases'     => $row['active_cases'],
                'cases_per_100k'   => round($row['cases_per_100k'], 4),
                'deaths_per_100k'  => round($row['deaths_per_100k'], 4),
                'active_per_100k'  => round($row['active_per_100k'], 4),
                'hosp_week'        => $row['hosp_week'] ?? null,
                'hosp_per_100k'    => isset($row['hosp_per_100k']) ? round($row['hosp_per_100k'], 4) : null,
                'hosp_estimated'   => !empty($row['estimated']['hosp_per_100k']),
                'cfr_pct'          => round($row['cfr_pct'], 4),
                'growth_ratio'     => round($row['growth_ratio'], 4),
                'pct_change'       => $row['pct_change'],
            ],
            'actions'         => $actions,
            'summary_text'    => $text,
            'history'         => $history,
        ];

        $summary['level_counts'][$lvl] = ($summary['level_counts'][$lvl] ?? 0) + 1;
        $summary['priority_counts'][$tier]++;
        $summary['alerts_total'] += count($alerts);
        $summary['provinces_with_alerts'] += $alerts ? 1 : 0;
        foreach ($alerts as $al) {
            $summary['alerts_by_code'][$al['code']] = ($summary['alerts_by_code'][$al['code']] ?? 0) + 1;
        }
    }

    // ---------- Keluaran ----------
    $criteriaOut = [];
    foreach ($criteria as $c) {
        $criteriaOut[] = [
            'code'        => $c['code'],
            'name'        => $c['name'],
            'field'       => $c['field'],
            'type'        => $c['type'],
            'unit'        => $c['unit'],
            'description' => $c['description'] ?? '',
            'weight'      => round($ahp['weights'][$c['code']], 6),
        ];
    }

    $indicatorOut = [];
    foreach ($indicators as $code => $ind) {
        $indicatorOut[] = [
            'code'      => $code,
            'name'      => $ind['name'],
            'unit'      => $ind['unit'],
            'source'    => $ind['source'],
            'available' => $coverage[$code] > 0,
            'coverage'  => $coverage[$code],
            'estimated' => $estimatedCount[$code],
            'bands'     => $ind['bands'],
        ];
    }

    $rulesOut = [];
    foreach ($config['alert_rules'] as $r) {
        $rulesOut[] = [
            'code'        => $r['code'],
            'name'        => $r['name'],
            'severity'    => $r['severity'],
            'is_active'   => (int)$r['is_active'] === 1,
            'description' => $r['description'],
            'rule_text'   => rec_rule_text($r),
        ];
    }

    $weekList = [];
    foreach ($weeks as $wk) {
        $wk['label'] = rec_week_label($wk);
        $weekList[] = $wk;
    }

    return [
        'meta' => [
            'week'                   => $weekInfo,
            'weeks'                  => $weekList,
            'ahp_source'             => $ahpSource,
            'unavailable_indicators' => $unavailable,
            'indicator_coverage'     => $coverageOut,
            'national'               => [
                'cases_week'     => $nat['cases_week'],
                'deaths_week'    => $nat['deaths_week'],
                'cases_per_100k' => $nat['population'] > 0 ? round($nat['cases_week'] / $nat['population'] * 1e5, 4) : 0,
                'cfr_pct'        => round($nationalCfr, 4),
            ],
            'settings'               => [
                'priority_top_n'          => $topN,
                'priority_mid_n'          => $midN,
                'topsis_growth_cap'       => $growthCap,
                'topsis_min_cases_growth' => $minCasesGrowth,
                'topsis_min_cases_cfr'    => $minCasesCfr,
                'hosp_estimate_rate'      => $hospRate,
            ],
        ],
        'levels'     => array_values($levels),
        'indicators' => $indicatorOut,
        'alert_rules'=> $rulesOut,
        'ahp'        => [
            'criteria'   => $criteriaOut,
            'matrix'     => $ahp['matrix'],
            'lambda_max' => round($ahp['lambda_max'], 6),
            'ci'         => round($ahp['ci'], 6),
            'ri'         => $ahp['ri'],
            'cr'         => round($ahp['cr'], 6),
            'consistent' => $ahp['consistent'],
            'missing'    => $ahp['missing'],
        ],
        'summary'    => $summary,
        'provinces'  => $provinces,
    ];
}

/** Label minggu, mis. "Minggu 17 · 24–30 Jun 2020" */
function rec_week_label(array $wk): string
{
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $s = strtotime($wk['week_start']);
    $e = strtotime($wk['week_end']);
    $sm = (int)date('n', $s);
    $em = (int)date('n', $e);
    $range = $sm === $em
        ? date('j', $s) . '–' . date('j', $e) . ' ' . $bulan[$em]
        : date('j', $s) . ' ' . $bulan[$sm] . ' – ' . date('j', $e) . ' ' . $bulan[$em];
    return 'Minggu ' . $wk['week_no'] . ' · ' . $range . ' ' . date('Y', $e);
}

/**
 * Ubah parameter simulasi "2,3,2,2,1,0.5" (segitiga atas, urut sort_order kriteria)
 * menjadi peta pairwise. Melempar InvalidArgumentException bila tidak valid.
 */
function rec_parse_pairwise(string $param, array $criteria): array
{
    usort($criteria, function ($a, $b) { return (int)$a['sort_order'] <=> (int)$b['sort_order']; });
    $codes = array_column($criteria, 'code');
    $n = count($codes);
    $values = array_map('trim', explode(',', $param));
    $expected = $n * ($n - 1) / 2;
    if (count($values) !== (int)$expected) {
        throw new InvalidArgumentException("Parameter pw harus berisi $expected nilai.");
    }
    $map = [];
    $k = 0;
    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            $raw = $values[$k++];
            if (!is_numeric($raw)) {
                throw new InvalidArgumentException("Nilai pw '$raw' bukan angka.");
            }
            $v = (float)$raw;
            if ($v < 1 / 9 - 1e-6 || $v > 9 + 1e-6) {
                throw new InvalidArgumentException('Nilai pw harus di rentang 1/9 sampai 9 (skala Saaty).');
            }
            $map[$codes[$i] . '|' . $codes[$j]] = $v;
        }
    }
    return $map;
}
