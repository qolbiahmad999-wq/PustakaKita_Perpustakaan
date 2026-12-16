<?php
/** Jejak kegiatan seluruh pengawas dan sistem. */
require_once __DIR__ . '/../../config/koneksi.php';
wajib_login(['admin']);

$cari    = trim($_GET['cari'] ?? '');
$halaman = halaman_sekarang();
$per     = 25;

$where = '';
$tipe = '';
$params = [];
if ($cari !== '') {
    $where = ' WHERE a.keterangan LIKE ? OR u.nama LIKE ? OR a.aksi LIKE ?';
    $like = '%' . $cari . '%';
    $tipe = 'sss';
    $params = [$like, $like, $like];
}
$dari = ' FROM aktivitas a LEFT JOIN pengguna u ON u.id = a.pengguna_id';

$stmt = $koneksi->prepare('SELECT COUNT(*)' . $dari . $where);
if ($params) { $stmt->bind_param($tipe, ...$params); }
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_row()[0];

$stmt = $koneksi->prepare('SELECT a.*, u.nama, u.peran' . $dari . $where . ' ORDER BY a.waktu DESC, a.id DESC LIMIT ? OFFSET ?');
$stmt->bind_param($tipe . 'ii', ...array_merge($params, [$per, ($halaman - 1) * $per]));
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Aktivitas';
$menu          = 'aktivitas';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Aktivitas</h1>
    <p>Catatan siapa melakukan apa: persetujuan, penolakan, pengembalian, sanksi, dan perubahan data.</p>
</header>

<form method="get" class="cari-staf">
    <label class="sr-saja" for="cari">Cari aktivitas</label>
    <input id="cari" type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama pengawas atau isi catatan">
    <button type="submit" class="tombol tombol-utama">Cari</button>
</form>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Tidak ada aktivitas yang cocok.</p></div>
<?php else: ?>
    <div class="tabel-gulung">
        <table class="tabel">
            <thead><tr><th>Waktu</th><th>Pelaku</th><th>Kegiatan</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $a): ?>
                <tr>
                    <td data-label="Waktu"><?= e(tanggal_waktu_indo($a['waktu'])) ?></td>
                    <td data-label="Pelaku"><?= e($a['nama'] ?: 'Sistem') ?><?= $a['peran'] ? '<span class="redup block">' . e(nama_peran($a['peran'])) . '</span>' : '' ?></td>
                    <td data-label="Kegiatan"><?= e($a['keterangan']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= paginasi($total, $halaman, $per, ['cari' => $cari]) ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
