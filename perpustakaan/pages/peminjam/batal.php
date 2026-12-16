<?php
/** Peminjam membatalkan permintaan yang belum disetujui. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_login(['peminjam']);
wajib_post('pages/peminjam/pinjaman.php');

$id = (int) ($_POST['id'] ?? 0);
$stmt = $koneksi->prepare(
    "UPDATE peminjaman SET status = 'dibatalkan' WHERE id = ? AND pengguna_id = ? AND status = 'menunggu'"
);
$stmt->bind_param('ii', $id, $pengguna['id']);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    catat('peminjaman_dibatalkan', $pengguna['nama'] . ' membatalkan permintaan #' . $id);
    set_flash('sukses', 'Permintaan dibatalkan.');
} else {
    set_flash('error', 'Permintaan tidak bisa dibatalkan (mungkin sudah diproses pengawas).');
}
redirect('pages/peminjam/pinjaman.php');
