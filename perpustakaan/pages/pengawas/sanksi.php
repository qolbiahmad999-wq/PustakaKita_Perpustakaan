<?php
/** Daftar sanksi: yang sedang berlaku dan riwayatnya. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$tampil   = ($_GET['tampil'] ?? 'aktif') === 'riwayat' ? 'riwayat' : 'aktif';
$halaman  = halaman_sekarang();
$sekarang = date('Y-m-d H:i:s');

$kondisi = $tampil === 'aktif'
    ? 's.dicabut_pada IS NULL AND s.berakhir > ?'
    : '(s.dicabut_pada IS NOT NULL OR s.berakhir <= ?)';

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM sanksi s WHERE $kondisi");
$stmt->bind_param('s', $sekarang);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_row()[0];

$stmt = $koneksi->prepare(
    "SELECT s.*, u.nama, u.kode_anggota, pembuat.nama AS pembuat
     FROM sanksi s
     JOIN pengguna u ON u.id = s.pengguna_id
     LEFT JOIN pengguna pembuat ON pembuat.id = s.dibuat_oleh
     WHERE $kondisi
     ORDER BY " . ($tampil === 'aktif' ? 's.berakhir ASC' : 's.mulai DESC') . ' LIMIT ? OFFSET ?'
);
$batas  = PER_HALAMAN_STAF;
$offset = ($halaman - 1) * PER_HALAMAN_STAF;
$stmt->bind_param('sii', $sekarang, $batas, $offset);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Sanksi';
$menu          = 'sanksi';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Sanksi</h1>
    <p>Peminjam yang disanksi tidak bisa mengajukan buku sampai masa sanksi berakhir. Untuk memberi sanksi baru, buka profil peminjam.</p>
</header>

<nav class="tab" aria-label="Filter sanksi">
    <a href="<?= url('pages/pengawas/sanksi.php?tampil=aktif') ?>" <?= $tampil === 'aktif' ? 'class="aktif" aria-current="page"' : '' ?>>Sedang berlaku</a>
    <a href="<?= url('pages/pengawas/sanksi.php?tampil=riwayat') ?>" <?= $tampil === 'riwayat' ? 'class="aktif" aria-current="page"' : '' ?>>Riwayat</a>
</nav>

<?php if (!$daftar): ?>
    <div class="kosong"><p><?= $tampil === 'aktif' ? 'Tidak ada sanksi yang sedang berlaku.' : 'Belum ada riwayat sanksi.' ?></p></div>
<?php else: ?>
    <div class="tabel-gulung">
        <table class="tabel">
            <thead><tr><th>Peminjam</th><th>Alasan</th><th>Masa berlaku</th><th>Dibuat oleh</th><?php if ($tampil === 'aktif'): ?><th><span class="sr-saja">Aksi</span></th><?php else: ?><th>Akhir</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($daftar as $s): ?>
                <tr>
                    <td data-label="Peminjam">
                        <a href="<?= url('pages/pengawas/peminjam_detail.php?id=' . (int) $s['pengguna_id']) ?>"><?= e($s['nama']) ?></a>
                        <span class="redup block"><?= e($s['kode_anggota']) ?></span>
                    </td>
                    <td data-label="Alasan"><?= e($s['alasan']) ?><span class="redup block"><?= $s['jenis'] === 'terlambat' ? 'Keterlambatan' : 'Pelanggaran lain' ?></span></td>
                    <td data-label="Masa berlaku">
                        <?= e(tanggal_indo($s['mulai'])) ?> – <?= e(tanggal_indo($s['berakhir'])) ?>
                        <?php if ($tampil === 'aktif'): ?><span class="redup block">sisa <?= max(1, (int) ceil((strtotime($s['berakhir']) - time()) / 86400)) ?> hari</span><?php endif; ?>
                    </td>
                    <td data-label="Dibuat oleh"><?= e($s['pembuat'] ?: 'Sistem') ?></td>
                    <?php if ($tampil === 'aktif'): ?>
                        <td data-label="Aksi" class="kolom-aksi">
                            <details class="lipat">
                                <summary class="tombol tombol-garis tombol-kecil">Ubah lama</summary>
                                <form method="post" action="<?= url('pages/pengawas/sanksi_aksi.php') ?>" class="form-susun">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <label>Hari lagi dari sekarang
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
                                    <p>Hak pinjam langsung dipulihkan.</p>
                                    <button type="submit" class="tombol tombol-bahaya tombol-kecil">Ya, cabut</button>
                                </form>
                            </details>
                        </td>
                    <?php else: ?>
                        <td data-label="Akhir"><?= $s['dicabut_pada'] ? 'Dicabut ' . e(tanggal_indo($s['dicabut_pada'])) : 'Selesai' ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= paginasi($total, $halaman, PER_HALAMAN_STAF, ['tampil' => $tampil]) ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
