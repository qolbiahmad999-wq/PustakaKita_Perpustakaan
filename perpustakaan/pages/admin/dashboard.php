<?php
/** Ringkasan untuk pemilik perpustakaan (admin). */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_login(['admin']);

$hari_ini = date('Y-m-d');
$sekarang = date('Y-m-d H:i:s');

function jumlah(mysqli $k, string $sql, string $tipe = '', array $p = []): int
{
    $stmt = $k->prepare($sql);
    if ($p) {
        $stmt->bind_param($tipe, ...$p);
    }
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
}

$staf_menunggu = jumlah($koneksi, "SELECT COUNT(*) FROM pengguna WHERE peran = 'pengawas' AND status = 'menunggu'");
$staf_aktif    = jumlah($koneksi, "SELECT COUNT(*) FROM pengguna WHERE peran = 'pengawas' AND status = 'aktif'");
$peminjam      = jumlah($koneksi, "SELECT COUNT(*) FROM pengguna WHERE peran = 'peminjam'");
$judul_buku    = jumlah($koneksi, 'SELECT COUNT(*) FROM buku');
$dipinjam      = jumlah($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'");
$terlambat     = jumlah($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tgl_jatuh_tempo < ?", 's', [$hari_ini]);
$disanksi      = jumlah($koneksi, 'SELECT COUNT(DISTINCT pengguna_id) FROM sanksi WHERE dicabut_pada IS NULL AND berakhir > ?', 's', [$sekarang]);

$terbaru = $koneksi->query(
    'SELECT a.aksi, a.keterangan, a.waktu, u.nama FROM aktivitas a LEFT JOIN pengguna u ON u.id = a.pengguna_id
     ORDER BY a.waktu DESC, a.id DESC LIMIT 8'
)->fetch_all(MYSQLI_ASSOC);

$pendaftar = $koneksi->query(
    "SELECT id, nama, username, created_at FROM pengguna WHERE peran = 'pengawas' AND status = 'menunggu' ORDER BY created_at ASC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Ringkasan pemilik';
$menu          = 'admin';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Selamat datang kembali, <?= e($pengguna['nama']) ?></h1>
    <p><?= e(tanggal_indo($hari_ini)) ?>. Gambaran perpustakaanmu hari ini.</p>
</header>

<?php if ($staf_menunggu): ?>
    <div class="pesan pesan-info pesan-aksi">
        <span><strong><?= $staf_menunggu ?> pendaftar pengawas</strong> menunggu keputusanmu.</span>
        <a class="tombol tombol-label tombol-kecil" href="<?= url('pages/admin/pengawas.php?status=menunggu') ?>">Tinjau pendaftar</a>
    </div>
<?php endif; ?>

<ul class="angka-baris angka-banyak" aria-label="Ringkasan perpustakaan">
    <li><a href="<?= url('pages/admin/pengawas.php?status=aktif') ?>"><strong><?= $staf_aktif ?></strong><span>pengawas aktif</span></a></li>
    <li><a href="<?= url('pages/pengawas/peminjam.php') ?>"><strong><?= $peminjam ?></strong><span>peminjam terdaftar</span></a></li>
    <li><a href="<?= url('pages/pengawas/buku/index.php') ?>"><strong><?= $judul_buku ?></strong><span>judul buku</span></a></li>
    <li><a href="<?= url('pages/pengawas/peminjaman.php') ?>"><strong><?= $dipinjam ?></strong><span>buku sedang dipinjam</span></a></li>
    <li class="<?= $terlambat ? 'genting' : '' ?>"><a href="<?= url('pages/pengawas/peminjaman.php?status=terlambat') ?>"><strong><?= $terlambat ?></strong><span>buku terlambat</span></a></li>
    <li><a href="<?= url('pages/pengawas/sanksi.php') ?>"><strong><?= $disanksi ?></strong><span>peminjam disanksi</span></a></li>
</ul>

<div class="staf-grid">
    <section class="blok-staf staf-utama" aria-labelledby="h-terbaru">
        <h2 id="h-terbaru">Kegiatan terbaru</h2>
        <?php if (!$terbaru): ?>
            <p class="kosong-kecil">Belum ada kegiatan tercatat.</p>
        <?php else: ?>
            <ul class="daftar-ringkas">
                <?php foreach ($terbaru as $a): ?>
                    <li>
                        <span><strong><?= e($a['nama'] ?: 'Sistem') ?></strong>: <?= e($a['keterangan']) ?></span>
                        <span class="redup"><?= e(tanggal_waktu_indo($a['waktu'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a class="tautan-aksi" href="<?= url('pages/admin/aktivitas.php') ?>">Lihat semua aktivitas</a>
        <?php endif; ?>
    </section>

    <aside class="staf-aside" aria-label="Pantauan pemilik">
        <section class="panel panel-emas">
            <h2>Pendaftar pengawas</h2>
            <?php if (!$pendaftar): ?>
                <p class="redup">Tidak ada pendaftar yang menunggu.</p>
            <?php else: ?>
                <ul class="daftar-mini">
                    <?php foreach ($pendaftar as $d): ?>
                        <li><span><?= e($d['nama']) ?> <span class="redup">@<?= e($d['username']) ?></span></span>
                            <span class="redup"><?= e(tanggal_indo($d['created_at'])) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <a class="tautan-aksi" href="<?= url('pages/admin/pengawas.php?status=menunggu') ?>">Tinjau sekarang</a>
            <?php endif; ?>
        </section>

        <section class="panel panel-petrol">
            <h2>Aturan saat ini</h2>
            <ul class="daftar-mini">
                <li><span>Buku per peminjam</span><strong><?= pengaturan('maks_pinjam_aktif', 3) ?></strong></li>
                <li><span>Batas awal pengembalian</span><strong><?= pengaturan('lama_pinjam_default', 7) ?> hari</strong></li>
                <li><span>Sanksi otomatis</span><strong><?= pengaturan('sanksi_otomatis_hari', 7) ?: 'mati' ?><?= pengaturan('sanksi_otomatis_hari', 7) ? ' hari' : '' ?></strong></li>
            </ul>
            <a class="tautan-aksi" href="<?= url('pages/admin/pengaturan.php') ?>">Ubah aturan</a>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
