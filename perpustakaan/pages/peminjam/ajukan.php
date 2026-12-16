<?php
/** Peminjam mengajukan buku. Belum mengurangi stok: stok berkurang saat pengawas menyetujui. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_login(['peminjam']);
wajib_post('index.php');

$buku_id = (int) ($_POST['buku_id'] ?? 0);

$stmt = $koneksi->prepare('SELECT id, judul, stok FROM buku WHERE id = ?');
$stmt->bind_param('i', $buku_id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();

if (!$buku) {
    set_flash('error', 'Buku tidak ditemukan.');
    redirect('index.php');
}
$balik = 'buku.php?id=' . $buku_id;

$stmt = $koneksi->prepare(
    "SELECT id FROM peminjaman WHERE pengguna_id = ? AND buku_id = ? AND status IN ('menunggu','dipinjam') LIMIT 1"
);
$stmt->bind_param('ii', $pengguna['id'], $buku_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    set_flash('error', 'Kamu sudah mengajukan atau sedang meminjam buku ini.');
    redirect($balik);
}
if ($alasan = alasan_tidak_boleh_pinjam((int) $pengguna['id'])) {
    set_flash('error', $alasan);
    redirect($balik);
}
if ($buku['stok'] < 1) {
    set_flash('error', 'Semua eksemplar sedang dipinjam.');
    redirect($balik);
}

$sekarang = date('Y-m-d H:i:s');
$stmt = $koneksi->prepare("INSERT INTO peminjaman (pengguna_id, buku_id, status, tgl_ajuan) VALUES (?, ?, 'menunggu', ?)");
$stmt->bind_param('iis', $pengguna['id'], $buku_id, $sekarang);
$stmt->execute();

catat('peminjaman_diajukan', $pengguna['nama'] . ' mengajukan "' . $buku['judul'] . '"');
set_flash('sukses', 'Permintaan terkirim. Pengawas akan menyetujui dan menentukan batas pengembalian.');
redirect('pages/peminjam/pinjaman.php');
