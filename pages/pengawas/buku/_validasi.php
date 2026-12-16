<?php
// Cegah file ini dibuka langsung lewat URL
defined('BASE_URL') or exit('Akses langsung tidak diizinkan.');
/**
 * Validasi form buku (dipakai tambah.php dan edit.php).
 * Menghasilkan $data (nilai bersih) dan $errors (daftar pesan).
 */
$data = [
    'kategori_id'  => (int) ($_POST['kategori_id'] ?? 0),
    'judul'        => trim($_POST['judul'] ?? ''),
    'penulis'      => trim($_POST['penulis'] ?? ''),
    'penerbit'     => trim($_POST['penerbit'] ?? ''),
    'tahun_terbit' => trim($_POST['tahun_terbit'] ?? ''),
    'isbn'         => trim($_POST['isbn'] ?? ''),
    'deskripsi'    => trim($_POST['deskripsi'] ?? ''),
    'stok'         => trim($_POST['stok'] ?? '0'),
];
$errors = [];

$stmt = $koneksi->prepare('SELECT id FROM kategori WHERE id = ?');
$stmt->bind_param('i', $data['kategori_id']);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $errors[] = 'Pilih rak (kategori) yang valid.';
}
if ($data['judul'] === '' || mb_strlen($data['judul']) > 150) {
    $errors[] = 'Judul wajib diisi (maks. 150 karakter).';
}
if ($data['penulis'] === '' || mb_strlen($data['penulis']) > 100) {
    $errors[] = 'Penulis wajib diisi (maks. 100 karakter).';
}
if (mb_strlen($data['penerbit']) > 100) {
    $errors[] = 'Penerbit maksimal 100 karakter.';
}
if ($data['tahun_terbit'] !== '' &&
    (!ctype_digit($data['tahun_terbit']) || $data['tahun_terbit'] < 1000 || $data['tahun_terbit'] > (int) date('Y') + 1)) {
    $errors[] = 'Tahun terbit tidak valid.';
}
if ($data['isbn'] !== '' && !preg_match('/^[0-9Xx-]{10,20}$/', $data['isbn'])) {
    $errors[] = 'ISBN hanya boleh berisi angka, tanda hubung, atau X (10–20 karakter).';
}
if (mb_strlen($data['deskripsi']) > 3000) {
    $errors[] = 'Sinopsis maksimal 3000 karakter.';
}
if (!ctype_digit($data['stok']) || (int) $data['stok'] > 9999) {
    $errors[] = 'Stok harus berupa angka 0–9999.';
}

$data['penerbit']     = $data['penerbit'] !== '' ? $data['penerbit'] : null;
$data['tahun_terbit'] = $data['tahun_terbit'] !== '' ? (int) $data['tahun_terbit'] : null;
$data['isbn']         = $data['isbn'] !== '' ? $data['isbn'] : null;
$data['deskripsi']    = $data['deskripsi'] !== '' ? $data['deskripsi'] : null;
$data['stok']         = ctype_digit((string) $data['stok']) ? (int) $data['stok'] : 0;
