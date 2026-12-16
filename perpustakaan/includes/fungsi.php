<?php
/**
 * Kumpulan fungsi bantu yang dipakai di banyak halaman.
 */

const MAKS_UKURAN_UPLOAD = 2 * 1024 * 1024;          // 2 MB
const EKSTENSI_GAMBAR    = ['jpg', 'jpeg', 'png', 'webp'];
const MIME_GAMBAR        = ['image/jpeg', 'image/png', 'image/webp'];
const PER_HALAMAN        = 12;                       // buku per halaman katalog
const PER_HALAMAN_STAF   = 15;                       // baris per halaman tabel staf

/** Warna punggung rak/sampul yang boleh dipilih pengawas (kunci => nama tampil). */
const WARNA_KATEGORI = [
    'oxblood' => 'Merah anggur',
    'rust'    => 'Karat',
    'ochre'   => 'Kuning tua',
    'moss'    => 'Hijau lumut',
    'petrol'  => 'Biru petrol',
    'indigo'  => 'Nila',
    'plum'    => 'Ungu',
    'slate'   => 'Abu baja',
    'ink'     => 'Hitam tinta',
];

/** Escape output untuk mencegah XSS. */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/** URL lengkap dari path relatif terhadap root proyek. */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* =========================================================
   Pesan flash & CSRF
   ========================================================= */

function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampil_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="pesan pesan-' . e($f['tipe']) . '" role="status">' . e($f['pesan']) . '</div>';
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function cek_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        die('Permintaan tidak valid (token CSRF salah). Silakan muat ulang halaman.');
    }
}

/** Halaman aksi (hapus, setujui, dll.) hanya menerima POST. */
function wajib_post(string $kembali): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($kembali);
    }
    cek_csrf();
}

/* =========================================================
   Pengaturan, peran, dan login
   ========================================================= */

/** Baca satu nilai dari tabel pengaturan. */
function pengaturan(string $kunci, int $default = 0): int
{
    global $koneksi;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach ($koneksi->query('SELECT kunci, nilai FROM pengaturan') as $baris) {
            $cache[$baris['kunci']] = (int) $baris['nilai'];
        }
    }
    return $cache[$kunci] ?? $default;
}

/** Halaman utama tiap peran. */
function beranda_peran(string $peran): string
{
    return match ($peran) {
        'admin'    => 'pages/admin/dashboard.php',
        'pengawas' => 'pages/pengawas/dashboard.php',
        default    => 'index.php',
    };
}

function nama_peran(string $peran): string
{
    return ['admin' => 'Admin', 'pengawas' => 'Pengawas', 'peminjam' => 'Peminjam'][$peran] ?? $peran;
}

/** Data akun yang sedang login (selalu dibaca ulang dari DB), atau null. */
function pengguna_sekarang(): ?array
{
    global $koneksi;
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $koneksi->prepare('SELECT id, nama, username, peran, status FROM pengguna WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    // Akun yang dinonaktifkan admin langsung ditendang keluar
    if ($u && $u['status'] === 'aktif') {
        $cache = $u;
    }
    return $cache;
}

/**
 * Proteksi halaman. $peran = daftar peran yang boleh masuk (kosong = semua yang login).
 * Mengembalikan data akun agar bisa dipakai halaman pemanggil.
 */
function wajib_login(array $peran = []): array
{
    $u = pengguna_sekarang();
    if (!$u) {
        unset($_SESSION['user_id']);
        set_flash('error', 'Silakan masuk terlebih dahulu.');
        redirect('auth/login.php');
    }
    if ($peran && !in_array($u['peran'], $peran, true)) {
        set_flash('error', 'Halaman itu bukan untuk akun ' . nama_peran($u['peran']) . '.');
        redirect(beranda_peran($u['peran']));
    }
    return $u;
}

/* =========================================================
   Jejak aktivitas
   ========================================================= */

function catat(string $aksi, string $keterangan, bool $oleh_sistem = false): void
{
    global $koneksi;
    $pengguna_id = (!$oleh_sistem && isset($_SESSION['user_id'])) ? (int) $_SESSION['user_id'] : null;
    $waktu = date('Y-m-d H:i:s');
    $keterangan = mb_substr($keterangan, 0, 255);
    $stmt = $koneksi->prepare('INSERT INTO aktivitas (pengguna_id, aksi, keterangan, waktu) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isss', $pengguna_id, $aksi, $keterangan, $waktu);
    $stmt->execute();
}

/* =========================================================
   Aturan peminjaman & sanksi
   ========================================================= */

/** Sanksi yang sedang berlaku untuk seorang peminjam (atau null). */
function sanksi_aktif(int $pengguna_id): ?array
{
    global $koneksi;
    $sekarang = date('Y-m-d H:i:s');
    $stmt = $koneksi->prepare(
        'SELECT * FROM sanksi WHERE pengguna_id = ? AND dicabut_pada IS NULL AND berakhir > ?
         ORDER BY berakhir DESC LIMIT 1'
    );
    $stmt->bind_param('is', $pengguna_id, $sekarang);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Jumlah buku yang sudah lewat batas pengembalian tapi belum kembali. */
function jumlah_terlambat(int $pengguna_id): int
{
    global $koneksi;
    $hari_ini = date('Y-m-d');
    $stmt = $koneksi->prepare(
        "SELECT COUNT(*) FROM peminjaman WHERE pengguna_id = ? AND status = 'dipinjam' AND tgl_jatuh_tempo < ?"
    );
    $stmt->bind_param('is', $pengguna_id, $hari_ini);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
}

/**
 * Alasan seorang peminjam belum boleh meminjam, atau null jika boleh.
 * $hitung_menunggu = true  -> saat mengajukan (permintaan menunggu ikut dihitung)
 * $hitung_menunggu = false -> saat pengawas menyetujui
 */
function alasan_tidak_boleh_pinjam(int $pengguna_id, bool $hitung_menunggu = true): ?string
{
    global $koneksi;

    if ($sanksi = sanksi_aktif($pengguna_id)) {
        return 'Hak pinjam sedang dibekukan sampai ' . tanggal_waktu_indo($sanksi['berakhir'])
             . '. Alasan: ' . $sanksi['alasan'] . '.';
    }
    if ($n = jumlah_terlambat($pengguna_id)) {
        return 'Masih ada ' . $n . ' buku yang lewat batas pengembalian. Kembalikan dulu sebelum meminjam lagi.';
    }

    $status = $hitung_menunggu ? "('menunggu','dipinjam')" : "('dipinjam')";
    $stmt = $koneksi->prepare("SELECT COUNT(*) FROM peminjaman WHERE pengguna_id = ? AND status IN $status");
    $stmt->bind_param('i', $pengguna_id);
    $stmt->execute();
    $aktif = (int) $stmt->get_result()->fetch_row()[0];
    $maks  = pengaturan('maks_pinjam_aktif', 3);
    if ($aktif >= $maks) {
        return 'Batas peminjaman tercapai (' . $maks . ' buku sekaligus).';
    }
    return null;
}

/**
 * Dipanggil di setiap request. Buku yang lewat jatuh tempo diberi sanksi otomatis
 * (lama sanksi diatur di Pengaturan, dan bisa diubah pengawas kapan saja).
 * Kolom sanksi_dicek memastikan satu peminjaman hanya diproses satu kali.
 */
function perbarui_keterlambatan(): void
{
    global $koneksi;
    $hari_ini = date('Y-m-d');
    $stmt = $koneksi->prepare(
        "SELECT p.id, p.pengguna_id, b.judul
         FROM peminjaman p JOIN buku b ON b.id = p.buku_id
         WHERE p.status = 'dipinjam' AND p.sanksi_dicek = 0 AND p.tgl_jatuh_tempo < ?"
    );
    $stmt->bind_param('s', $hari_ini);
    $stmt->execute();
    $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($daftar as $p) {
        // "Klaim" dulu: hanya satu request yang berhasil mengubah 0 -> 1
        $klaim = $koneksi->prepare('UPDATE peminjaman SET sanksi_dicek = 1 WHERE id = ? AND sanksi_dicek = 0');
        $klaim->bind_param('i', $p['id']);
        $klaim->execute();
        if ($klaim->affected_rows !== 1) {
            continue;
        }
        $hari = pengaturan('sanksi_otomatis_hari', 7);
        if ($hari < 1) {
            continue; // sanksi otomatis dimatikan; pengawas memberi sanksi manual
        }
        $mulai    = date('Y-m-d H:i:s');
        $berakhir = date('Y-m-d H:i:s', strtotime("+$hari days"));
        $alasan   = 'Terlambat mengembalikan "' . $p['judul'] . '"';
        $ins = $koneksi->prepare(
            "INSERT INTO sanksi (pengguna_id, peminjaman_id, jenis, alasan, mulai, berakhir)
             VALUES (?, ?, 'terlambat', ?, ?, ?)"
        );
        $ins->bind_param('iisss', $p['pengguna_id'], $p['id'], $alasan, $mulai, $berakhir);
        $ins->execute();
        catat('sanksi_otomatis', 'Sistem memberi sanksi ' . $hari . ' hari karena terlambat: ' . $p['judul'], true);
    }
}

/* =========================================================
   Upload gambar
   ========================================================= */

/**
 * Validasi & simpan gambar ke assets/uploads/.
 * Mengembalikan nama file baru, atau null jika tidak ada file / gagal.
 * Jika gagal, pesan kesalahan diisi ke $error.
 */
function upload_gambar(array $file, ?string &$error): ?string
{
    $error = null;

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $error = 'Ukuran gambar maksimal 2 MB.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gagal mengunggah gambar (kode ' . (int) $file['error'] . ').';
        return null;
    }
    if ($file['size'] > MAKS_UKURAN_UPLOAD) {
        $error = 'Ukuran gambar maksimal 2 MB.';
        return null;
    }
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, EKSTENSI_GAMBAR, true)) {
        $error = 'Format gambar harus JPG, JPEG, PNG, atau WEBP.';
        return null;
    }
    // Cek isi file yang sebenarnya, bukan hanya nama/ekstensinya
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, MIME_GAMBAR, true) || @getimagesize($file['tmp_name']) === false) {
        $error = 'File yang diunggah bukan gambar yang valid.';
        return null;
    }
    $nama_baru = 'sampul_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ekstensi;
    $tujuan    = __DIR__ . '/../assets/uploads/' . $nama_baru;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        $error = 'Gagal menyimpan gambar ke server.';
        return null;
    }
    return $nama_baru;
}

function hapus_gambar(?string $nama_file): void
{
    if ($nama_file) {
        $path = __DIR__ . '/../assets/uploads/' . basename($nama_file);
        if (is_file($path)) {
            unlink($path);
        }
    }
}

function url_sampul(string $nama_file): string
{
    return url('assets/uploads/' . rawurlencode(basename($nama_file)));
}

/**
 * Sampul buku. Jika belum ada foto, dibuat sampul kain polos bertuliskan judul
 * dengan warna kategorinya (kolom 'warna' dari tabel kategori).
 */
function sampul_html(array $buku, string $kelas = ''): string
{
    $judul = e($buku['judul']);
    if (!empty($buku['sampul'])) {
        return '<div class="sampul ' . $kelas . '"><img src="' . url_sampul($buku['sampul'])
             . '" alt="Sampul buku ' . $judul . '" loading="lazy"></div>';
    }
    $warna = array_key_exists($buku['warna'] ?? '', WARNA_KATEGORI) ? $buku['warna'] : 'slate';
    return '<div class="sampul sampul-polos warna-' . $warna . ' ' . $kelas . '" role="img" aria-label="Sampul buku '
         . $judul . '"><span class="sampul-judul">' . $judul . '</span><span class="sampul-penulis">'
         . e($buku['penulis']) . '</span></div>';
}

/* =========================================================
   Format tampilan
   ========================================================= */

function tanggal_indo(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tanggal);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function tanggal_waktu_indo(?string $waktu): string
{
    return $waktu ? tanggal_indo($waktu) . ', ' . date('H.i', strtotime($waktu)) : '-';
}

function tanggal_valid(string $tanggal): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    return $d && $d->format('Y-m-d') === $tanggal;
}

/** Selisih hari dari hari ini ke tanggal jatuh tempo (negatif = sudah lewat). */
function sisa_hari(string $jatuh_tempo): int
{
    return (int) round((strtotime($jatuh_tempo) - strtotime(date('Y-m-d'))) / 86400);
}

function teks_sisa(int $sisa): string
{
    if ($sisa > 1)  return $sisa . ' hari lagi';
    if ($sisa === 1) return 'Besok';
    if ($sisa === 0) return 'Hari ini';
    return 'Terlambat ' . abs($sisa) . ' hari';
}

/** Label status peminjaman untuk tampilan: [teks, kelas CSS]. */
function label_peminjaman(array $p): array
{
    if ($p['status'] === 'dipinjam' && $p['tgl_jatuh_tempo'] < date('Y-m-d')) {
        return ['Terlambat', 'terlambat'];
    }
    return [
        'menunggu'     => ['Menunggu persetujuan', 'menunggu'],
        'ditolak'      => ['Ditolak', 'ditolak'],
        'dipinjam'     => ['Dipinjam', 'dipinjam'],
        'dikembalikan' => ['Dikembalikan', 'selesai'],
        'dibatalkan'   => ['Dibatalkan', 'ditolak'],
    ][$p['status']];
}

function label_status(array $p): string
{
    [$teks, $kelas] = label_peminjaman($p);
    return '<span class="status status-' . $kelas . '">' . e($teks) . '</span>';
}

/* =========================================================
   Paginasi
   ========================================================= */

/** Tautan halaman dengan tetap membawa parameter pencarian/filter. */
function tautan_halaman(array $query, int $halaman): string
{
    $query['hal'] = $halaman;
    return '?' . http_build_query(array_filter($query, fn($v) => $v !== '' && $v !== 0 && $v !== null));
}

function paginasi(int $total, int $halaman, int $per_halaman, array $query, string $jangkar = ''): string
{
    $jumlah = (int) ceil($total / $per_halaman);
    if ($jumlah <= 1) {
        return '';
    }
    $html = '<nav class="paginasi" aria-label="Halaman">';
    if ($halaman > 1) {
        $html .= '<a href="' . e(tautan_halaman($query, $halaman - 1) . $jangkar) . '" rel="prev">Sebelumnya</a>';
    }
    $html .= '<span>Halaman ' . $halaman . ' dari ' . $jumlah . '</span>';
    if ($halaman < $jumlah) {
        $html .= '<a href="' . e(tautan_halaman($query, $halaman + 1) . $jangkar) . '" rel="next">Berikutnya</a>';
    }
    return $html . '</nav>';
}

function halaman_sekarang(): int
{
    return max(1, (int) ($_GET['hal'] ?? 1));
}

/** Pilihan warna kategori sebagai radio bergambar contoh warna. */
function pilihan_warna(string $terpilih): string
{
    $html = '<fieldset class="pilihan-warna"><legend>Warna punggung rak</legend>';
    foreach (WARNA_KATEGORI as $kunci => $nama) {
        $html .= '<label><input type="radio" name="warna" value="' . $kunci . '"'
               . ($kunci === $terpilih ? ' checked' : '') . '>'
               . '<span class="contoh-warna warna-' . $kunci . '"></span><span>' . e($nama) . '</span></label>';
    }
    return $html . '</fieldset>';
}

/* =========================================================
   Akses staf (pengawas + admin)
   ========================================================= */

/** Halaman meja pengawas boleh dibuka pengawas dan admin (pemilik). */
function wajib_staf(): array
{
    return wajib_login(['pengawas', 'admin']);
}

/** Ambil durasi hari dari input form; null jika tidak valid. */
function durasi_valid($nilai, int $min = 1, int $maks = 365): ?int
{
    if (!is_string($nilai) && !is_int($nilai)) {
        return null;
    }
    $nilai = trim((string) $nilai);
    if (!ctype_digit($nilai)) {
        return null;
    }
    $n = (int) $nilai;
    return ($n >= $min && $n <= $maks) ? $n : null;
}

/* =========================================================
   Tema tampilan (terang / gelap / otomatis ikut perangkat)
   Pilihan disimpan di cookie lewat tema.php, tanpa JavaScript.
   ========================================================= */

function tema_sekarang(): string
{
    $t = $_COOKIE['tema'] ?? '';
    return in_array($t, ['terang', 'gelap'], true) ? $t : 'otomatis';
}

/** Atribut untuk tag <html>. Mode otomatis tidak memasang atribut (CSS membaca pengaturan perangkat). */
function atribut_tema(): string
{
    $t = tema_sekarang();
    return $t === 'otomatis' ? '' : ' data-tema="' . $t . '"';
}

/** Tiga tombol pilihan tema. */
function form_tema(): string
{
    $t     = tema_sekarang();
    $balik = e($_SERVER['REQUEST_URI'] ?? BASE_URL);
    $html  = '<form method="post" action="' . url('tema.php') . '" class="tema-pilih" aria-label="Pilih tampilan">'
           . csrf_field() . '<input type="hidden" name="balik" value="' . $balik . '">';
    foreach (['terang' => 'Terang', 'otomatis' => 'Auto', 'gelap' => 'Gelap'] as $kunci => $nama) {
        $html .= '<button type="submit" name="mode" value="' . $kunci . '"'
               . ($t === $kunci ? ' class="aktif" aria-pressed="true"' : ' aria-pressed="false"') . '>' . $nama . '</button>';
    }
    return $html . '</form>';
}
