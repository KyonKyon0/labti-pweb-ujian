<?php
// Koneksi MySQL (mysqli) — mendukung 2 server DB dari config/db_local.php
if (session_status() === PHP_SESSION_NONE) session_start();

$DB_PROFILES = [];
if (file_exists(__DIR__ . '/db_local.php')) require_once __DIR__ . '/db_local.php';
if (empty($DB_PROFILES)) {
    $DB_PROFILES = ['default' => ['label' => 'Lokal', 'host' => '127.0.0.1', 'port' => 3306, 'name' => 'kampustrack', 'user' => 'root', 'pass' => '']];
}

function connect_db(string $key, array $profiles): array
{
    if (!isset($profiles[$key])) return [null, 'Server database tidak ditemukan.'];
    $cfg = $profiles[$key];
    if (empty($cfg['host']) || str_starts_with($cfg['host'], 'GANTI_')) {
        return [null, 'Database "' . $cfg['label'] . '" belum dikonfigurasi.'];
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @mysqli_connect($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], (int) ($cfg['port'] ?? 3306));
    if (!$conn) return [null, 'Koneksi gagal: ' . mysqli_connect_error()];
    mysqli_set_charset($conn, 'utf8mb4');
    return [$conn, ''];
}

$activeProfile = $_SESSION['db_profile'] ?? array_key_first($DB_PROFILES);
if (!isset($DB_PROFILES[$activeProfile])) $activeProfile = array_key_first($DB_PROFILES);

$conn = null;
if (empty($SKIP_AUTO_CONNECT)) {
    [$conn, $err] = connect_db($activeProfile, $DB_PROFILES);
    if (!$conn) die(htmlspecialchars($err, ENT_QUOTES, 'UTF-8'));
}
