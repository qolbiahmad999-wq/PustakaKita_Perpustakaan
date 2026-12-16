<?php
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();
wajib_post('pages/pengawas/kategori/index.php');

$id = (int) ($_POST['id'] ?? 0);
$stmt = $koneksi->prepare('SELECT nama_kategori FROM kategori WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$kat = $stmt->get_result()->fetch_assoc();

if (!$kat) {
    set_flash('error', 'Rak tidak ditemukan.');
} else {
    try {
        $stmt = $koneksi->prepare('DELETE FROM kategori WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        catat('kategori_dihapus', 'Menghapus rak "' . $kat['nama_kategori'] . '"');
        set_flash('sukses', 'Rak "' . $kat['nama_kategori'] . '" dihapus.');
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Rak "' . $kat['nama_kategori'] . '" masih berisi buku. Pindahkan atau hapus bukunya terlebih dahulu.');
    }
}
redirect('pages/pengawas/kategori/index.php');
