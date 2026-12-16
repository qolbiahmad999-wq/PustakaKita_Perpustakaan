<?php
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $koneksi->prepare('SELECT * FROM kategori WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$kat = $stmt->get_result()->fetch_assoc();
if (!$kat) {
    set_flash('error', 'Rak tidak ditemukan.');
    redirect('pages/pengawas/kategori/index.php');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    require __DIR__ . '/_validasi.php';
    if (!$errors) {
        $stmt = $koneksi->prepare('UPDATE kategori SET nama_kategori = ?, keterangan = ?, warna = ? WHERE id = ?');
        $stmt->bind_param('sssi', $data['nama_kategori'], $data['keterangan'], $data['warna'], $id);
        $stmt->execute();
        catat('kategori_diubah', 'Mengubah rak "' . $data['nama_kategori'] . '"');
        set_flash('sukses', 'Rak "' . $data['nama_kategori'] . '" diperbarui.');
        redirect('pages/pengawas/kategori/index.php');
    }
    $kat = array_merge($kat, $_POST);
}

$judul_halaman = 'Ubah rak';
$menu          = 'kategori';
$teks_tombol   = 'Simpan perubahan';
require __DIR__ . '/../../../includes/staf_atas.php';
?>
<header class="kepala-staf"><h1>Ubah rak</h1></header>
<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../../../includes/staf_bawah.php'; ?>
