<?php
/** Halaman detail satu buku + tombol ajukan peminjaman. */
require_once __DIR__ . '/config/koneksi.php';

$id   = (int) ($_GET['id'] ?? 0);
$stmt = $koneksi->prepare(
    'SELECT b.*, k.nama_kategori, k.warna FROM buku b JOIN kategori k ON k.id = b.kategori_id WHERE b.id = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();

if (!$buku) {
    http_response_code(404);
    set_flash('error', 'Buku tidak ditemukan.');
    redirect('index.php');
}

$pengguna  = pengguna_sekarang();
$hambatan  = null;   // alasan peminjam belum boleh meminjam
$sudah_ada = null;   // pinjaman/permintaan aktif untuk buku ini

if ($pengguna && $pengguna['peran'] === 'peminjam') {
    $stmt = $koneksi->prepare(
        "SELECT * FROM peminjaman WHERE pengguna_id = ? AND buku_id = ? AND status IN ('menunggu','dipinjam') LIMIT 1"
    );
    $stmt->bind_param('ii', $pengguna['id'], $id);
    $stmt->execute();
    $sudah_ada = $stmt->get_result()->fetch_assoc() ?: null;
    if (!$sudah_ada) {
        $hambatan = alasan_tidak_boleh_pinjam((int) $pengguna['id']);
    }
}

$judul_halaman = $buku['judul'];
$menu          = 'katalog';
require __DIR__ . '/includes/header.php';
?>
<nav class="remah" aria-label="Posisi halaman">
    <a href="<?= url('index.php') ?>">Katalog</a>
    <a href="<?= url('index.php?kategori=' . (int) $buku['kategori_id']) ?>#hasil"><?= e($buku['nama_kategori']) ?></a>
</nav>

<article class="detail">
    <div class="detail-sampul">
        <?= sampul_html($buku, 'sampul-besar') ?>
    </div>

    <div class="detail-isi">
        <h1><?= e($buku['judul']) ?></h1>
        <p class="detail-penulis">oleh <?= e($buku['penulis']) ?></p>

        <p class="detail-sinopsis">
            <?= $buku['deskripsi'] ? nl2br(e($buku['deskripsi'])) : '<span class="redup">Belum ada sinopsis untuk buku ini.</span>' ?>
        </p>

        <dl class="rincian">
            <div><dt>Rak</dt><dd><?= e($buku['nama_kategori']) ?></dd></div>
            <?php if ($buku['penerbit']): ?><div><dt>Penerbit</dt><dd><?= e($buku['penerbit']) ?></dd></div><?php endif; ?>
            <?php if ($buku['tahun_terbit']): ?><div><dt>Tahun terbit</dt><dd><?= (int) $buku['tahun_terbit'] ?></dd></div><?php endif; ?>
            <?php if ($buku['isbn']): ?><div><dt>ISBN</dt><dd><?= e($buku['isbn']) ?></dd></div><?php endif; ?>
        </dl>

        <div class="pinjam-kotak">
            <p class="pinjam-stok <?= $buku['stok'] > 0 ? 'ada' : 'habis' ?>">
                <?= $buku['stok'] > 0 ? (int) $buku['stok'] . ' eksemplar tersedia di rak' : 'Semua eksemplar sedang dipinjam' ?>
            </p>

            <?php if (!$pengguna): ?>
                <p>Masuk dengan akun peminjam untuk mengajukan buku ini.</p>
                <a class="tombol tombol-utama" href="<?= url('auth/login.php') ?>">Masuk untuk meminjam</a>

            <?php elseif ($pengguna['peran'] !== 'peminjam'): ?>
                <p>Anda masuk sebagai <?= e(strtolower(nama_peran($pengguna['peran']))) ?>. Hanya akun peminjam yang bisa mengajukan buku.</p>
                <a class="tombol tombol-garis" href="<?= url('pages/pengawas/buku/edit.php?id=' . (int) $buku['id']) ?>">Ubah data buku</a>

            <?php elseif ($sudah_ada): ?>
                <p class="pesan pesan-info">
                    <?= $sudah_ada['status'] === 'menunggu'
                        ? 'Permintaan Anda sedang menunggu persetujuan pengawas.'
                        : 'Buku ini sedang Anda pinjam, batas pengembalian ' . e(tanggal_indo($sudah_ada['tgl_jatuh_tempo'])) . '.' ?>
                </p>
                <a class="tombol tombol-garis" href="<?= url('pages/peminjam/pinjaman.php') ?>">Lihat pinjaman saya</a>

            <?php elseif ($hambatan): ?>
                <p class="pesan pesan-error"><?= e($hambatan) ?></p>

            <?php elseif ($buku['stok'] < 1): ?>
                <p>Coba lagi nanti setelah ada eksemplar yang dikembalikan.</p>

            <?php else: ?>
                <form method="post" action="<?= url('pages/peminjam/ajukan.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="buku_id" value="<?= (int) $buku['id'] ?>">
                    <button type="submit" class="tombol tombol-label">Ajukan peminjaman</button>
                </form>
                <p class="catatan">Pengawas akan meninjau permintaanmu dan menentukan batas pengembalian saat menyetujui.</p>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
