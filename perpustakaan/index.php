<?php
/**
 * Katalog publik. Pengunjung memilih rak (kategori) atau mengetik judul/penulis.
 * Hasil dibagi per halaman supaya tetap cepat walau bukunya ribuan.
 */
require_once __DIR__ . '/config/koneksi.php';

$cari        = trim($_GET['cari'] ?? '');
$kategori_id = (int) ($_GET['kategori'] ?? 0);
$tersedia    = isset($_GET['tersedia']) && $_GET['tersedia'] === '1';
$halaman     = halaman_sekarang();

// ---- Rak: semua kategori + jumlah bukunya ----
$rak = $koneksi->query(
    'SELECT k.id, k.nama_kategori, k.warna, COUNT(b.id) AS jumlah
     FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
     GROUP BY k.id ORDER BY k.nama_kategori'
)->fetch_all(MYSQLI_ASSOC);
$terbanyak = max(1, ...array_column($rak ?: [['jumlah' => 1]], 'jumlah'));

$kategori_terpilih = null;
foreach ($rak as $k) {
    if ((int) $k['id'] === $kategori_id) {
        $kategori_terpilih = $k;
    }
}
if (!$kategori_terpilih) {
    $kategori_id = 0;
}

// ---- Susun query (selalu prepared statement) ----
$where  = ' WHERE 1=1';
$tipe   = '';
$params = [];
if ($cari !== '') {
    $where   .= ' AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ?)';
    $like     = '%' . $cari . '%';
    $tipe    .= 'sss';
    array_push($params, $like, $like, $like);
}
if ($kategori_id > 0) {
    $where   .= ' AND b.kategori_id = ?';
    $tipe    .= 'i';
    $params[] = $kategori_id;
}
if ($tersedia) {
    $where .= ' AND b.stok > 0';
}

$stmt = $koneksi->prepare('SELECT COUNT(*) FROM buku b' . $where);
if ($params) {
    $stmt->bind_param($tipe, ...$params);
}
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_row()[0];

$offset = ($halaman - 1) * PER_HALAMAN;
$stmt = $koneksi->prepare(
    'SELECT b.id, b.judul, b.penulis, b.tahun_terbit, b.stok, b.sampul, k.nama_kategori, k.warna
     FROM buku b JOIN kategori k ON k.id = b.kategori_id' . $where . '
     ORDER BY b.judul ASC LIMIT ? OFFSET ?'
);
$tipe_data   = $tipe . 'ii';
$params_data = array_merge($params, [PER_HALAMAN, $offset]);
$stmt->bind_param($tipe_data, ...$params_data);
$stmt->execute();
$daftar_buku = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$query_sekarang = ['cari' => $cari, 'kategori' => $kategori_id, 'tersedia' => $tersedia ? '1' : ''];
$ada_filter     = $cari !== '' || $kategori_id > 0 || $tersedia;

if ($cari !== '') {
    $judul_hasil = 'Hasil untuk “' . $cari . '”';
} elseif ($kategori_terpilih) {
    $judul_hasil = $kategori_terpilih['nama_kategori'];
} else {
    $judul_hasil = 'Semua buku';
}

// ---- Data hiasan beranda: angka ringkas + tiga buku terbaru ----
$ringkas = $koneksi->query('SELECT COUNT(*) AS judul, COALESCE(SUM(stok), 0) AS eksemplar FROM buku')->fetch_assoc();
$terbaru = $koneksi->query(
    'SELECT b.id, b.judul, b.penulis, b.sampul, k.warna FROM buku b JOIN kategori k ON k.id = b.kategori_id
     ORDER BY b.id DESC LIMIT 3'
)->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Katalog buku';
$menu          = 'katalog';
$kelas_body    = 'halaman-katalog';
require __DIR__ . '/includes/header.php';
?>
<section class="sambutan" aria-labelledby="judul-sambutan">
    <div class="sambutan-teks">
        <p class="sambutan-kicker">Perpustakaan dan komunitas membaca</p>
        <h1 id="judul-sambutan">Mau baca apa hari ini?</h1>
        <p class="sambutan-sub">Pilih rak di bawah, atau ketik judul yang kamu cari.</p>

        <form method="get" action="<?= url('index.php') ?>#hasil" class="cari">
            <?php if ($kategori_id > 0): ?><input type="hidden" name="kategori" value="<?= $kategori_id ?>"><?php endif; ?>
            <label class="sr-saja" for="kolom-cari">Cari judul, penulis, atau penerbit</label>
            <input id="kolom-cari" type="search" name="cari" value="<?= e($cari) ?>"
                   placeholder="<?= $kategori_terpilih ? 'Cari di rak ' . e($kategori_terpilih['nama_kategori']) : 'Cari judul, penulis, atau penerbit' ?>">
            <button type="submit" class="tombol tombol-utama">Cari</button>
            <label class="cari-tersedia">
                <input type="checkbox" name="tersedia" value="1" <?= $tersedia ? 'checked' : '' ?>>
                Hanya yang tersedia
            </label>
        </form>

        <ul class="sambutan-angka" aria-label="Isi perpustakaan">
            <li><strong><?= (int) $ringkas['judul'] ?></strong><span>judul buku</span></li>
            <li><strong><?= count($rak) ?></strong><span>rak kategori</span></li>
            <li><strong><?= (int) $ringkas['eksemplar'] ?></strong><span>eksemplar di rak</span></li>
        </ul>
    </div>

    <?php if ($terbaru): ?>
    <aside class="kipas" aria-label="Baru ditambahkan">
        <ul>
            <?php foreach ($terbaru as $i => $t): ?>
                <li class="kipas-<?= $i + 1 ?>"><a href="<?= url('buku.php?id=' . (int) $t['id']) ?>"><?= sampul_html($t) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <p>Baru di rak</p>
    </aside>
    <?php endif; ?>
</section>

<ol class="langkah" aria-label="Cara meminjam">
    <li class="langkah-1"><span class="langkah-no">1</span><div><strong>Pilih buku</strong><p>Jelajahi rak atau cari judulnya.</p></div></li>
    <li class="langkah-2"><span class="langkah-no">2</span><div><strong>Ajukan peminjaman</strong><p>Pengawas meninjau dan menyetujui.</p></div></li>
    <li class="langkah-3"><span class="langkah-no">3</span><div><strong>Kembalikan tepat waktu</strong><p>Batas ditentukan pengawas. Terlambat berarti sanksi.</p></div></li>
</ol>

<section class="rak-wadah" aria-label="Rak buku per kategori">
    <h2 class="rak-judul">Jelajahi per rak</h2>
    <div class="rak">
        <?php foreach ($rak as $k):
            $bucket = max(1, (int) ceil($k['jumlah'] / $terbanyak * 5));
            $aktif  = (int) $k['id'] === $kategori_id;
        ?>
            <a class="punggung warna-<?= e($k['warna']) ?> tinggi-<?= $bucket ?><?= $aktif ? ' terpilih' : '' ?>"
               href="<?= url('index.php?kategori=' . (int) $k['id']) ?>#hasil"
               <?= $aktif ? 'aria-current="true"' : '' ?>
               title="<?= e($k['nama_kategori']) ?>: <?= (int) $k['jumlah'] ?> buku">
                <span class="punggung-nama"><?= e($k['nama_kategori']) ?></span>
                <span class="punggung-jumlah"><?= (int) $k['jumlah'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section id="hasil" class="hasil" aria-label="Daftar buku">
    <header class="hasil-kepala">
        <h2><?= e($judul_hasil) ?></h2>
        <p><?= $total ?> buku<?= $total > PER_HALAMAN ? ', halaman ' . $halaman : '' ?></p>
        <?php if ($ada_filter): ?>
            <a class="tautan-reset" href="<?= url('index.php') ?>#hasil">Tampilkan semua buku</a>
        <?php endif; ?>
        <?php if ($cari !== '' && $kategori_id > 0): ?>
            <a class="tautan-reset" href="<?= e(url('index.php?cari=' . urlencode($cari)) . '#hasil') ?>">Cari di semua rak</a>
        <?php endif; ?>
    </header>

    <?php if (!$daftar_buku): ?>
        <div class="kosong">
            <p>Belum ada buku yang cocok.</p>
            <p>Coba kata kunci yang lebih pendek, atau pilih salah satu rak di atas.</p>
        </div>
    <?php else: ?>
        <ul class="kisi-buku">
            <?php foreach ($daftar_buku as $b): ?>
                <li class="buku">
                    <a class="buku-tautan" href="<?= url('buku.php?id=' . (int) $b['id']) ?>">
                        <?= sampul_html($b) ?>
                        <span class="buku-judul"><?= e($b['judul']) ?></span>
                    </a>
                    <span class="buku-penulis"><?= e($b['penulis']) ?></span>
                    <?php if ($b['stok'] > 0): ?>
                        <span class="ketersediaan ada"><?= (int) $b['stok'] ?> tersedia</span>
                    <?php else: ?>
                        <span class="ketersediaan habis">Dipinjam semua</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?= paginasi($total, $halaman, PER_HALAMAN, $query_sekarang, '#hasil') ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
