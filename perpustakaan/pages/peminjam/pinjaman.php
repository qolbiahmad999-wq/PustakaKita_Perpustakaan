<?php
/** Pinjaman saya: permintaan, buku yang dibawa pulang, dan riwayat. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_login(['peminjam']);

$stmt = $koneksi->prepare(
    'SELECT p.*, b.judul, b.penulis, b.sampul, k.warna
     FROM peminjaman p
     JOIN buku b ON b.id = p.buku_id
     JOIN kategori k ON k.id = b.kategori_id
     WHERE p.pengguna_id = ? ORDER BY p.tgl_ajuan DESC'
);
$stmt->bind_param('i', $pengguna['id']);
$stmt->execute();
$semua = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$menunggu = array_filter($semua, fn($p) => $p['status'] === 'menunggu');
$dipinjam = array_filter($semua, fn($p) => $p['status'] === 'dipinjam');
$riwayat  = array_filter($semua, fn($p) => in_array($p['status'], ['dikembalikan', 'ditolak', 'dibatalkan'], true));

// Urutkan yang dipinjam: batas paling dekat dulu
usort($dipinjam, fn($a, $b) => strcmp($a['tgl_jatuh_tempo'], $b['tgl_jatuh_tempo']));

$sanksi = sanksi_aktif((int) $pengguna['id']);
$maks   = pengaturan('maks_pinjam_aktif', 3);

$judul_halaman = 'Pinjaman saya';
$menu          = 'pinjaman';
require __DIR__ . '/../../includes/header.php';
?>
<header class="kepala-halaman">
    <h1>Pinjaman saya</h1>
    <p>Kamu bisa meminjam sampai <?= $maks ?> buku sekaligus (termasuk yang masih menunggu persetujuan).</p>
</header>

<?php if ($sanksi): ?>
    <section class="sanksi-banner" aria-label="Sanksi aktif">
        <span class="stempel">Dibekukan</span>
        <div>
            <h2>Hak pinjam sedang dibekukan</h2>
            <p><?= e($sanksi['alasan']) ?>.</p>
            <p>Kamu bisa mengajukan buku lagi mulai <strong><?= e(tanggal_waktu_indo($sanksi['berakhir'])) ?></strong>.</p>
        </div>
    </section>
<?php endif; ?>

<section aria-labelledby="h-dipinjam" class="blok">
    <h2 id="h-dipinjam">Sedang dipinjam</h2>
    <?php if (!$dipinjam): ?>
        <p class="kosong-kecil">Belum ada buku yang sedang kamu bawa. <a href="<?= url('index.php') ?>">Cari buku</a></p>
    <?php else: ?>
        <ul class="daftar-slip">
            <?php foreach ($dipinjam as $p):
                $sisa = sisa_hari($p['tgl_jatuh_tempo']);
                $telat = $sisa < 0;
            ?>
                <li class="slip<?= $telat ? ' slip-telat' : '' ?>">
                    <a href="<?= url('buku.php?id=' . (int) $p['buku_id']) ?>" class="slip-sampul"><?= sampul_html($p, 'sampul-kecil') ?></a>
                    <div class="slip-judul">
                        <h3><a href="<?= url('buku.php?id=' . (int) $p['buku_id']) ?>"><?= e($p['judul']) ?></a></h3>
                        <p><?= e($p['penulis']) ?></p>
                        <p class="redup">Dipinjam <?= e(tanggal_indo($p['tgl_pinjam'])) ?> selama <?= (int) $p['lama_hari'] ?> hari</p>
                    </div>
                    <div class="slip-tanggal">
                        <span class="slip-label">Kembalikan sebelum</span>
                        <span class="slip-hari"><?= e(tanggal_indo($p['tgl_jatuh_tempo'])) ?></span>
                        <?php if ($telat): ?>
                            <span class="stempel stempel-kecil">Terlambat <?= abs($sisa) ?> hari</span>
                        <?php else: ?>
                            <span class="slip-sisa"><?= e(teks_sisa($sisa)) ?></span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if (array_filter($dipinjam, fn($p) => $p['tgl_jatuh_tempo'] < date('Y-m-d'))): ?>
            <p class="catatan">Buku yang terlambat harus segera diserahkan ke pengawas. Selama belum kembali, kamu tidak bisa meminjam buku lain.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section aria-labelledby="h-menunggu" class="blok">
    <h2 id="h-menunggu">Menunggu persetujuan</h2>
    <?php if (!$menunggu): ?>
        <p class="kosong-kecil">Tidak ada permintaan yang menunggu.</p>
    <?php else: ?>
        <ul class="daftar-antri">
            <?php foreach ($menunggu as $p): ?>
                <li>
                    <div>
                        <a href="<?= url('buku.php?id=' . (int) $p['buku_id']) ?>"><?= e($p['judul']) ?></a>
                        <span class="redup">diajukan <?= e(tanggal_waktu_indo($p['tgl_ajuan'])) ?></span>
                    </div>
                    <form method="post" action="<?= url('pages/peminjam/batal.php') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="tombol tombol-garis tombol-kecil">Batalkan</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section aria-labelledby="h-riwayat" class="blok">
    <h2 id="h-riwayat">Riwayat</h2>
    <?php if (!$riwayat): ?>
        <p class="kosong-kecil">Riwayat peminjaman akan muncul di sini.</p>
    <?php else: ?>
        <div class="tabel-gulung">
            <table class="tabel">
                <thead><tr><th>Buku</th><th>Status</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $p): ?>
                    <tr>
                        <td data-label="Buku"><a href="<?= url('buku.php?id=' . (int) $p['buku_id']) ?>"><?= e($p['judul']) ?></a></td>
                        <td data-label="Status"><?= label_status($p) ?></td>
                        <td data-label="Keterangan">
                            <?php if ($p['status'] === 'dikembalikan'): ?>
                                Dipinjam <?= e(tanggal_indo($p['tgl_pinjam'])) ?>, kembali <?= e(tanggal_indo($p['tgl_kembali'])) ?>
                                <?= $p['tgl_kembali'] > $p['tgl_jatuh_tempo'] ? '<span class="redup">(lewat batas)</span>' : '' ?>
                            <?php elseif ($p['status'] === 'ditolak'): ?>
                                <?= e($p['alasan_tolak'] ?: 'Tidak ada catatan dari pengawas.') ?>
                            <?php else: ?>
                                Diajukan <?= e(tanggal_indo($p['tgl_ajuan'])) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
