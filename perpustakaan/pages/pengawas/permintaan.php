<?php
/** Antrian permintaan pinjam. Pengawas menyetujui (sambil menentukan batas pengembalian) atau menolak. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$daftar = $koneksi->query(
    "SELECT p.id, p.pengguna_id, p.tgl_ajuan, u.nama, u.kode_anggota, b.judul, b.stok
     FROM peminjaman p JOIN pengguna u ON u.id = p.pengguna_id JOIN buku b ON b.id = p.buku_id
     WHERE p.status = 'menunggu' ORDER BY p.tgl_ajuan ASC"
)->fetch_all(MYSQLI_ASSOC);

// Cek tiap peminjam: apakah saat ini boleh dipinjami? (untuk peringatan)
foreach ($daftar as &$d) {
    $d['hambatan'] = alasan_tidak_boleh_pinjam((int) $d['pengguna_id'], false);
}
unset($d);

$lama_default = pengaturan('lama_pinjam_default', 7);
$lama_maks    = pengaturan('lama_pinjam_maks', 30);

$judul_halaman = 'Permintaan pinjam';
$menu          = 'permintaan';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Permintaan pinjam</h1>
    <p>Setujui untuk menyerahkan buku, lalu tentukan batas pengembaliannya. Stok baru berkurang saat disetujui.</p>
</header>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Tidak ada permintaan yang menunggu.</p></div>
<?php else: ?>
    <ul class="antrian">
        <?php foreach ($daftar as $d): ?>
            <li class="antrian-item">
                <div class="antrian-info">
                    <h2><?= e($d['judul']) ?></h2>
                    <p>
                        Diajukan oleh <a href="<?= url('pages/pengawas/peminjam_detail.php?id=' . (int) $d['pengguna_id']) ?>"><?= e($d['nama']) ?></a>
                        (<?= e($d['kode_anggota']) ?>) pada <?= e(tanggal_waktu_indo($d['tgl_ajuan'])) ?>.
                    </p>
                    <p class="redup">Stok tersisa: <?= (int) $d['stok'] ?></p>
                    <?php if ($d['hambatan']): ?>
                        <p class="pesan pesan-error"><?= e($d['hambatan']) ?> Permintaan ini sebaiknya ditolak.</p>
                    <?php elseif ($d['stok'] < 1): ?>
                        <p class="pesan pesan-error">Stok habis, belum bisa disetujui.</p>
                    <?php endif; ?>
                </div>

                <div class="antrian-aksi">
                    <form method="post" action="<?= url('pages/pengawas/permintaan_proses.php') ?>" class="baris-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <input type="hidden" name="aksi" value="setuju">
                        <label>Batas pengembalian (hari)
                            <input type="number" name="lama_hari" value="<?= $lama_default ?>" min="1" max="<?= $lama_maks ?>" required>
                        </label>
                        <button type="submit" class="tombol tombol-utama" <?= ($d['hambatan'] || $d['stok'] < 1) ? 'disabled' : '' ?>>Setujui</button>
                    </form>

                    <details class="lipat">
                        <summary class="tombol tombol-garis">Tolak</summary>
                        <form method="post" action="<?= url('pages/pengawas/permintaan_proses.php') ?>" class="form-susun">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <input type="hidden" name="aksi" value="tolak">
                            <label>Alasan penolakan (dilihat peminjam)
                                <input type="text" name="alasan" maxlength="255" placeholder="Contoh: buku sedang dalam perbaikan">
                            </label>
                            <button type="submit" class="tombol tombol-bahaya">Tolak permintaan</button>
                        </form>
                    </details>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
