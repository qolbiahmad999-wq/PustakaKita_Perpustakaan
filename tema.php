<?php
/** Menyimpan pilihan tema (terang/gelap/otomatis) ke cookie lalu kembali ke halaman asal. */
require_once __DIR__ . '/config/koneksi.php';
wajib_post('index.php');

$mode = $_POST['mode'] ?? 'otomatis';
$opsi = ['path' => BASE_URL, 'samesite' => 'Lax'];
if ($mode === 'terang' || $mode === 'gelap') {
    setcookie('tema', $mode, $opsi + ['expires' => time() + 31536000]);
} else {
    setcookie('tema', '', $opsi + ['expires' => time() - 3600]);
}

// Hanya boleh kembali ke alamat di dalam aplikasi ini (cegah open redirect):
// harus diawali BASE_URL, bukan "//host" (protocol-relative), tanpa backslash atau baris baru.
$balik = (string) ($_POST['balik'] ?? '');
$aman  = strpos($balik, BASE_URL) === 0
      && substr($balik, 0, 2) !== '//'
      && strpbrk($balik, "\r\n\\") === false;
if (!$aman) {
    $balik = BASE_URL . 'index.php';
}
header('Location: ' . $balik);
exit;
