<?php
/** Keputusan admin atas akun pengawas: setujui, tolak, nonaktifkan. */
require_once __DIR__ . '/../../config/koneksi.php';
$admin = wajib_login(['admin']);
wajib_post('pages/admin/pengawas.php');

$id      = (int) ($_POST['id'] ?? 0);
$aksi    = $_POST['aksi'] ?? '';
$catatan = trim($_POST['catatan'] ?? '');
$catatan = ($catatan !== '' && mb_strlen($catatan) <= 255) ? $catatan : null;
$sekarang = date('Y-m-d H:i:s');
$aid = (int) $admin['id'];

$stmt = $koneksi->prepare("SELECT id, nama, status FROM pengguna WHERE id = ? AND peran = 'pengawas'");
$stmt->bind_param('i', $id);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u) {
    set_flash('error', 'Akun pengawas tidak ditemukan.');
    redirect('pages/admin/pengawas.php');
}

if ($aksi === 'setujui') {
    $stmt = $koneksi->prepare(
        "UPDATE pengguna SET status = 'aktif', catatan_status = NULL, disetujui_oleh = ?, disetujui_pada = ? WHERE id = ?"
    );
    $stmt->bind_param('isi', $aid, $sekarang, $id);
    $stmt->execute();
    catat('pengawas_disetujui', 'Menyetujui ' . $u['nama'] . ' sebagai pengawas');
    set_flash('sukses', $u['nama'] . ' sekarang bisa masuk sebagai pengawas.');
    redirect('pages/admin/pengawas.php?status=aktif');
} elseif ($aksi === 'tolak' && $u['status'] === 'menunggu') {
    $stmt = $koneksi->prepare("UPDATE pengguna SET status = 'ditolak', catatan_status = ? WHERE id = ?");
    $stmt->bind_param('si', $catatan, $id);
    $stmt->execute();
    catat('pengawas_ditolak', 'Menolak pendaftaran pengawas ' . $u['nama']);
    set_flash('sukses', 'Pendaftaran ' . $u['nama'] . ' ditolak.');
} elseif ($aksi === 'nonaktifkan' && $u['status'] === 'aktif') {
    $stmt = $koneksi->prepare("UPDATE pengguna SET status = 'nonaktif', catatan_status = ? WHERE id = ?");
    $stmt->bind_param('si', $catatan, $id);
    $stmt->execute();
    catat('pengawas_dinonaktifkan', 'Menonaktifkan pengawas ' . $u['nama']);
    set_flash('sukses', 'Akun ' . $u['nama'] . ' dinonaktifkan.');
} else {
    set_flash('error', 'Aksi tidak bisa dilakukan pada status akun ini.');
}
redirect('pages/admin/pengawas.php');
