<?php
/**
 * Endpoint Data Rawat Inap RS (diisi Dinas Kesehatan)
 * ------------------------------------------------------------------
 * GET  ?action=status     cakupan data per provinsi + izin unggah (JSON)
 * GET  ?action=template   unduh CSV tanggal × provinsi, berisi data yang sudah tersimpan
 * POST action=upload      unggah CSV (field "berkas"); data harian disimpan lalu indikator mingguan dihitung ulang
 * POST action=recompute   hitung ulang hosp_week / hosp_per_100k dari data harian tersimpan
 * POST action=reset       hapus semua data rawat inap (wajib konfirmasi=HAPUS)
 *
 * Data harian disimpan di tabel rawat_inap_harian (dibuat otomatis bila belum ada), sehingga
 * laporan bisa diunggah bertahap (mis. per provinsi). Kolom hosp_week dan hosp_per_100k di
 * covid19_weekly_indicators selalu dihitung ulang dari seluruh data harian:
 * satu minggu dihitung hanya bila ketujuh harinya terisi.
 *
 * Izin menulis: bila environment variable UPLOAD_TOKEN diisi, setiap POST wajib membawa token
 * yang sama. Bila kosong, POST hanya diterima dari komputer server itu sendiri (localhost).
 */

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

require 'connect.php';
require 'rawat_inap_lib.php';

const RI_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `rawat_inap_harian` (
  `tanggal`      DATE        NOT NULL,
  `province`     VARCHAR(64) NOT NULL,
  `pasien_masuk` INT         NOT NULL,
  `updated_at`   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`province`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const RI_MAX_BYTES = 2 * 1024 * 1024;

class RiHttpError extends RuntimeException
{
    public $status;
    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function ri_json(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
}

/** Jalankan query; lempar exception bila gagal (connect.php mematikan exception mysqli) */
function ri_query(mysqli $conn, string $sql)
{
    $res = $conn->query($sql);
    if ($res === false) {
        throw new RuntimeException('SQL error: ' . $conn->error);
    }
    return $res;
}

function ri_all(mysqli $conn, string $sql): array
{
    $res = ri_query($conn, $sql);
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    return $rows;
}

/** Pastikan tabel harian dan kolom rawat inap ada (database lama tetap bisa dipakai) */
function ri_ensure_schema(mysqli $conn): void
{
    ri_query($conn, RI_TABLE_SQL);
    $cols = array_column(ri_all($conn, "SHOW COLUMNS FROM `covid19_weekly_indicators`"), 'Field');
    if (!in_array('hosp_week', $cols, true)) {
        ri_query($conn, "ALTER TABLE `covid19_weekly_indicators` ADD COLUMN `hosp_week` INT DEFAULT NULL");
    }
    if (!in_array('hosp_per_100k', $cols, true)) {
        ri_query($conn, "ALTER TABLE `covid19_weekly_indicators` ADD COLUMN `hosp_per_100k` DECIMAL(12,4) DEFAULT NULL");
    }
}

function ri_week_rows(mysqli $conn): array
{
    $rows = ri_all($conn, "SELECT `province`, `week_no`, `week_start`, `week_end`, `population`, `hosp_week`
                           FROM `covid19_weekly_indicators` ORDER BY `province`, `week_no`");
    if (!$rows) {
        throw new RuntimeException('Tabel covid19_weekly_indicators kosong — import database/03_rekomendasi_setup.sql dahulu.');
    }
    return $rows;
}

function ri_period(array $weekRows): array
{
    return [min(array_column($weekRows, 'week_start')), max(array_column($weekRows, 'week_end'))];
}

function ri_auth_state(): array
{
    $token = getenv('UPLOAD_TOKEN');
    $token = $token === false ? '' : trim($token);
    if ($token !== '') {
        return ['allowed' => true, 'token_required' => true, 'reason' => ''];
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $local = in_array($ip, ['127.0.0.1', '::1'], true);
    return [
        'allowed'        => $local,
        'token_required' => false,
        'reason'         => $local ? '' : 'Unggah hanya diizinkan dari komputer server. Untuk Docker atau akses jaringan, '
                                         . 'isi UPLOAD_TOKEN di file .env lalu jalankan ulang container.',
    ];
}

function ri_require_write_access(): void
{
    $auth = ri_auth_state();
    if (!$auth['allowed']) {
        throw new RiHttpError(403, $auth['reason']);
    }
    if ($auth['token_required']) {
        $sent = (string)($_POST['token'] ?? '');
        if (!hash_equals(trim((string)getenv('UPLOAD_TOKEN')), $sent)) {
            throw new RiHttpError(403, 'Token unggah salah.');
        }
    }
}

/** Hitung ulang hosp_week / hosp_per_100k dari seluruh data harian */
function ri_recompute(mysqli $conn, array $weekRows): array
{
    $daily = [];
    foreach (ri_all($conn, "SELECT `province`, `tanggal`, `pasien_masuk` FROM `rawat_inap_harian`") as $r) {
        $daily[$r['province']][$r['tanggal']] = (int)$r['pasien_masuk'];
    }
    $result = ri_weekly($daily, $weekRows);

    ri_query($conn, "UPDATE `covid19_weekly_indicators` SET `hosp_week` = NULL, `hosp_per_100k` = NULL");
    $stmt = $conn->prepare("UPDATE `covid19_weekly_indicators` SET `hosp_week` = ?, `hosp_per_100k` = ?
                            WHERE `province` = ? AND `week_no` = ?");
    if (!$stmt) {
        throw new RuntimeException('SQL error: ' . $conn->error);
    }
    foreach ($result['updates'] as [$prov, $week, $sum, $per100k]) {
        $stmt->bind_param('idsi', $sum, $per100k, $prov, $week);
        if (!$stmt->execute()) {
            throw new RuntimeException('SQL error: ' . $stmt->error);
        }
    }
    $stmt->close();

    $provinces = array_unique(array_column($result['updates'], 0));
    $lastWeek = max(array_column($weekRows, 'week_no'));
    $lastCovered = count(array_filter($result['updates'], function ($u) use ($lastWeek) { return $u[1] == $lastWeek; }));
    return [
        'weeks_filled'        => count($result['updates']),
        'weeks_total'         => count($weekRows),
        'provinces_covered'   => count($provinces),
        'partial_weeks'       => $result['partial_weeks'],
        'last_week'           => (int)$lastWeek,
        'last_week_provinces' => $lastCovered,
    ];
}

function ri_status(mysqli $conn): array
{
    $weekRows = ri_week_rows($conn);
    [$minDate, $maxDate] = ri_period($weekRows);
    $days = [];
    foreach (ri_all($conn, "SELECT `province`, COUNT(*) AS n, MAX(`tanggal`) AS last_date
                            FROM `rawat_inap_harian` GROUP BY `province`") as $r) {
        $days[$r['province']] = ['n' => (int)$r['n'], 'last' => $r['last_date']];
    }
    $byProv = [];
    foreach ($weekRows as $w) {
        $p = $w['province'];
        if (!isset($byProv[$p])) {
            $byProv[$p] = ['province' => $p, 'weeks_total' => 0, 'weeks_filled' => 0,
                           'days_filled' => $days[$p]['n'] ?? 0, 'last_date' => $days[$p]['last'] ?? null];
        }
        $byProv[$p]['weeks_total']++;
        if ($w['hosp_week'] !== null) {
            $byProv[$p]['weeks_filled']++;
        }
    }
    return [
        'period'    => ['start' => $minDate, 'end' => $maxDate],
        'summary'   => [
            'weeks_filled'      => array_sum(array_column($byProv, 'weeks_filled')),
            'weeks_total'       => count($weekRows),
            'provinces_covered' => count(array_filter($byProv, function ($p) { return $p['weeks_filled'] > 0; })),
            'provinces_total'   => count($byProv),
            'days_stored'       => array_sum(array_column($byProv, 'days_filled')),
        ],
        'provinces' => array_values($byProv),
        'upload'    => ri_auth_state(),
    ];
}

function ri_send_template(mysqli $conn): void
{
    $weekRows = ri_week_rows($conn);
    [$minDate, $maxDate] = ri_period($weekRows);
    $provinces = array_values(array_unique(array_column($weekRows, 'province')));
    sort($provinces);
    $stored = [];
    foreach (ri_all($conn, "SELECT `province`, `tanggal`, `pasien_masuk` FROM `rawat_inap_harian`") as $r) {
        $stored[$r['tanggal'] . '|' . $r['province']] = $r['pasien_masuk'];
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rawat_inap_rs.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, RI_COLUMNS, ',', '"', '');
    $end = new DateTimeImmutable($maxDate);
    for ($d = new DateTimeImmutable($minDate); $d <= $end; $d = $d->modify('+1 day')) {
        $date = $d->format('Y-m-d');
        foreach ($provinces as $p) {
            fputcsv($out, [$date, $p, $stored["$date|$p"] ?? ''], ',', '"', '');
        }
    }
    fclose($out);
}

function ri_upload(mysqli $conn): array
{
    $f = $_FILES['berkas'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RiHttpError(400, 'Pilih file CSV terlebih dahulu.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RiHttpError(400, 'File gagal diunggah (kode ' . (int)$f['error'] . ').');
    }
    if ($f['size'] > RI_MAX_BYTES) {
        throw new RiHttpError(400, 'File terlalu besar (maksimal 2 MB).');
    }
    $content = file_get_contents($f['tmp_name']);
    if ($content === false) {
        throw new RiHttpError(400, 'File tidak bisa dibaca.');
    }

    $weekRows = ri_week_rows($conn);
    [$minDate, $maxDate] = ri_period($weekRows);
    $provinces = array_values(array_unique(array_column($weekRows, 'province')));
    $parsed = ri_parse_csv($content, $provinces, $minDate, $maxDate);

    $base = [
        'rows_read'   => $parsed['rows_read'],
        'rows_filled' => $parsed['rows_filled'],
        'rows_empty'  => $parsed['rows_empty'],
        'warnings'    => $parsed['warnings'],
    ];
    if ($parsed['errors']) {
        // Seluruh file ditolak agar database tidak terisi sebagian
        return ['ok' => false, 'message' => 'File ditolak; tidak ada data yang disimpan. Perbaiki kesalahan berikut lalu unggah ulang.',
                'errors' => $parsed['errors']] + $base;
    }
    if (!$parsed['values']) {
        return ['ok' => false, 'message' => 'Tidak ada nilai yang terisi di kolom pasien_masuk_rawat_inap.', 'errors' => []] + $base;
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO `rawat_inap_harian` (`tanggal`, `province`, `pasien_masuk`) VALUES (?, ?, ?)
                                ON DUPLICATE KEY UPDATE `pasien_masuk` = VALUES(`pasien_masuk`)");
        if (!$stmt) {
            throw new RuntimeException('SQL error: ' . $conn->error);
        }
        foreach ($parsed['values'] as [$date, $prov, $value]) {
            $stmt->bind_param('ssi', $date, $prov, $value);
            if (!$stmt->execute()) {
                throw new RuntimeException('SQL error: ' . $stmt->error);
            }
        }
        $stmt->close();
        $weekly = ri_recompute($conn, $weekRows);
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    return ['ok' => true, 'message' => sprintf('%d nilai harian tersimpan.', count($parsed['values'])),
            'errors' => [], 'weekly' => $weekly] + $base;
}

// ---------------------------------------------------------------------------
try {
    ri_ensure_schema($conn);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $method === 'POST' ? (string)($_POST['action'] ?? '') : (string)($_GET['action'] ?? 'status');

    if ($method === 'GET' && $action === 'status') {
        ri_json(200, ri_status($conn));
    } elseif ($method === 'GET' && $action === 'template') {
        ri_send_template($conn);
    } elseif ($method === 'POST' && $action === 'upload') {
        ri_require_write_access();
        $res = ri_upload($conn);
        ri_json($res['ok'] ? 200 : 422, $res);
    } elseif ($method === 'POST' && $action === 'recompute') {
        ri_require_write_access();
        $conn->begin_transaction();
        $weekly = ri_recompute($conn, ri_week_rows($conn));
        $conn->commit();
        ri_json(200, ['ok' => true, 'message' => 'Indikator mingguan dihitung ulang dari data harian tersimpan.', 'weekly' => $weekly]);
    } elseif ($method === 'POST' && $action === 'reset') {
        ri_require_write_access();
        if (($_POST['konfirmasi'] ?? '') !== 'HAPUS') {
            throw new RiHttpError(400, 'Ketik HAPUS untuk mengonfirmasi penghapusan.');
        }
        $conn->begin_transaction();
        ri_query($conn, "DELETE FROM `rawat_inap_harian`");
        ri_query($conn, "UPDATE `covid19_weekly_indicators` SET `hosp_week` = NULL, `hosp_per_100k` = NULL");
        $conn->commit();
        ri_json(200, ['ok' => true, 'message' => 'Semua data rawat inap RS dihapus.']);
    } else {
        throw new RiHttpError(400, 'Aksi tidak dikenal.');
    }
} catch (RiHttpError $e) {
    ri_json($e->status, ['ok' => false, 'message' => $e->getMessage(), 'errors' => []]);
} catch (Throwable $e) {
    ri_json(500, ['ok' => false, 'message' => 'Gagal memproses data rawat inap: ' . $e->getMessage(), 'errors' => []]);
}

$conn->close();
