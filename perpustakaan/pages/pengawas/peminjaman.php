<?php
/** Semua peminjaman: siapa meminjam apa, batas waktunya, dan terima pengembalian. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$filter = $_GET['status'] ?? 'dipinjam';
$pilihan = [
    'dipinjam'     => 'Sedang dipinjam',
    'terlambat'    => 'Terlambat',
    'dikembalikan' => 'Sudah kembali',
    'ditolak'      => 'Ditolak / batal',
    'semua'        => 'Semua',
];
if (!isset($pilihan[$filter])) {
    $filter = 'dipinjam';
}
$cari     = trim($_GET['cari'] ?? '');
$halaman  = halaman_sekarang();
$hari_ini = date('Y-m-d');

$where  = ' WHERE 1=1';
$tipe   = '';
$params = [];
switch ($filter) {
    case 'dipinjam':     $where .= " AND p.status = 'dipinjam'"; break;
    case 'terlambat':    $where .= " AND p.status = 'dipinjam' AND p.tgl_jatuh_tempo < ?"; $tipe .= 's'; $params[] = $hari_ini; break;
    case 'dikembalikan': $where .= " AND p.status = 'dikembalikan'"; break;
    case 'ditolak':      $where .= " AND p.status IN ('ditolak','dibatalkan')"; break;
}
if ($cari !== '') {
    $where .= ' AND (u.nama LIKE ? OR u.username LIKE ? OR u.kode_anggota LIKE ? OR b.judul LIKE ?)';
    $like = '%' . $cari . '%';
    $tipe .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
$dari = ' FROM peminjaman p JOIN pengguna u ON u.id = p.pengguna_id JOIN buku b ON b.id = p.buku_id';

$stmt = $koneksi->prepare('SELECT COUNT(*)' . $dari . $where);
if ($params) { $stmt->bind_param($tipe, ...$params); }
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_row()[0];

$urut = in_array($filter, ['dipinjam', 'terlambat'], true) ? 'p.tgl_jatuh_tempo ASC' : 'p.tgl_ajuan DESC';
$stmt = $koneksi->prepare(
    'SELECT p.*, u.nama, u.kode_anggota, b.judul' . $dari . $where . " ORDER BY $urut LIMIT ? OFFSET ?"
);
$tipe2   = $tipe . 'ii';
$params2 = array_merge($params, [PER_HALAMAN_STAF, ($halaman - 1) * PER_HALAMAN_STAF]);
$stmt->bind_param($tipe2, ...$params2);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$query = ['status' => $filter, 'cari' => $cari];

$judul_halaman = 'Peminjaman';
$menu          = 'peminjaman';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Peminjaman</h1>
    <p>Catatan seluruh buku yang keluar dan masuk.</p>
</header>

<nav class="tab" aria-label="Filter status">
    <?php foreach ($pilihan as $kunci => $nama): ?>
        <a href="<?= e(url('pages/pengawas/peminjaman.php?status=' . $kunci . ($cari !== '' ? '&cari=' . urlencode($cari) : ''))) ?>"
           <?= $kunci === $filter ? 'class="aktif" aria-current="page"' : '' ?>><?= e($nama) ?></a>
    <?php endforeach; ?>
</nav>

<form method="get" class="cari-staf">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <label class="sr-saja" for="cari">Cari peminjam atau judul</label>
    <input id="cari" type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, nomor anggota, atau judul buku">
    <button type="submit" class="tombol tombol-utama">Cari</button>
</form>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Tidak ada data untuk filter ini.</p></div>
<?php else: ?>
    <div class="tabel-gulung">
        <table class="tabel">
            <thead><tr><th>Peminjam</th><th>Buku</th><th>Dipinjam</th><th>Batas kembali</th><th>Status</th><th><span class="sr-saja">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $p): ?>
                <tr>
                    <td data-label="Peminjam">
                        <a href="<?= url('pages/pengawas/peminjam_detail.php?id=' . (int) $p['pengguna_id']) ?>"><?= e($p['nama']) ?></a>
                        <span class="redup block"><?= e($p['kode_anggota']) ?></span>
                    </td>
                    <td data-label="Buku"><?= e($p['judul']) ?></td>
                    <td data-label="Dipinjam"><?= e(tanggal_indo($p['tgl_pinjam'])) ?><?= $p['lama_hari'] ? '<span class="redup block">' . (int) $p['lama_hari'] . ' hari</span>' : '' ?></td>
                    <td data-label="Batas kembali">
                        <?php if ($p['status'] === 'dipinjam'): ?>
                            <?= e(tanggal_indo($p['tgl_jatuh_tempo'])) ?>
                            <?php $sisa = sisa_hari($p['tgl_jatuh_tempo']); ?>
                            <span class="block <?= $sisa < 0 ? 'merah' : 'redup' ?>"><?= e(teks_sisa($sisa)) ?></span>
                        <?php elseif ($p['status'] === 'dikembalikan'): ?>
                            Kembali <?= e(tanggal_indo($p['tgl_kembali'])) ?>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td data-label="Status"><?= label_status($p) ?></td>
                    <td data-label="Aksi" class="kolom-aksi">
                        <?php if ($p['status'] === 'dipinjam'): ?>
                            <a class="tombol tombol-garis tombol-kecil" href="<?= url('pages/pengawas/kembali.php?id=' . (int) $p['id']) ?>">Terima kembali</a>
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
