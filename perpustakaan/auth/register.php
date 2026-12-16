<?php
require_once __DIR__ . '/../config/koneksi.php';

if ($u = pengguna_sekarang()) {
    redirect(beranda_peran($u['peran']));
}

$errors = [];
$f = ['nama' => '', 'username' => '', 'email' => '', 'telepon' => '', 'jenis' => 'peminjam'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $f['nama']     = trim($_POST['nama'] ?? '');
    $f['username'] = trim($_POST['username'] ?? '');
    $f['email']    = trim($_POST['email'] ?? '');
    $f['telepon']  = trim($_POST['telepon'] ?? '');
    $f['jenis']    = ($_POST['jenis'] ?? '') === 'pengawas' ? 'pengawas' : 'peminjam';
    $password      = $_POST['password'] ?? '';
    $konfirmasi    = $_POST['konfirmasi'] ?? '';

    if ($f['nama'] === '' || mb_strlen($f['nama']) > 100) {
        $errors[] = 'Nama wajib diisi (maks. 100 karakter).';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $f['username'])) {
        $errors[] = 'Username 4–30 karakter, hanya huruf, angka, dan garis bawah.';
    }
    if ($f['email'] !== '' && (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($f['email']) > 100)) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($f['telepon'] !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $f['telepon'])) {
        $errors[] = 'Nomor telepon hanya boleh berisi angka, spasi, + dan -.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi kata sandi tidak sama.';
    }

    if (!$errors) {
        $stmt = $koneksi->prepare('SELECT id FROM pengguna WHERE username = ?');
        $stmt->bind_param('s', $f['username']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username sudah dipakai, pilih yang lain.';
        }
    }

    if (!$errors) {
        $hash   = password_hash($password, PASSWORD_DEFAULT);
        $status = $f['jenis'] === 'pengawas' ? 'menunggu' : 'aktif'; // pengawas harus disetujui admin
        $email   = $f['email'] !== '' ? $f['email'] : null;
        $telepon = $f['telepon'] !== '' ? $f['telepon'] : null;

        $stmt = $koneksi->prepare(
            'INSERT INTO pengguna (nama, username, email, telepon, password, peran, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sssssss', $f['nama'], $f['username'], $email, $telepon, $hash, $f['jenis'], $status);
        $stmt->execute();
        $id = $koneksi->insert_id;

        if ($f['jenis'] === 'peminjam') {
            $kode = 'AGT' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $stmt = $koneksi->prepare('UPDATE pengguna SET kode_anggota = ? WHERE id = ?');
            $stmt->bind_param('si', $kode, $id);
            $stmt->execute();
            set_flash('sukses', 'Akun dibuat. Silakan masuk.');
        } else {
            catat('pengawas_mendaftar', $f['nama'] . ' mendaftar sebagai pengawas dan menunggu persetujuan', true);
            set_flash('info', 'Pendaftaran terkirim. Admin perlu menyetujui akun Anda sebelum bisa masuk.');
        }
        redirect('auth/login.php');
    }
}

$judul_halaman = 'Daftar';
$menu          = 'daftar';
$kelas_body    = 'halaman-auth';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth">
    <div class="auth-teks">
        <h1>Buat akun</h1>
        <p>Akun peminjam langsung aktif. Akun pengawas ditinjau dulu oleh pemilik perpustakaan, seperti melamar menjadi penjaga perpustakaan.</p>
    </div>

    <form method="post" class="form-susun auth-form">
        <?php if ($errors): ?>
            <div class="pesan pesan-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?= csrf_field() ?>

        <fieldset class="pilih-jenis">
            <legend>Saya mendaftar sebagai</legend>
            <label class="pilih-jenis-opsi">
                <input type="radio" name="jenis" value="peminjam" <?= $f['jenis'] === 'peminjam' ? 'checked' : '' ?>>
                <span><strong>Peminjam</strong>Meminjam buku. Aktif setelah daftar.</span>
            </label>
            <label class="pilih-jenis-opsi">
                <input type="radio" name="jenis" value="pengawas" <?= $f['jenis'] === 'pengawas' ? 'checked' : '' ?>>
                <span><strong>Pengawas</strong>Menjaga perpustakaan. Perlu persetujuan admin.</span>
            </label>
        </fieldset>

        <label>Nama lengkap
            <input type="text" name="nama" value="<?= e($f['nama']) ?>" maxlength="100" required>
        </label>
        <div class="dua-kolom">
            <label>Username
                <input type="text" name="username" value="<?= e($f['username']) ?>" pattern="[a-zA-Z0-9_]{4,30}" required autocomplete="username">
            </label>
            <label>Telepon <small>(opsional)</small>
                <input type="tel" name="telepon" value="<?= e($f['telepon']) ?>" maxlength="20">
            </label>
        </div>
        <label>Email <small>(opsional)</small>
            <input type="email" name="email" value="<?= e($f['email']) ?>" maxlength="100">
        </label>
        <div class="dua-kolom">
            <label>Kata sandi
                <input type="password" name="password" minlength="6" required autocomplete="new-password">
            </label>
            <label>Ulangi kata sandi
                <input type="password" name="konfirmasi" minlength="6" required autocomplete="new-password">
            </label>
        </div>
        <button type="submit" class="tombol tombol-utama tombol-penuh">Buat akun</button>
        <p class="auth-ganti">Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk</a></p>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
