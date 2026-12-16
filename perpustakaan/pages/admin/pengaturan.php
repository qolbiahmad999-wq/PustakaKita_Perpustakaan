<?php
/** Aturan umum perpustakaan yang berlaku untuk semua peminjam. */
require_once __DIR__ . '/../../config/koneksi.php';
wajib_login(['admin']);

$aturan = [
    'maks_pinjam_aktif'    => ['Buku maksimal per peminjam', 'Jumlah buku yang boleh dipinjam sekaligus, termasuk permintaan yang masih menunggu.', 1, 20, 'buku'],
    'lama_pinjam_default'  => ['Batas pengembalian awal', 'Isian awal saat pengawas menyetujui peminjaman. Pengawas tetap bisa mengubahnya.', 1, 365, 'hari'],
    'lama_pinjam_maks'     => ['Batas pengembalian terlama', 'Pengawas tidak bisa memberi batas lebih lama dari ini.', 1, 365, 'hari'],
    'sanksi_otomatis_hari' => ['Sanksi otomatis saat terlambat', 'Lama sanksi yang dipasang sistem begitu batas pengembalian lewat. Isi 0 untuk mematikan; pengawas masih bisa memberi sanksi manual.', 0, 365, 'hari'],
];

$errors = [];
$nilai  = [];
foreach ($aturan as $kunci => $a) {
    $nilai[$kunci] = pengaturan($kunci);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach ($aturan as $kunci => [$nama, , $min, $maks]) {
        $v = durasi_valid($_POST[$kunci] ?? '', $min, $maks);
        if ($v === null) {
            $errors[] = $nama . ' harus angka antara ' . $min . ' dan ' . $maks . '.';
        } else {
            $nilai[$kunci] = $v;
        }
    }
    if (!$errors && $nilai['lama_pinjam_default'] > $nilai['lama_pinjam_maks']) {
        $errors[] = 'Batas pengembalian awal tidak boleh lebih besar dari batas terlama.';
    }
    if (!$errors) {
        $stmt = $koneksi->prepare('UPDATE pengaturan SET nilai = ? WHERE kunci = ?');
        foreach ($nilai as $kunci => $v) {
            $stmt->bind_param('is', $v, $kunci);
            $stmt->execute();
        }
        catat('pengaturan_diubah', 'Mengubah aturan perpustakaan');
        set_flash('sukses', 'Aturan perpustakaan disimpan.');
        redirect('pages/admin/pengaturan.php');
    }
}

$judul_halaman = 'Aturan perpustakaan';
$menu          = 'pengaturan';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Aturan perpustakaan</h1>
    <p>Perubahan langsung berlaku untuk permintaan dan sanksi berikutnya.</p>
</header>

<?php if ($errors): ?>
    <div class="pesan pesan-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="dua-lajur">
<form method="post" class="form-susun kertas">
    <?= csrf_field() ?>
    <?php foreach ($aturan as $kunci => [$nama, $bantuan, $min, $maks, $satuan]): ?>
        <label><?= e($nama) ?> (<?= e($satuan) ?>)
            <input type="number" name="<?= e($kunci) ?>" value="<?= (int) $nilai[$kunci] ?>" min="<?= $min ?>" max="<?= $maks ?>" required>
            <small><?= e($bantuan) ?></small>
        </label>
    <?php endforeach; ?>
    <div class="baris-tombol">
        <button type="submit" class="tombol tombol-utama">Simpan aturan</button>
    </div>
</form>

<aside class="panel panel-petrol catatan-panel">
    <h2>Cara aturan bekerja</h2>
    <ul class="daftar-poin">
        <li>Peminjam yang sudah mencapai batas buku tidak bisa mengajukan lagi sampai ada yang dikembalikan.</li>
        <li>Pengawas melihat isian batas pengembalian dari angka awal, tapi bebas mengubahnya sampai batas terlama.</li>
        <li>Sanksi otomatis dipasang saat batas lewat. Pengawas bisa mengubah lamanya saat buku dikembalikan.</li>
    </ul>
</aside>
</div>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
