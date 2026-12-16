<?php
/** Akun saya untuk admin dan pengawas: ubah nama, kontak, dan kata sandi. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();

$stmt = $koneksi->prepare('SELECT nama, username, email, telepon, peran, password FROM pengguna WHERE id = ?');
$stmt->bind_param('i', $pengguna['id']);
$stmt->execute();
$akun = $stmt->get_result()->fetch_assoc();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'profil') {
        $nama    = trim($_POST['nama'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');
        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors[] = 'Nama wajib diisi (maks. 100 karakter).';
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($telepon !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $telepon)) {
            $errors[] = 'Nomor telepon hanya boleh berisi angka, spasi, + dan -.';
        }
        if (!$errors) {
            $email   = $email !== '' ? $email : null;
            $telepon = $telepon !== '' ? $telepon : null;
            $stmt = $koneksi->prepare('UPDATE pengguna SET nama = ?, email = ?, telepon = ? WHERE id = ?');
            $stmt->bind_param('sssi', $nama, $email, $telepon, $pengguna['id']);
            $stmt->execute();
            set_flash('sukses', 'Data akun disimpan.');
            redirect('pages/staf/akun.php');
        }
        $akun = array_merge($akun, ['nama' => $nama, 'email' => $email, 'telepon' => $telepon]);
    }

    if ($aksi === 'sandi') {
        $lama  = $_POST['sandi_lama'] ?? '';
        $baru  = $_POST['sandi_baru'] ?? '';
        $ulang = $_POST['sandi_ulang'] ?? '';
        if (!password_verify($lama, $akun['password'])) {
            $errors[] = 'Kata sandi lama salah.';
        }
        if (strlen($baru) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        }
        if ($baru !== $ulang) {
            $errors[] = 'Konfirmasi kata sandi baru tidak sama.';
        }
        if (!$errors) {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE pengguna SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $pengguna['id']);
            $stmt->execute();
            set_flash('sukses', 'Kata sandi diganti.');
            redirect('pages/staf/akun.php');
        }
    }
}

$judul_halaman = 'Akun saya';
$menu          = 'akun_staf';
require __DIR__ . '/../../includes/staf_atas.php';
?>
<header class="kepala-staf">
    <h1>Akun saya</h1>
    <p>Masuk sebagai <strong><?= e(nama_peran($akun['peran'])) ?></strong> dengan username <strong><?= e($akun['username']) ?></strong>.</p>
</header>

<?php if ($errors): ?>
    <div class="pesan pesan-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="dua-blok">
    <form method="post" class="form-susun kertas">
        <h2>Data diri</h2>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
        <label>Nama lengkap
            <input type="text" name="nama" value="<?= e($akun['nama']) ?>" maxlength="100" required>
            <small>Nama ini tampil di sapaan dashboard dan di catatan aktivitas.</small>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($akun['email']) ?>" maxlength="100">
        </label>
        <label>Telepon
            <input type="tel" name="telepon" value="<?= e($akun['telepon']) ?>" maxlength="20">
        </label>
        <button type="submit" class="tombol tombol-utama">Simpan data</button>
    </form>

    <form method="post" class="form-susun kertas">
        <h2>Ganti kata sandi</h2>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
        <label>Kata sandi lama
            <input type="password" name="sandi_lama" required autocomplete="current-password">
        </label>
        <label>Kata sandi baru
            <input type="password" name="sandi_baru" minlength="6" required autocomplete="new-password">
        </label>
        <label>Ulangi kata sandi baru
            <input type="password" name="sandi_ulang" minlength="6" required autocomplete="new-password">
        </label>
        <button type="submit" class="tombol tombol-utama">Ganti kata sandi</button>
    </form>
</div>
<?php require __DIR__ . '/../../includes/staf_bawah.php'; ?>
