<?php
require_once __DIR__ . '/../config/koneksi.php';

if ($u = pengguna_sekarang()) {
    redirect(beranda_peran($u['peran']));
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        // Prepared statement: input pengguna tidak pernah digabung langsung ke SQL
        $stmt = $koneksi->prepare(
            'SELECT id, nama, password, peran, status, catatan_status FROM pengguna WHERE username = ?'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Username atau kata sandi salah.';
        } elseif ($user['status'] === 'menunggu') {
            $error = 'Pendaftaran pengawas Anda masih menunggu persetujuan admin. Coba lagi setelah disetujui.';
        } elseif ($user['status'] === 'ditolak') {
            $error = 'Pendaftaran pengawas Anda ditolak admin.' . ($user['catatan_status'] ? ' Catatan: ' . $user['catatan_status'] : '');
        } elseif ($user['status'] === 'nonaktif') {
            $error = 'Akun ini dinonaktifkan.' . ($user['catatan_status'] ? ' Catatan: ' . $user['catatan_status'] : '') . ' Hubungi admin.';
        } else {
            session_regenerate_id(true); // cegah session fixation
            $_SESSION['user_id'] = (int) $user['id'];
            set_flash('sukses', 'Selamat datang, ' . $user['nama'] . '.');
            redirect(beranda_peran($user['peran']));
        }
    }
}

$judul_halaman = 'Masuk';
$menu          = 'login';
$kelas_body    = 'halaman-auth';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth">
    <div class="auth-teks">
        <h1>Masuk ke Pustaka Kita</h1>
        <p>Peminjam bisa mengajukan buku dan memantau batas pengembaliannya. Pengawas dan pemilik masuk dari halaman yang sama.</p>
    </div>

    <form method="post" class="form-susun auth-form">
        <?php if ($error): ?><div class="pesan pesan-error"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username">
        </label>
        <label>Kata sandi
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="tombol tombol-utama tombol-penuh">Masuk</button>
        <p class="auth-ganti">Belum punya akun? <a href="<?= url('auth/register.php') ?>">Daftar</a></p>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
