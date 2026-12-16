<?php
/**
 * Koneksi database (mysqli), session, BASE_URL, dan pengecekan keterlambatan.
 * Sesuaikan nilai di bawah dengan pengaturan MySQL di XAMPP/Laragon.
 */
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_perpustakaan';

// Mode exception: error query bisa ditangkap dengan try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $koneksi->set_charset('utf8mb4');
    $koneksi->query("SET time_zone = '+08:00'"); // samakan dengan zona waktu PHP (WITA)
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()) .
        '<br>Pastikan MySQL berjalan dan database.sql sudah diimpor.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Zona waktu WITA (Kalimantan Timur). Ubah ke 'Asia/Jakarta' untuk WIB,
// lalu ubah juga '+08:00' di atas menjadi '+07:00'.
date_default_timezone_set('Asia/Makassar');

/*
 * BASE_URL dihitung otomatis dari lokasi folder proyek terhadap DOCUMENT_ROOT,
 * jadi link tetap benar walaupun nama folder proyek diganti.
 */
$folder_proyek = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$document_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
if ($document_root !== '' && stripos($folder_proyek, $document_root) === 0) {
    $base_url = rtrim(substr($folder_proyek, strlen($document_root)), '/') . '/';
} else {
    $base_url = '/perpustakaan/'; // cadangan: isi manual jika deteksi otomatis gagal
}
define('BASE_URL', $base_url);

require_once __DIR__ . '/../includes/fungsi.php';

// Setiap halaman dibuka, buku yang lewat batas waktu langsung ditandai & disanksi.
perbarui_keterlambatan();
