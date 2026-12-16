<?php
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();

$errors = [];
$kat    = ['nama_kategori' => '', 'keterangan' => '', 'warna' => 'petrol'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    require __DIR__ . '/_validasi.php';
    if (!$errors) {
        $stmt = $koneksi->prepare('INSERT INTO kategori (nama_kategori, keterangan, warna) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $data['nama_kategori'], $data['keterangan'], $data['warna']);
        $stmt->execute();
        catat('kategori_ditambah', 'Menambah rak "' . $data['nama_kategori'] . '"');
        set_flash('sukses', 'Rak "' . $data['nama_kategori'] . '" ditambahkan.');
        redirect('pages/pengawas/kategori/index.php');
    }
    $kat = array_merge($kat, $_POST);
}

$judul_halaman = 'Tambah rak';
$menu          = 'kategori';
$teks_tombol   = 'Simpan rak';
require __DIR__ . '/../../../includes/staf_atas.php';
?>
<header class="kepala-staf"><h1>Tambah rak</h1></header>
<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../../../includes/staf_bawah.php'; ?>
