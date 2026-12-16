<?php
/** Admin meninjau pendaftar pengawas dan memantau kinerja pengawas aktif. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_login(['admin']);

$pilihan = ['menunggu' => 'Menunggu persetujuan', 'aktif' => 'Aktif', 'lainnya' => 'Ditolak / nonaktif'];
$filter  = $_GET['status'] ?? 'menunggu';
if (!isset($pilihan[$filter])) {
    $filter = 'menunggu';
}
$kondisi = match ($filter) {
    'menunggu' => "u.status = 'menunggu'",
    'aktif'    => "u.status = 'aktif'",
    default    => "u.status IN ('ditolak','nonaktif')",
};

$daftar = $koneksi->query(
    "SELECT u.*,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.diproses_oleh = u.id) AS diproses,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.diterima_oleh = u.id) AS diterima,
        (SELECT COUNT(*) FROM sanksi s WHERE s.dibuat_oleh = u.id) AS sanksi_dibuat,
        (SELECT MAX(a.waktu) FROM aktivitas a WHERE a.pengguna_id = u.id) AS terakhir
     FROM pengguna u WHERE u.peran = 'pengawas' AND $kondisi ORDER BY u.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Pengawas';
$menu          = 'staf';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Pengawas</h1>
    <p>Pengawas yang kamu setujui bisa menyetujui peminjaman, menerima pengembalian, dan memberi sanksi.</p>
</header>

<nav class="tab" aria-label="Filter pengawas">
    <?php foreach ($pilihan as $kunci => $nama): ?>
        <a href="<?= url('pages/admin/pengawas.php?status=' . $kunci) ?>" <?= $kunci === $filter ? 'class="aktif" aria-current="page"' : '' ?>><?= e($nama) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Tidak ada akun pengawas pada kelompok ini.</p></div>
<?php else: ?>
    <ul class="antrian">
        <?php foreach ($daftar as $d): ?>
            <li class="antrian-item">
                <div class="antrian-info">
                    <h2><?= e($d['nama']) ?> <span class="redup">@<?= e($d['username']) ?></span></h2>
                    <p class="redup">
                        Mendaftar <?= e(tanggal_waktu_indo($d['created_at'])) ?>
                        <?= $d['telepon'] ? ', telepon ' . e($d['telepon']) : '' ?>
                        <?= $d['email'] ? ', ' . e($d['email']) : '' ?>
                    </p>
                    <?php if ($d['status'] === 'aktif'): ?>
                        <p>
                            Memproses <strong><?= (int) $d['diproses'] ?></strong> permintaan,
                            menerima <strong><?= (int) $d['diterima'] ?></strong> pengembalian,
                            memberi <strong><?= (int) $d['sanksi_dibuat'] ?></strong> sanksi.
                            <span class="redup">Aktivitas terakhir: <?= e(tanggal_waktu_indo($d['terakhir'])) ?></span>
                        </p>
                    <?php elseif ($d['catatan_status']): ?>
                        <p class="redup">Catatan: <?= e($d['catatan_status']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="antrian-aksi">
                    <?php if ($d['status'] === 'menunggu'): ?>
                        <form method="post" action="<?= url('pages/admin/pengawas_aksi.php') ?>">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="aksi" value="setujui">
                            <button type="submit" class="tombol tombol-utama">Terima sebagai pengawas</button>
                        </form>
                        <details class="lipat">
                            <summary class="tombol tombol-garis">Tolak</summary>
                            <form method="post" action="<?= url('pages/admin/pengawas_aksi.php') ?>" class="form-susun">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="aksi" value="tolak">
                                <label>Catatan untuk pendaftar
                                    <input type="text" name="catatan" maxlength="255" placeholder="Opsional">
                                </label>
                                <button type="submit" class="tombol tombol-bahaya">Tolak pendaftaran</button>
                            </form>
                        </details>
                    <?php elseif ($d['status'] === 'aktif'): ?>
                        <details class="lipat">
                            <summary class="tombol tombol-garis">Nonaktifkan</summary>
                            <form method="post" action="<?= url('pages/admin/pengawas_aksi.php') ?>" class="form-susun">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="aksi" value="nonaktifkan">
                                <label>Alasan
                                    <input type="text" name="catatan" maxlength="255" placeholder="Opsional">
                                </label>
                                <p class="redup">Pengawas ini langsung tidak bisa masuk.</p>
                                <button type="submit" class="tombol tombol-bahaya">Nonaktifkan akun</button>
                            </form>
                        </details>
                    <?php else: ?>
                        <form method="post" action="<?= url('pages/admin/pengawas_aksi.php') ?>">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="aksi" value="setujui">
                            <button type="submit" class="tombol tombol-garis">Aktifkan kembali</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
