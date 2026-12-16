<?php
/** Kelola buku: cari, filter rak, dan akses ubah/hapus. */
require_once __DIR__ . '/../../../config/koneksi.php';
wajib_staf();

$cari        = trim($_GET['cari'] ?? '');
$kategori_id = (int) ($_GET['kategori'] ?? 0);
$halaman     = halaman_sekarang();

$daftar_kategori = $koneksi->query('SELECT id, nama_kategori, warna FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);

$where  = ' WHERE 1=1';
$tipe   = '';
$params = [];
if ($cari !== '') {
    $where .= ' AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.isbn LIKE ?)';
    $like = '%' . $cari . '%';
    $tipe .= 'sss';
    array_push($params, $like, $like, $like);
}
if ($kategori_id > 0) {
    $where .= ' AND b.kategori_id = ?';
    $tipe .= 'i';
    $params[] = $kategori_id;
}

$stmt = $koneksi->prepare('SELECT COUNT(*) FROM buku b' . $where);
if ($params) { $stmt->bind_param($tipe, ...$params); }
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_row()[0];

$stmt = $koneksi->prepare(
    'SELECT b.id, b.judul, b.penulis, b.stok, b.sampul, k.nama_kategori, k.warna
     FROM buku b JOIN kategori k ON k.id = b.kategori_id' . $where . ' ORDER BY b.judul ASC LIMIT ? OFFSET ?'
);
$stmt->bind_param($tipe . 'ii', ...array_merge($params, [PER_HALAMAN_STAF, ($halaman - 1) * PER_HALAMAN_STAF]));
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Kelola buku';
$menu          = 'buku';
require __DIR__ . '/../../../includes/staf_atas.php';
?>
<header class="kepala-staf kepala-aksi">
    <div>
        <h1>Buku</h1>
        <p><?= $total ?> judul<?= ($cari !== '' || $kategori_id) ? ' cocok dengan filter' : ' di perpustakaan' ?>.</p>
    </div>
    <a class="tombol tombol-label" href="<?= url('pages/pengawas/buku/tambah.php') ?>">Tambah buku</a>
</header>

<form method="get" class="cari-staf">
    <label class="sr-saja" for="cari">Cari buku</label>
    <input id="cari" type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari judul, penulis, atau ISBN">
    <label class="sr-saja" for="kategori">Rak</label>
    <select id="kategori" name="kategori">
        <option value="0">Semua rak</option>
        <?php foreach ($daftar_kategori as $k): ?>
            <option value="<?= (int) $k['id'] ?>" <?= $kategori_id === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="tombol tombol-utama">Cari</button>
    <?php if ($cari !== '' || $kategori_id): ?><a class="tombol tombol-garis" href="<?= url('pages/pengawas/buku/index.php') ?>">Reset</a><?php endif; ?>
</form>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Belum ada buku yang cocok.</p></div>
<?php else: ?>
    <div class="tabel-gulung">
        <table class="tabel tabel-buku">
            <thead><tr><th><span class="sr-saja">Sampul</span></th><th>Judul</th><th>Rak</th><th>Stok</th><th><span class="sr-saja">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $b): ?>
                <tr>
                    <td data-label="Sampul" class="kolom-sampul"><?= sampul_html($b, 'sampul-mini') ?></td>
                    <td data-label="Judul"><a href="<?= url('buku.php?id=' . (int) $b['id']) ?>"><?= e($b['judul']) ?></a><span class="redup block"><?= e($b['penulis']) ?></span></td>
                    <td data-label="Rak"><?= e($b['nama_kategori']) ?></td>
                    <td data-label="Stok"><?= (int) $b['stok'] ?></td>
                    <td data-label="Aksi" class="kolom-aksi">
                        <a class="tombol tombol-garis tombol-kecil" href="<?= url('pages/pengawas/buku/edit.php?id=' . (int) $b['id']) ?>">Ubah</a>
                        <details class="lipat">
                            <summary class="tombol tombol-garis tombol-kecil">Hapus</summary>
                            <form method="post" action="<?= url('pages/pengawas/buku/hapus.php') ?>" class="form-susun">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <p>Hapus "<?= e($b['judul']) ?>" dari katalog?</p>
                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">Ya, hapus</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= paginasi($total, $halaman, PER_HALAMAN_STAF, ['cari' => $cari, 'kategori' => $kategori_id]) ?>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/staf_bawah.php'; ?>
