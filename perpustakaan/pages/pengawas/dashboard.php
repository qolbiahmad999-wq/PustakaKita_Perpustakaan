<?php
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$hari_ini = date('Y-m-d');
$sekarang = date('Y-m-d H:i:s');

function hitung(mysqli $k, string $sql, string $tipe = '', array $p = []): int
{
    $stmt = $k->prepare($sql);
    if ($p) {
        $stmt->bind_param($tipe, ...$p);
    }
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
}

$menunggu   = hitung($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'");
$dipinjam   = hitung($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'");
$terlambat  = hitung($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tgl_jatuh_tempo < ?", 's', [$hari_ini]);
$disanksi   = hitung($koneksi, 'SELECT COUNT(DISTINCT pengguna_id) FROM sanksi WHERE dicabut_pada IS NULL AND berakhir > ?', 's', [$sekarang]);

$antrian = $koneksi->query(
    "SELECT p.id, p.tgl_ajuan, u.nama, b.judul
     FROM peminjaman p JOIN pengguna u ON u.id = p.pengguna_id JOIN buku b ON b.id = p.buku_id
     WHERE p.status = 'menunggu' ORDER BY p.tgl_ajuan ASC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

$stmt = $koneksi->prepare(
    "SELECT p.id, p.tgl_jatuh_tempo, u.id AS uid, u.nama, u.kode_anggota, b.judul
     FROM peminjaman p JOIN pengguna u ON u.id = p.pengguna_id JOIN buku b ON b.id = p.buku_id
     WHERE p.status = 'dipinjam' AND p.tgl_jatuh_tempo <= ?
     ORDER BY p.tgl_jatuh_tempo ASC LIMIT 8"
);
$stmt->bind_param('s', $hari_ini);
$stmt->execute();
$jatuh_tempo = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$sanksi_berlaku = $koneksi->prepare(
    'SELECT s.alasan, s.berakhir, u.id AS uid, u.nama FROM sanksi s JOIN pengguna u ON u.id = s.pengguna_id
     WHERE s.dicabut_pada IS NULL AND s.berakhir > ? ORDER BY s.berakhir ASC LIMIT 5'
);
$sanksi_berlaku->bind_param('s', $sekarang);
$sanksi_berlaku->execute();
$sanksi_berlaku = $sanksi_berlaku->get_result()->fetch_all(MYSQLI_ASSOC);

$stok_tipis = $koneksi->query(
    'SELECT id, judul, stok FROM buku WHERE stok <= 1 ORDER BY stok ASC, judul ASC LIMIT 5'
)->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Ringkasan pengawas';
$menu          = 'dashboard';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Selamat datang kembali, <?= e($pengguna['nama']) ?></h1>
    <p><?= e(tanggal_indo($hari_ini)) ?>. Ini yang perlu diperhatikan hari ini.</p>
</header>

<ul class="angka-baris" aria-label="Ringkasan">
    <li><a href="<?= url('pages/pengawas/permintaan.php') ?>"><strong><?= $menunggu ?></strong><span>permintaan menunggu persetujuan</span></a></li>
    <li><a href="<?= url('pages/pengawas/peminjaman.php') ?>"><strong><?= $dipinjam ?></strong><span>buku sedang dipinjam</span></a></li>
    <li class="<?= $terlambat ? 'genting' : '' ?>"><a href="<?= url('pages/pengawas/peminjaman.php?status=terlambat') ?>"><strong><?= $terlambat ?></strong><span>buku lewat batas pengembalian</span></a></li>
    <li><a href="<?= url('pages/pengawas/sanksi.php') ?>"><strong><?= $disanksi ?></strong><span>peminjam sedang disanksi</span></a></li>
</ul>

<div class="staf-grid">
    <div class="staf-utama">
        <section aria-labelledby="h-antri" class="blok-staf">
            <h2 id="h-antri">Permintaan terlama</h2>
            <?php if (!$antrian): ?>
                <p class="kosong-kecil">Tidak ada permintaan yang menunggu.</p>
            <?php else: ?>
                <ul class="daftar-ringkas">
                    <?php foreach ($antrian as $a): ?>
                        <li>
                            <span><strong><?= e($a['nama']) ?></strong> ingin meminjam <em><?= e($a['judul']) ?></em></span>
                            <span class="redup"><?= e(tanggal_waktu_indo($a['tgl_ajuan'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="tautan-aksi" href="<?= url('pages/pengawas/permintaan.php') ?>">Proses permintaan</a>
            <?php endif; ?>
        </section>

        <section aria-labelledby="h-tempo" class="blok-staf">
            <h2 id="h-tempo">Jatuh tempo dan terlambat</h2>
            <?php if (!$jatuh_tempo): ?>
                <p class="kosong-kecil">Tidak ada buku yang jatuh tempo hari ini.</p>
            <?php else: ?>
                <ul class="daftar-ringkas">
                    <?php foreach ($jatuh_tempo as $j): $sisa = sisa_hari($j['tgl_jatuh_tempo']); ?>
                        <li>
                            <span><a href="<?= url('pages/pengawas/peminjam_detail.php?id=' . (int) $j['uid']) ?>"><?= e($j['nama']) ?></a> membawa <em><?= e($j['judul']) ?></em></span>
                            <span class="<?= $sisa < 0 ? 'merah' : 'redup' ?>"><?= e(teks_sisa($sisa)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="tautan-aksi" href="<?= url('pages/pengawas/peminjaman.php?status=terlambat') ?>">Lihat semua yang terlambat</a>
            <?php endif; ?>
        </section>
    </div>

    <aside class="staf-aside" aria-label="Pintasan dan pantauan">
        <section class="panel panel-petrol">
            <h2>Pintasan</h2>
            <ul class="pintasan">
                <li><a href="<?= url('pages/pengawas/permintaan.php') ?>">Proses permintaan pinjam</a></li>
                <li><a href="<?= url('pages/pengawas/buku/tambah.php') ?>">Tambah buku baru</a></li>
                <li><a href="<?= url('pages/pengawas/peminjam.php?tampil=terlambat') ?>">Peminjam yang terlambat</a></li>
                <li><a href="<?= url('pages/pengawas/kategori/index.php') ?>">Atur rak dan warna</a></li>
            </ul>
        </section>

        <section class="panel panel-anggur">
            <h2>Sanksi berlaku</h2>
            <?php if (!$sanksi_berlaku): ?>
                <p class="redup">Tidak ada sanksi yang sedang berlaku.</p>
            <?php else: ?>
                <ul class="daftar-mini">
                    <?php foreach ($sanksi_berlaku as $sb): ?>
                        <li>
                            <a href="<?= url('pages/pengawas/peminjam_detail.php?id=' . (int) $sb['uid']) ?>"><?= e($sb['nama']) ?></a>
                            <span class="redup">sampai <?= e(tanggal_indo($sb['berakhir'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="panel panel-emas">
            <h2>Stok menipis</h2>
            <?php if (!$stok_tipis): ?>
                <p class="redup">Semua buku masih punya stok.</p>
            <?php else: ?>
                <ul class="daftar-mini">
                    <?php foreach ($stok_tipis as $st): ?>
                        <li>
                            <a href="<?= url('pages/pengawas/buku/edit.php?id=' . (int) $st['id']) ?>"><?= e($st['judul']) ?></a>
                            <span class="<?= $st['stok'] < 1 ? 'merah' : 'redup' ?>"><?= (int) $st['stok'] < 1 ? 'habis' : 'sisa 1' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
