<?php
/** Memberi, mengubah lama, dan mencabut sanksi. Lama sanksi sepenuhnya ditentukan pengawas. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();
wajib_post('pages/pengawas/sanksi.php');

$aksi = $_POST['aksi'] ?? '';
$uid  = (int) $pengguna['id'];
$dari_detail = ($_POST['balik'] ?? '') === 'detail';
$sekarang = date('Y-m-d H:i:s');

function ke_halaman(bool $detail, int $pengguna_id): void
{
    redirect($detail ? 'pages/pengawas/peminjam_detail.php?id=' . $pengguna_id : 'pages/pengawas/sanksi.php');
}

if ($aksi === 'beri') {
    $pid    = (int) ($_POST['pengguna_id'] ?? 0);
    $alasan = trim($_POST['alasan'] ?? '');
    $durasi = durasi_valid($_POST['durasi'] ?? '', 1, 365);

    $stmt = $koneksi->prepare("SELECT nama FROM pengguna WHERE id = ? AND peran = 'peminjam'");
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();

    if (!$u) {
        set_flash('error', 'Peminjam tidak ditemukan.');
        redirect('pages/pengawas/sanksi.php');
    }
    if ($alasan === '' || mb_strlen($alasan) > 255) {
        set_flash('error', 'Pelanggaran wajib diisi (maks. 255 karakter).');
    } elseif ($durasi === null) {
        set_flash('error', 'Lama sanksi harus 1 sampai 365 hari.');
    } else {
        $berakhir = date('Y-m-d H:i:s', strtotime("+$durasi days"));
        $stmt = $koneksi->prepare(
            "INSERT INTO sanksi (pengguna_id, jenis, alasan, mulai, berakhir, dibuat_oleh) VALUES (?, 'manual', ?, ?, ?, ?)"
        );
        $stmt->bind_param('isssi', $pid, $alasan, $sekarang, $berakhir, $uid);
        $stmt->execute();
        catat('sanksi_diberikan', 'Memberi sanksi ' . $durasi . ' hari kepada ' . $u['nama'] . ': ' . $alasan);
        set_flash('sukses', 'Sanksi ' . $durasi . ' hari diberikan kepada ' . $u['nama'] . '.');
    }
    ke_halaman($dari_detail, $pid);
}

// ubah & cabut bekerja pada sanksi yang sudah ada dan belum dicabut
$sid = (int) ($_POST['id'] ?? 0);
$stmt = $koneksi->prepare(
    'SELECT s.id, s.pengguna_id, u.nama FROM sanksi s JOIN pengguna u ON u.id = s.pengguna_id
     WHERE s.id = ? AND s.dicabut_pada IS NULL AND s.berakhir > ?'
);
$stmt->bind_param('is', $sid, $sekarang);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();
if (!$s) {
    set_flash('error', 'Sanksi tidak ditemukan atau sudah berakhir.');
    redirect('pages/pengawas/sanksi.php');
}

if ($aksi === 'ubah') {
    $durasi = durasi_valid($_POST['durasi'] ?? '', 1, 365);
    if ($durasi === null) {
        set_flash('error', 'Lama sanksi harus 1 sampai 365 hari.');
    } else {
        $berakhir = date('Y-m-d H:i:s', strtotime("+$durasi days"));
        $stmt = $koneksi->prepare('UPDATE sanksi SET berakhir = ? WHERE id = ?');
        $stmt->bind_param('si', $berakhir, $sid);
        $stmt->execute();
        catat('sanksi_diubah', 'Mengubah sanksi ' . $s['nama'] . ' menjadi ' . $durasi . ' hari dari sekarang');
        set_flash('sukses', 'Sanksi ' . $s['nama'] . ' sekarang berlaku ' . $durasi . ' hari lagi.');
    }
} elseif ($aksi === 'cabut') {
    $stmt = $koneksi->prepare('UPDATE sanksi SET dicabut_pada = ?, dicabut_oleh = ? WHERE id = ?');
    $stmt->bind_param('sii', $sekarang, $uid, $sid);
    $stmt->execute();
    catat('sanksi_dicabut', 'Mencabut sanksi ' . $s['nama']);
    set_flash('sukses', 'Sanksi dicabut. ' . $s['nama'] . ' bisa meminjam lagi.');
} else {
    set_flash('error', 'Aksi tidak dikenal.');
}
ke_halaman($dari_detail, (int) $s['pengguna_id']);
