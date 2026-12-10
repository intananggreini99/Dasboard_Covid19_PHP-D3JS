<?php
/**
 * Fungsi murni untuk data rawat inap RS (tidak mengakses database, mudah diuji).
 * ------------------------------------------------------------------
 * Format masukan = template_rawat_inap_rs.csv:
 *   tanggal,provinsi,pasien_masuk_rawat_inap
 *   2020-03-01,Aceh,3
 * - pasien_masuk_rawat_inap = jumlah pasien COVID-19 BARU yang masuk rawat inap RS
 *   pada tanggal itu (bukan jumlah pasien yang sedang dirawat).
 * - Sel kosong = belum dilaporkan (diabaikan, bukan 0).
 * - Pemisah koma atau titik koma (Excel berbahasa Indonesia menyimpan CSV dengan ";").
 * - Tanggal YYYY-MM-DD atau DD/MM/YYYY (format Excel berbahasa Indonesia).
 *
 * Aturan validasi sama dengan sel notebook Covid19.ipynb. Satu minggu dihitung
 * hanya bila ketujuh harinya terisi, agar angka mingguan tidak tampak lebih kecil.
 * Kompatibel PHP 7.4+.
 */

const RI_COLUMNS = ['tanggal', 'provinsi', 'pasien_masuk_rawat_inap'];
const RI_MAX_ERRORS = 20;

/** Kunci pencocokan nama provinsi: huruf kecil, spasi ganda dirapikan */
function ri_key(string $name): string
{
    $name = preg_replace('/\s+/u', ' ', trim($name));
    return function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
}

/** Ubah teks tanggal menjadi 'Y-m-d', atau null bila tidak valid */
function ri_parse_date(string $text): ?string
{
    $text = trim($text);
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $m)) {
        [$y, $mo, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $text, $m)) {
        [$d, $mo, $y] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } else {
        return null;
    }
    return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
}

/**
 * Baca dan validasi isi CSV.
 *
 * @param string $content   isi file CSV
 * @param array  $provinces daftar nama provinsi resmi (sesuai covid19_weekly_indicators)
 * @param string $minDate   tanggal pertama periode data (Y-m-d)
 * @param string $maxDate   tanggal terakhir periode data (Y-m-d)
 * @return array ['values' => [[tanggal, provinsi, nilai], ...], 'errors' => [...], 'warnings' => [...],
 *                'rows_read' => n, 'rows_filled' => n, 'rows_empty' => n]
 */
function ri_parse_csv(string $content, array $provinces, string $minDate, string $maxDate): array
{
    $out = ['values' => [], 'errors' => [], 'warnings' => [], 'rows_read' => 0, 'rows_filled' => 0, 'rows_empty' => 0];
    $errorCount = 0;
    $addError = function (string $msg) use (&$out, &$errorCount) {
        $errorCount++;
        if (count($out['errors']) < RI_MAX_ERRORS) {
            $out['errors'][] = $msg;
        }
    };

    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);          // BOM dari Excel
    $lines = preg_split('/\r\n|\r|\n/', $content);
    while ($lines && trim(end($lines)) === '') {
        array_pop($lines);
    }
    if (!$lines || trim($lines[0]) === '') {
        $out['errors'][] = 'File kosong.';
        return $out;
    }

    // Pemisah ditebak dari baris judul
    $sep = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
    $header = array_map(function ($h) { return ri_key(trim($h, " \t\"")); }, str_getcsv($lines[0], $sep, '"', ''));
    $idx = [];
    foreach (RI_COLUMNS as $col) {
        $pos = array_search($col, $header, true);
        if ($pos === false) {
            $out['errors'][] = "Kolom wajib '$col' tidak ditemukan. Baris pertama harus: " . implode(',', RI_COLUMNS) . '.';
        }
        $idx[$col] = $pos;
    }
    if ($out['errors']) {
        return $out;
    }

    $canonical = [];
    foreach ($provinces as $p) {
        $canonical[ri_key($p)] = $p;
    }

    $seen = [];
    $outOfRange = 0;
    $unknown = [];
    for ($i = 1, $n = count($lines); $i < $n; $i++) {
        $lineNo = $i + 1;
        if (trim($lines[$i]) === '') {
            continue;
        }
        $out['rows_read']++;
        $cells = str_getcsv($lines[$i], $sep, '"', '');
        $rawValue = trim((string)($cells[$idx['pasien_masuk_rawat_inap']] ?? ''));
        if ($rawValue === '') {
            $out['rows_empty']++;                                   // belum dilaporkan
            continue;
        }

        $rawDate = (string)($cells[$idx['tanggal']] ?? '');
        $rawProv = (string)($cells[$idx['provinsi']] ?? '');
        $date = ri_parse_date($rawDate);
        $prov = $canonical[ri_key($rawProv)] ?? null;
        $ok = true;

        if ($date === null) {
            $addError("Baris $lineNo: tanggal '" . trim($rawDate) . "' tidak valid (pakai YYYY-MM-DD atau DD/MM/YYYY).");
            $ok = false;
        }
        if ($prov === null) {
            $unknown[trim($rawProv)] = true;
            $addError("Baris $lineNo: nama provinsi '" . trim($rawProv) . "' tidak dikenal.");
            $ok = false;
        }
        // Bilangan bulat >= 0; "12.0" / "12,0" dari Excel tetap diterima
        $num = str_replace(',', '.', $rawValue);
        if (!is_numeric($num) || (float)$num < 0 || floor((float)$num) != (float)$num) {
            $addError("Baris $lineNo: nilai '$rawValue' harus bilangan bulat >= 0.");
            $ok = false;
        }
        if (!$ok) {
            continue;
        }

        $key = $date . '|' . $prov;
        if (isset($seen[$key])) {
            $addError("Baris $lineNo: baris ganda untuk $prov tanggal $date (pertama di baris {$seen[$key]}).");
            continue;
        }
        $seen[$key] = $lineNo;

        if ($date < $minDate || $date > $maxDate) {
            $outOfRange++;
            continue;                                               // di luar periode data, tidak dipakai
        }
        $out['values'][] = [$date, $prov, (int)$num];
        $out['rows_filled']++;
    }

    if ($errorCount > count($out['errors'])) {
        $out['errors'][] = sprintf('… dan %d kesalahan lain.', $errorCount - count($out['errors']));
    }
    if ($outOfRange) {
        $out['warnings'][] = sprintf('%d baris di luar periode data (%s s.d. %s) diabaikan.', $outOfRange, $minDate, $maxDate);
    }
    return $out;
}

/**
 * Agregasi harian -> mingguan. Hanya minggu dengan 7 hari terisi yang dihitung.
 *
 * @param array $daily    [provinsi => [tanggal => nilai]]
 * @param array $weekRows baris covid19_weekly_indicators: province, week_no, week_start, week_end, population
 * @return array ['updates' => [[province, week_no, hosp_week, hosp_per_100k], ...], 'partial_weeks' => n]
 */
function ri_weekly(array $daily, array $weekRows): array
{
    $updates = [];
    $partial = 0;
    foreach ($weekRows as $w) {
        $prov = $w['province'];
        if (empty($daily[$prov])) {
            continue;
        }
        $sum = 0;
        $filled = 0;
        $start = new DateTimeImmutable($w['week_start']);
        $end = new DateTimeImmutable($w['week_end']);
        $days = 0;
        for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
            $days++;
            $key = $d->format('Y-m-d');
            if (array_key_exists($key, $daily[$prov])) {
                $sum += (int)$daily[$prov][$key];
                $filled++;
            }
        }
        if ($filled === $days && $days > 0) {
            $pop = (int)$w['population'];
            $updates[] = [$prov, (int)$w['week_no'], $sum, $pop > 0 ? round($sum / $pop * 1e5, 4) : null];
        } elseif ($filled > 0) {
            $partial++;
        }
    }
    return ['updates' => $updates, 'partial_weeks' => $partial];
}
