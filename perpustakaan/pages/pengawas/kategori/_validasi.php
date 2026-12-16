<?php
defined('BASE_URL') or exit('Akses langsung tidak diizinkan.');
/** Validasi form kategori. Butuh $koneksi dan (saat edit) $id. Menghasilkan $data dan $errors. */
$data = [
    'nama_kategori' => trim($_POST['nama_kategori'] ?? ''),
    'keterangan'    => trim($_POST['keterangan'] ?? ''),
    'warna'         => $_POST['warna'] ?? '',
];
$errors = [];
$id_sendiri = $id ?? 0;

if ($data['nama_kategori'] === '' || mb_strlen($data['nama_kategori']) > 50) {
    $errors[] = 'Nama rak wajib diisi (maks. 50 karakter).';
}
if (mb_strlen($data['keterangan']) > 255) {
    $errors[] = 'Keterangan maksimal 255 karakter.';
}
if (!array_key_exists($data['warna'], WARNA_KATEGORI)) {
    $errors[] = 'Pilih salah satu warna rak.';
}
if (!$errors) {
    $stmt = $koneksi->prepare('SELECT id FROM kategori WHERE nama_kategori = ? AND id <> ?');
    $stmt->bind_param('si', $data['nama_kategori'], $id_sendiri);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = 'Sudah ada rak dengan nama itu.';
    }
}
$data['keterangan'] = $data['keterangan'] !== '' ? $data['keterangan'] : null;
