<?php
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();

$daftar_kategori = $koneksi->query('SELECT id, nama_kategori, warna FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);
$errors = [];
$buku   = ['judul' => '', 'penulis' => '', 'kategori_id' => (int) ($_GET['kategori'] ?? 0), 'penerbit' => '',
           'tahun_terbit' => '', 'isbn' => '', 'deskripsi' => '', 'stok' => 1, 'sampul' => null];

// CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    require __DIR__ . '/_validasi.php'; // menghasilkan $data dan $errors

    $sampul = null;
    if (!$errors) {
        $sampul = upload_gambar($_FILES['sampul'] ?? ['error' => UPLOAD_ERR_NO_FILE], $error_upload);
        if ($error_upload) {
            $errors[] = $error_upload;
        }
    }
    if (!$errors) {
        $stmt = $koneksi->prepare(
            'INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun_terbit, isbn, deskripsi, stok, sampul)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('isssissis', $data['kategori_id'], $data['judul'], $data['penulis'], $data['penerbit'],
            $data['tahun_terbit'], $data['isbn'], $data['deskripsi'], $data['stok'], $sampul);
        $stmt->execute();
        catat('buku_ditambah', 'Menambah buku "' . $data['judul'] . '"');
        set_flash('sukses', 'Buku "' . $data['judul'] . '" ditambahkan ke katalog.');
        redirect('pages/pengawas/buku/index.php');
    }
    $buku = array_merge($buku, $_POST);
}

$judul_halaman = 'Tambah buku';
$menu          = 'buku';
$teks_tombol   = 'Simpan buku';
require __DIR__ . '/../../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Tambah buku</h1>
    <p>Buku langsung tampil di katalog setelah disimpan.</p>
</header>
<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../../../includes/staf_bawah.php'; ?>
