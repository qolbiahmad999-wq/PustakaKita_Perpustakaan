<?php
/** Profil satu peminjam: riwayat pinjam, sanksi, dan form memberi sanksi. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $koneksi->prepare("SELECT * FROM pengguna WHERE id = ? AND peran = 'peminjam'");
$stmt->bind_param('i', $id);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u) {
    set_flash('error', 'Peminjam tidak ditemukan.');
    redirect('pages/pengawas/peminjam.php');
}

$stmt = $koneksi->prepare(
    'SELECT p.*, b.judul FROM peminjaman p JOIN buku b ON b.id = p.buku_id
     WHERE p.pengguna_id = ? ORDER BY p.tgl_ajuan DESC LIMIT 50'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$pinjaman = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $koneksi->prepare(
    'SELECT s.*, pembuat.nama AS pembuat, pencabut.nama AS pencabut
     FROM sanksi s
     LEFT JOIN pengguna pembuat ON pembuat.id = s.dibuat_oleh
     LEFT JOIN pengguna pencabut ON pencabut.id = s.dicabut_oleh
     WHERE s.pengguna_id = ? ORDER BY s.mulai DESC'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$sanksi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$sekarang = date('Y-m-d H:i:s');
$aktif    = array_values(array_filter($sanksi, fn($s) => $s['dicabut_pada'] === null && $s['berakhir'] > $sekarang));
$riwayat  = array_values(array_filter($sanksi, fn($s) => !in_array($s, $aktif, true)));
$terlambat = jumlah_terlambat($id);
$bawa      = count(array_filter($pinjaman, fn($p) => $p['status'] === 'dipinjam'));

$judul_halaman = $u['nama'];
$menu          = 'peminjam';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1><?= e($u['nama']) ?></h1>
    <p><a href="<?= url('pages/pengawas/peminjam.php') ?>">Semua peminjam</a></p>
</header>

<div class="profil-ringkas">
    <dl class="rincian rincian-lurus">
        <div><dt>Nomor anggota</dt><dd><?= e($u['kode_anggota']) ?></dd></div>
        <div><dt>Username</dt><dd>@<?= e($u['username']) ?></dd></div>
        <div><dt>Telepon</dt><dd><?= e($u['telepon'] ?: '-') ?></dd></div>
        <div><dt>Email</dt><dd><?= e($u['email'] ?: '-') ?></dd></div>
        <div><dt>Bergabung</dt><dd><?= e(tanggal_indo($u['created_at'])) ?></dd></div>
        <div><dt>Sedang dibawa</dt><dd><?= $bawa ?> buku<?= $terlambat ? ', ' . $terlambat . ' terlambat' : '' ?></dd></div>
    </dl>
</div>

<section class="blok-staf" aria-labelledby="h-sanksi">
    <h2 id="h-sanksi">Sanksi</h2>

    <?php if ($aktif): ?>
        <?php foreach ($aktif as $s): ?>
            <div class="sanksi-baris">
                <div>
                    <span class="stempel stempel-kecil"><?= $s['jenis'] === 'terlambat' ? 'Terlambat' : 'Pelanggaran' ?></span>
                    <p><strong><?= e($s['alasan']) ?></strong></p>
                    <p class="redup">
                        Sejak <?= e(tanggal_waktu_indo($s['mulai'])) ?>, berakhir <?= e(tanggal_waktu_indo($s['berakhir'])) ?>.
                        Dibuat oleh <?= e($s['pembuat'] ?: 'sistem') ?>.
                    </p>
                </div>
                <div class="sanksi-aksi">
                    <details class="lipat">
                        <summary class="tombol tombol-garis tombol-kecil">Ubah lama</summary>
                        <form method="post" action="<?= url('pages/pengawas/sanksi_aksi.php') ?>" class="form-susun">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <input type="hidden" name="balik" value="detail">
                            <label>Berlaku berapa hari lagi (dari sekarang)
                                <input type="number" name="durasi" min="1" max="365" value="7" required>
                            </label>
                            <button type="submit" class="tombol tombol-utama tombol-kecil">Simpan</button>
                        </form>
                    </details>
                    <details class="lipat">
                        <summary class="tombol tombol-garis tombol-kecil">Cabut</summary>
                        <form method="post" action="<?= url('pages/pengawas/sanksi_aksi.php') ?>" class="form-susun">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="cabut"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <input type="hidden" name="balik" value="detail">
                            <p>Sanksi dihentikan sekarang dan hak pinjam dipulihkan.</p>
                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">Ya, cabut sanksi</button>
                        </form>
                    </details>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="kosong-kecil">Tidak ada sanksi yang sedang berlaku.</p>
    <?php endif; ?>

    <details class="lipat lipat-form">
        <summary class="tombol tombol-label">Beri sanksi baru</summary>
        <form method="post" action="<?= url('pages/pengawas/sanksi_aksi.php') ?>" class="form-susun kertas">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="beri">
            <input type="hidden" name="pengguna_id" value="<?= (int) $u['id'] ?>">
            <input type="hidden" name="balik" value="detail">
            <label>Pelanggaran
                <input type="text" name="alasan" maxlength="255" required placeholder="Contoh: buku dikembalikan dalam keadaan rusak">
            </label>
            <label>Lama sanksi (hari)
                <input type="number" name="durasi" min="1" max="365" value="7" required>
            </label>
            <button type="submit" class="tombol tombol-utama">Berikan sanksi</button>
        </form>
    </details>
</section>

<section class="blok-staf" aria-labelledby="h-pinjam">
    <h2 id="h-pinjam">Riwayat peminjaman</h2>
    <?php if (!$pinjaman): ?>
        <p class="kosong-kecil">Belum pernah mengajukan buku.</p>
    <?php else: ?>
        <div class="tabel-gulung">
            <table class="tabel">
                <thead><tr><th>Buku</th><th>Diajukan</th><th>Batas kembali</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($pinjaman as $p): ?>
                    <tr>
                        <td data-label="Buku"><?= e($p['judul']) ?></td>
                        <td data-label="Diajukan"><?= e(tanggal_indo($p['tgl_ajuan'])) ?></td>
                        <td data-label="Batas kembali"><?= $p['tgl_jatuh_tempo'] ? e(tanggal_indo($p['tgl_jatuh_tempo'])) : '-' ?></td>
                        <td data-label="Status"><?= label_status($p) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($riwayat): ?>
<section class="blok-staf" aria-labelledby="h-riwayat-sanksi">
    <h2 id="h-riwayat-sanksi">Riwayat sanksi</h2>
    <div class="tabel-gulung">
        <table class="tabel">
            <thead><tr><th>Alasan</th><th>Masa berlaku</th><th>Akhir</th></tr></thead>
            <tbody>
            <?php foreach ($riwayat as $s): ?>
                <tr>
                    <td data-label="Alasan"><?= e($s['alasan']) ?></td>
                    <td data-label="Masa berlaku"><?= e(tanggal_indo($s['mulai'])) ?> – <?= e(tanggal_indo($s['berakhir'])) ?></td>
                    <td data-label="Akhir"><?= $s['dicabut_pada'] ? 'Dicabut ' . e(tanggal_indo($s['dicabut_pada'])) . ' oleh ' . e($s['pencabut'] ?: 'sistem') : 'Selesai' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
