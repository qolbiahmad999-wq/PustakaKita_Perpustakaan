<?php
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $koneksi->prepare('SELECT * FROM buku WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();
if (!$buku) {
    set_flash('error', 'Buku tidak ditemukan.');
    redirect('pages/pengawas/buku/index.php');
}

$daftar_kategori = $koneksi->query('SELECT id, nama_kategori, warna FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);
$errors = [];

// UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    require __DIR__ . '/_validasi.php';

    $sampul_baru = null;
    if (!$errors) {
        $sampul_baru = upload_gambar($_FILES['sampul'] ?? ['error' => UPLOAD_ERR_NO_FILE], $error_upload);
        if ($error_upload) {
            $errors[] = $error_upload;
        }
    }
    if (!$errors) {
        $sampul = $buku['sampul'];
        if ($sampul_baru) {
            $sampul = $sampul_baru;
        } elseif (!empty($_POST['hapus_sampul'])) {
            $sampul = null;
        }
        $stmt = $koneksi->prepare(
            'UPDATE buku SET kategori_id = ?, judul = ?, penulis = ?, penerbit = ?, tahun_terbit = ?, isbn = ?,
                    deskripsi = ?, stok = ?, sampul = ? WHERE id = ?'
        );
        $stmt->bind_param('isssissisi', $data['kategori_id'], $data['judul'], $data['penulis'], $data['penerbit'],
            $data['tahun_terbit'], $data['isbn'], $data['deskripsi'], $data['stok'], $sampul, $id);
        $stmt->execute();

        if ($sampul !== $buku['sampul']) {
            hapus_gambar($buku['sampul']); // file lama tidak terpakai lagi
        }
        catat('buku_diubah', 'Mengubah data buku "' . $data['judul'] . '"');
        set_flash('sukses', 'Perubahan "' . $data['judul'] . '" disimpan.');
        redirect('pages/pengawas/buku/index.php');
    }
    $buku = array_merge($buku, $_POST, ['sampul' => $buku['sampul']]);
}

$judul_halaman = 'Ubah buku';
$menu          = 'buku';
$teks_tombol   = 'Simpan perubahan';
require __DIR__ . '/../../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Ubah buku</h1>
    <p>Ganti foto sampul, sinopsis, atau stok buku ini.</p>
</header>
<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../../../includes/staf_bawah.php'; ?>
