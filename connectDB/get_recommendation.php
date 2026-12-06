<?php
/**
 * Endpoint Sistem Rekomendasi
 * ------------------------------------------------------------------
 * GET connectDB/get_recommendation.php
 *   ?week=17          (opsional) minggu yang dievaluasi; default = minggu terakhir
 *   ?pw=2,3,2,2,1,0.5 (opsional) simulasi matriks AHP — nilai segitiga atas
 *                     (C1-C2, C1-C3, C1-C4, C2-C3, C2-C4, C3-C4); tidak disimpan ke database
 *
 * Membaca data dari tabel covid19_weekly_indicators dan konfigurasi rec_* lalu
 * menjalankan recommendation_engine.php.
 */

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require 'connect.php';
require 'recommendation_engine.php';

/** Jalankan SELECT dan kembalikan semua baris sebagai array asosiatif */
function rec_fetch_all($conn, string $sql): array
{
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException('SQL error: ' . $conn->error);
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function rec_fail(int $status, string $error, string $message): void
{
    http_response_code($status);
    echo json_encode(['error' => $error, 'message' => $message], JSON_UNESCAPED_UNICODE);
}

try {
    $rows = rec_fetch_all($conn, "
        SELECT province, island, week_no, week_start, week_end, population,
               cases_week, deaths_week, cases_prev_week, deaths_prev_week,
               total_cases, total_deaths, active_cases,
               cases_per_100k, deaths_per_100k, active_per_100k,
               cfr_pct, growth_ratio, pct_change
        FROM covid19_weekly_indicators
        ORDER BY province, week_no
    ");

    $config = [
        'levels'      => rec_fetch_all($conn, "SELECT `level`, `label`, `name`, `description` FROM rec_levels ORDER BY `level`"),
        'thresholds'  => rec_fetch_all($conn, "SELECT `indicator_code`, `indicator_name`, `unit`, `level`, `min_value`, `max_value`, `source`
                                               FROM rec_level_thresholds ORDER BY `id`"),
        'actions'     => rec_fetch_all($conn, "SELECT `category`, `ref_code`, `sort_order`, `action_text`
                                               FROM rec_actions ORDER BY `category`, `ref_code`, `sort_order`"),
        'alert_rules' => rec_fetch_all($conn, "SELECT `code`, `name`, `severity`, `threshold_value`, `min_count`,
                                                      `consecutive_weeks`, `is_active`, `description`
                                               FROM rec_alert_rules"),
        'criteria'    => rec_fetch_all($conn, "SELECT `code`, `name`, `field`, `type`, `unit`, `sort_order`, `description`
                                               FROM rec_ahp_criteria ORDER BY `sort_order`"),
        'pairwise'    => rec_fetch_all($conn, "SELECT `criterion_a`, `criterion_b`, `value` FROM rec_ahp_pairwise"),
        'settings'    => [],
    ];
    foreach (rec_fetch_all($conn, "SELECT `setting_key`, `setting_value` FROM rec_settings") as $s) {
        $config['settings'][$s['setting_key']] = $s['setting_value'];
    }
} catch (Throwable $e) {
    rec_fail(500, 'Database error',
        $e->getMessage() . ' — pastikan database/03_rekomendasi_setup.sql sudah di-import.');
    $conn->close();
    exit;
}

try {
    $week = null;
    if (isset($_GET['week']) && $_GET['week'] !== '') {
        if (!ctype_digit((string)$_GET['week'])) {
            throw new InvalidArgumentException('Parameter week harus bilangan bulat positif.');
        }
        $week = (int)$_GET['week'];
    }

    $override = null;
    if (isset($_GET['pw']) && $_GET['pw'] !== '') {
        $override = rec_parse_pairwise((string)$_GET['pw'], $config['criteria']);
    }

    $json = json_encode(rec_build($rows, $config, $week, $override), JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('Gagal mengubah hasil ke JSON: ' . json_last_error_msg());
    }
    echo $json;
} catch (InvalidArgumentException $e) {
    rec_fail(400, 'Parameter tidak valid', $e->getMessage());
} catch (Throwable $e) {
    rec_fail(500, 'Gagal menyusun rekomendasi', $e->getMessage());
}

$conn->close();
