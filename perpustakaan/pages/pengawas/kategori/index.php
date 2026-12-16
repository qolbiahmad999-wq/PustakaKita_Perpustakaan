<?php
/** Kelola rak (kategori). Warna rak tampil sebagai punggung buku di katalog. */
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();

$daftar = $koneksi->query(
    'SELECT k.*, COUNT(b.id) AS jumlah FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
     GROUP BY k.id ORDER BY k.nama_kategori'
)->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Rak & kategori';
$menu          = 'kategori';
require __DIR__ . '/../../../includes/staf_atas.php';
?>
<header class="kepala-staf kepala-aksi">
    <div>
        <h1>Rak & kategori</h1>
        <p>Setiap kategori tampil sebagai punggung buku di rak katalog. Pilih warnanya agar mudah dikenali.</p>
    </div>
    <a class="tombol tombol-label" href="<?= url('pages/pengawas/kategori/tambah.php') ?>">Tambah rak</a>
</header>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Belum ada rak. Tambahkan rak pertama.</p></div>
<?php else: ?>
    <div class="tabel-gulung">
        <table class="tabel">
            <thead><tr><th>Rak</th><th>Keterangan</th><th>Jumlah buku</th><th><span class="sr-saja">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $k): ?>
                <tr>
                    <td data-label="Rak"><span class="contoh-warna warna-<?= e($k['warna']) ?>"></span> <a href="<?= url('index.php?kategori=' . (int) $k['id']) ?>#hasil"><?= e($k['nama_kategori']) ?></a></td>
                    <td data-label="Keterangan"><?= e($k['keterangan'] ?: '-') ?></td>
                    <td data-label="Jumlah buku"><?= (int) $k['jumlah'] ?></td>
                    <td data-label="Aksi" class="kolom-aksi">
                        <a class="tombol tombol-garis tombol-kecil" href="<?= url('pages/pengawas/kategori/edit.php?id=' . (int) $k['id']) ?>">Ubah</a>
                        <details class="lipat">
                            <summary class="tombol tombol-garis tombol-kecil">Hapus</summary>
                            <form method="post" action="<?= url('pages/pengawas/kategori/hapus.php') ?>" class="form-susun">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                                <p>Hapus rak "<?= e($k['nama_kategori']) ?>"?</p>
                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">Ya, hapus</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/staf_bawah.php'; ?>
