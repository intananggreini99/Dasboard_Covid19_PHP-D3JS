<?php
/**
 * Koneksi database bersama untuk semua endpoint.
 *
 * Nilai koneksi dibaca dari environment variable (diisi oleh docker-compose.yml).
 * Bila variabel tidak ada, dipakai default XAMPP: localhost, root, tanpa password.
 */

$host = getenv('DB_HOST') ?: 'localhost';
$port = (int)(getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USER') ?: 'root';           // user default XAMPP
$pass = getenv('DB_PASSWORD');
$pass = ($pass === false) ? '' : $pass;          // password default XAMPP kosong
$db   = getenv('DB_NAME') ?: 'db_covid19';      // nama database

// Endpoint memeriksa hasil query dengan if (!$result). Sejak PHP 8.1 mysqli melempar
// exception secara default, jadi mode pelaporan dikembalikan ke gaya nilai-balik.
mysqli_report(MYSQLI_REPORT_OFF);

// "@" menahan warning bawaan; kegagalan ditangani di bawah dan dikirim sebagai JSON
$conn = @new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode([
        'error'   => 'Koneksi database gagal',
        'message' => $conn->connect_error,
    ]));
}

$conn->set_charset("utf8mb4");
?>
