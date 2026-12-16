<?php
/** Menerima pengembalian buku. Untuk buku terlambat, pengawas menentukan lama sanksi. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();
$uid = (int) $pengguna['id'];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $koneksi->prepare(
    "SELECT p.*, u.nama, u.kode_anggota, b.judul
     FROM peminjaman p JOIN pengguna u ON u.id = p.pengguna_id JOIN buku b ON b.id = p.buku_id
     WHERE p.id = ? AND p.status = 'dipinjam'"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
if (!$p) {
    set_flash('error', 'Peminjaman tidak ditemukan atau bukunya sudah dikembalikan.');
    redirect('pages/pengawas/peminjaman.php');
}

$hari_ini  = date('Y-m-d');
$terlambat = $p['tgl_jatuh_tempo'] < $hari_ini;
$hari_telat = $terlambat ? (int) round((strtotime($hari_ini) - strtotime($p['tgl_jatuh_tempo'])) / 86400) : 0;
$error = '';
$durasi_isian = (string) pengaturan('sanksi_otomatis_hari', 7);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $durasi = 0;
    if ($terlambat) {
        $durasi_isian = trim($_POST['durasi_sanksi'] ?? '0');
        $durasi = durasi_valid($durasi_isian, 0, 365);
        if ($durasi === null) {
            $error = 'Lama sanksi harus berupa angka 0 sampai 365 hari.';
        }
    }

    if ($error === '') {
        $koneksi->begin_transaction();
        try {
            // Kunci baris agar tidak diproses ganda
            $stmt = $koneksi->prepare("SELECT id FROM peminjaman WHERE id = ? AND status = 'dipinjam' FOR UPDATE");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('Buku ini sudah dicatat kembali oleh pengawas lain.');
            }
            $stmt = $koneksi->prepare(
                "UPDATE peminjaman SET status = 'dikembalikan', tgl_kembali = ?, diterima_oleh = ?, sanksi_dicek = 1 WHERE id = ?"
            );
            $stmt->bind_param('sii', $hari_ini, $uid, $id);
            $stmt->execute();

            $stmt = $koneksi->prepare('UPDATE buku SET stok = stok + 1 WHERE id = ?');
            $stmt->bind_param('i', $p['buku_id']);
            $stmt->execute();

            $catatan_sanksi = '';
            if ($terlambat) {
                $sekarang = date('Y-m-d H:i:s');
                $stmt = $koneksi->prepare(
                    'SELECT id FROM sanksi WHERE peminjaman_id = ? AND dicabut_pada IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE'
                );
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $ada = $stmt->get_result()->fetch_assoc();
                $berakhir = date('Y-m-d H:i:s', strtotime("+$durasi days"));

                if ($ada && $durasi === 0) {
                    $stmt = $koneksi->prepare('UPDATE sanksi SET dicabut_pada = ?, dicabut_oleh = ? WHERE id = ?');
                    $stmt->bind_param('sii', $sekarang, $uid, $ada['id']);
                    $stmt->execute();
                    $catatan_sanksi = ' Sanksi dibatalkan.';
                } elseif ($ada) {
                    // Masa sanksi dihitung ulang mulai hari buku diserahkan
                    $stmt = $koneksi->prepare('UPDATE sanksi SET mulai = ?, berakhir = ? WHERE id = ?');
                    $stmt->bind_param('ssi', $sekarang, $berakhir, $ada['id']);
                    $stmt->execute();
                    $catatan_sanksi = ' Sanksi ' . $durasi . ' hari berlaku mulai hari ini.';
                } elseif ($durasi > 0) {
                    $alasan = 'Terlambat mengembalikan "' . $p['judul'] . '"';
                    $stmt = $koneksi->prepare(
                        "INSERT INTO sanksi (pengguna_id, peminjaman_id, jenis, alasan, mulai, berakhir, dibuat_oleh)
                         VALUES (?, ?, 'terlambat', ?, ?, ?, ?)"
                    );
                    $stmt->bind_param('iisssi', $p['pengguna_id'], $id, $alasan, $sekarang, $berakhir, $uid);
                    $stmt->execute();
                    $catatan_sanksi = ' Sanksi ' . $durasi . ' hari diberikan.';
                }
            }
            $koneksi->commit();
            catat('pengembalian_diterima', 'Menerima "' . $p['judul'] . '" dari ' . $p['nama']
                . ($terlambat ? ' (terlambat ' . $hari_telat . ' hari)' : '') . $catatan_sanksi);
            set_flash('sukses', '"' . $p['judul'] . '" dari ' . $p['nama'] . ' sudah dicatat kembali.' . $catatan_sanksi);
            redirect('pages/pengawas/peminjaman.php');
        } catch (RuntimeException $e) {
            $koneksi->rollback();
            set_flash('error', $e->getMessage());
            redirect('pages/pengawas/peminjaman.php');
        }
    }
}

$judul_halaman = 'Terima pengembalian';
$menu          = 'peminjaman';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Terima pengembalian</h1>
    <p><a href="<?= url('pages/pengawas/peminjaman.php') ?>">Kembali ke daftar peminjaman</a></p>
</header>

<?php if ($error): ?><div class="pesan pesan-error"><?= e($error) ?></div><?php endif; ?>

<div class="dua-lajur">
<form method="post" class="form-susun kertas">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <dl class="rincian rincian-lurus">
        <div><dt>Buku</dt><dd><?= e($p['judul']) ?></dd></div>
        <div><dt>Peminjam</dt><dd><?= e($p['nama']) ?> (<?= e($p['kode_anggota']) ?>)</dd></div>
        <div><dt>Dipinjam</dt><dd><?= e(tanggal_indo($p['tgl_pinjam'])) ?>, batas <?= (int) $p['lama_hari'] ?> hari</dd></div>
        <div><dt>Batas kembali</dt><dd><?= e(tanggal_indo($p['tgl_jatuh_tempo'])) ?></dd></div>
    </dl>

    <?php if ($terlambat): ?>
        <p class="pesan pesan-error">Buku ini terlambat <?= $hari_telat ?> hari.</p>
        <label>Lama sanksi (hari), dihitung mulai hari ini
            <input type="number" name="durasi_sanksi" value="<?= e($durasi_isian) ?>" min="0" max="365" required>
            <small>Isi 0 jika tidak ada sanksi. Isian awal diambil dari aturan perpustakaan.</small>
        </label>
    <?php else: ?>
        <p class="pesan pesan-sukses">Dikembalikan tepat waktu.</p>
    <?php endif; ?>

    <div class="baris-tombol">
        <a class="tombol tombol-garis" href="<?= url('pages/pengawas/peminjaman.php') ?>">Batal</a>
        <button type="submit" class="tombol tombol-utama">Catat dikembalikan</button>
    </div>
</form>

<aside class="panel panel-anggur catatan-panel">
    <h2>Yang terjadi saat dicatat</h2>
    <ul class="daftar-poin">
        <li>Stok buku bertambah satu dan statusnya menjadi dikembalikan.</li>
        <li>Buku tepat waktu: tidak ada sanksi.</li>
        <li>Buku terlambat: lama sanksi mengikuti isianmu, dihitung mulai hari ini. Isi 0 untuk membatalkan sanksi otomatis.</li>
        <li>Peminjam bisa meminjam lagi setelah semua buku telat kembali dan masa sanksi selesai.</li>
    </ul>
</aside>
</div>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
