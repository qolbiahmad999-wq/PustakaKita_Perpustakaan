<?php
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();
wajib_post('pages/pengawas/buku/index.php');

$id = (int) ($_POST['id'] ?? 0);
$stmt = $koneksi->prepare('SELECT judul, sampul FROM buku WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();

if (!$buku) {
    set_flash('error', 'Buku tidak ditemukan.');
} else {
    try {
        $stmt = $koneksi->prepare('DELETE FROM buku WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        hapus_gambar($buku['sampul']);
        catat('buku_dihapus', 'Menghapus buku "' . $buku['judul'] . '"');
        set_flash('sukses', 'Buku "' . $buku['judul'] . '" dihapus.');
    } catch (mysqli_sql_exception $e) {
        // Foreign key RESTRICT: buku yang punya riwayat peminjaman tidak boleh hilang
        set_flash('error', '"' . $buku['judul'] . '" punya riwayat peminjaman sehingga tidak bisa dihapus. Ubah stoknya menjadi 0 agar tidak bisa dipinjam.');
    }
}
redirect('pages/pengawas/buku/index.php');
