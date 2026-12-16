<?php
defined('BASE_URL') or exit('Akses langsung tidak diizinkan.');
/** Form buku bersama (tambah & edit). Butuh: $buku, $daftar_kategori, $errors, $teks_tombol. */
?>
<?php if ($errors): ?>
    <div class="pesan pesan-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-buku">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAKS_UKURAN_UPLOAD ?>">

    <div class="form-buku-sampul kertas">
        <h2>Tampilan buku</h2>
        <?php
            $pratinjau = $buku;
            $pratinjau['warna'] = '';
            foreach ($daftar_kategori as $k) {
                if ((int) $k['id'] === (int) ($buku['kategori_id'] ?? 0)) { $pratinjau['warna'] = $k['warna']; }
            }
            $pratinjau['judul']   = $buku['judul'] !== '' ? $buku['judul'] : 'Judul buku';
            $pratinjau['penulis'] = $buku['penulis'] !== '' ? $buku['penulis'] : 'Penulis';
            echo sampul_html($pratinjau, 'sampul-sedang');
        ?>
        <label>Foto sampul
            <input type="file" name="sampul" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <small>JPG, PNG, atau WEBP, maksimal 2 MB. Foto baru tampil setelah kamu menekan tombol simpan. Tanpa foto, katalog menampilkan sampul polos berwarna rak.</small>
        </label>
        <?php if (!empty($buku['sampul'])): ?>
            <label class="centang"><input type="checkbox" name="hapus_sampul" value="1"> Hapus foto sampul saat ini</label>
        <?php endif; ?>
    </div>

    <div class="form-buku-data kertas">
        <h2>Data buku</h2>
        <div class="form-susun">
            <label>Judul *
                <input type="text" name="judul" value="<?= e($buku['judul']) ?>" maxlength="150" required>
            </label>
            <div class="dua-kolom">
                <label>Penulis *
                    <input type="text" name="penulis" value="<?= e($buku['penulis']) ?>" maxlength="100" required>
                </label>
                <label>Rak (kategori) *
                    <select name="kategori_id" required>
                        <option value="">Pilih rak</option>
                        <?php foreach ($daftar_kategori as $k): ?>
                            <option value="<?= (int) $k['id'] ?>" <?= (int) $buku['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label>Sinopsis
                <textarea name="deskripsi" rows="5" maxlength="3000"><?= e($buku['deskripsi']) ?></textarea>
            </label>
            <div class="tiga-kolom">
                <label>Penerbit
                    <input type="text" name="penerbit" value="<?= e($buku['penerbit']) ?>" maxlength="100">
                </label>
                <label>Tahun terbit
                    <input type="number" name="tahun_terbit" value="<?= e($buku['tahun_terbit']) ?>" min="1000" max="<?= (int) date('Y') + 1 ?>">
                </label>
                <label>ISBN
                    <input type="text" name="isbn" value="<?= e($buku['isbn']) ?>" maxlength="20">
                </label>
            </div>
            <label class="lebar-kecil">Stok tersedia di rak *
                <input type="number" name="stok" value="<?= (int) $buku['stok'] ?>" min="0" max="9999" required>
            </label>
        </div>
        <div class="baris-tombol">
            <a class="tombol tombol-garis" href="<?= url('pages/pengawas/buku/index.php') ?>">Batal</a>
            <button type="submit" class="tombol tombol-utama"><?= e($teks_tombol) ?></button>
        </div>
    </div>
</form>
