<?php
defined('BASE_URL') or exit('Akses langsung tidak diizinkan.');
/** Form kategori bersama. Butuh: $kat, $errors, $teks_tombol. */
?>
<?php if ($errors): ?>
    <div class="pesan pesan-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="dua-lajur">
<form method="post" class="form-susun kertas">
    <?= csrf_field() ?>
    <label>Nama rak *
        <input type="text" name="nama_kategori" value="<?= e($kat['nama_kategori']) ?>" maxlength="50" required>
    </label>
    <label>Keterangan
        <input type="text" name="keterangan" value="<?= e($kat['keterangan']) ?>" maxlength="255">
    </label>
    <?= pilihan_warna($kat['warna']) ?>
    <div class="baris-tombol">
        <a class="tombol tombol-garis" href="<?= url('pages/pengawas/kategori/index.php') ?>">Batal</a>
        <button type="submit" class="tombol tombol-utama"><?= e($teks_tombol) ?></button>
    </div>
</form>

<aside class="panel panel-anggur catatan-panel">
    <h2>Begini tampilnya di katalog</h2>
    <div class="contoh-rak">
        <div class="punggung warna-<?= e($kat['warna']) ?> tinggi-3" aria-hidden="true">
            <span class="punggung-nama"><?= e($kat['nama_kategori'] !== '' ? $kat['nama_kategori'] : 'Nama rak') ?></span>
            <span class="punggung-jumlah">0</span>
        </div>
    </div>
    <p class="redup">Tiap rak tampil sebagai punggung buku. Tinggi punggung mengikuti banyaknya buku di rak itu.</p>
</aside>
</div>
