<?php
/** Daftar semua peminjam: siapa yang sedang meminjam, terlambat, atau disanksi. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$filter = $_GET['tampil'] ?? 'semua';
$pilihan = ['semua' => 'Semua', 'meminjam' => 'Sedang meminjam', 'terlambat' => 'Terlambat', 'disanksi' => 'Disanksi'];
if (!isset($pilihan[$filter])) {
    $filter = 'semua';
}
$cari     = trim($_GET['cari'] ?? '');
$halaman  = halaman_sekarang();
$hari_ini = date('Y-m-d');
$sekarang = date('Y-m-d H:i:s');

$where  = " WHERE u.peran = 'peminjam'";
$tipe   = '';
$params = [];
if ($cari !== '') {
    $where .= ' AND (u.nama LIKE ? OR u.username LIKE ? OR u.kode_anggota LIKE ?)';
    $like = '%' . $cari . '%';
    $tipe .= 'sss';
    array_push($params, $like, $like, $like);
}
$having = match ($filter) {
    'meminjam'  => ' HAVING aktif > 0',
    'terlambat' => ' HAVING terlambat > 0',
    'disanksi'  => ' HAVING sanksi_sampai IS NOT NULL',
    default     => '',
};

$sql_dasar = "SELECT u.id, u.nama, u.username, u.kode_anggota, u.created_at,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.pengguna_id = u.id AND p.status = 'dipinjam') AS aktif,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.pengguna_id = u.id AND p.status = 'dipinjam' AND p.tgl_jatuh_tempo < ?) AS terlambat,
    (SELECT MAX(s.berakhir) FROM sanksi s WHERE s.pengguna_id = u.id AND s.dicabut_pada IS NULL AND s.berakhir > ?) AS sanksi_sampai
    FROM pengguna u" . $where . $having;

// Parameter subquery (2 buah) muncul lebih dulu dalam SQL
$tipe_semua   = 'ss' . $tipe;
$params_semua = array_merge([$hari_ini, $sekarang], $params);

$stmt = $koneksi->prepare('SELECT COUNT(*) FROM (' . $sql_dasar . ') t');
$stmt->bind_param($tipe_semua, ...$params_semua);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_row()[0];

$stmt = $koneksi->prepare($sql_dasar . ' ORDER BY u.nama ASC LIMIT ? OFFSET ?');
$stmt->bind_param($tipe_semua . 'ii', ...array_merge($params_semua, [PER_HALAMAN_STAF, ($halaman - 1) * PER_HALAMAN_STAF]));
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$query = ['tampil' => $filter, 'cari' => $cari];

$judul_halaman = 'Peminjam';
$menu          = 'peminjam';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Peminjam</h1>
    <p><?= $total ?> akun peminjam<?= $filter !== 'semua' ? ' pada filter ini' : '' ?>.</p>
</header>

<nav class="tab" aria-label="Filter peminjam">
    <?php foreach ($pilihan as $kunci => $nama): ?>
        <a href="<?= e(url('pages/pengawas/peminjam.php?tampil=' . $kunci . ($cari !== '' ? '&cari=' . urlencode($cari) : ''))) ?>"
           <?= $kunci === $filter ? 'class="aktif" aria-current="page"' : '' ?>><?= e($nama) ?></a>
    <?php endforeach; ?>
</nav>

<form method="get" class="cari-staf">
    <input type="hidden" name="tampil" value="<?= e($filter) ?>">
    <label class="sr-saja" for="cari">Cari peminjam</label>
    <input id="cari" type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, username, atau nomor anggota">
    <button type="submit" class="tombol tombol-utama">Cari</button>
</form>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Tidak ada peminjam yang cocok.</p></div>
<?php else: ?>
    <div class="tabel-gulung">
        <table class="tabel">
            <thead><tr><th>Peminjam</th><th>Nomor anggota</th><th>Buku dibawa</th><th>Keadaan akun</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $d): ?>
                <tr>
                    <td data-label="Peminjam">
                        <a href="<?= url('pages/pengawas/peminjam_detail.php?id=' . (int) $d['id']) ?>"><?= e($d['nama']) ?></a>
                        <span class="redup block">@<?= e($d['username']) ?></span>
                    </td>
                    <td data-label="Nomor anggota"><?= e($d['kode_anggota']) ?></td>
                    <td data-label="Buku dibawa"><?= (int) $d['aktif'] ?></td>
                    <td data-label="Keadaan akun">
                        <?php if ($d['sanksi_sampai']): ?>
                            <span class="status status-terlambat">Disanksi sampai <?= e(tanggal_indo($d['sanksi_sampai'])) ?></span>
                        <?php elseif ($d['terlambat'] > 0): ?>
                            <span class="status status-terlambat"><?= (int) $d['terlambat'] ?> buku terlambat</span>
                        <?php else: ?>
                            <span class="status status-selesai">Normal</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= paginasi($total, $halaman, PER_HALAMAN_STAF, $query) ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
