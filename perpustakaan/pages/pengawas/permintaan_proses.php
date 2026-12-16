<?php
/** Memproses persetujuan / penolakan permintaan pinjam. */
require_once __DIR__ . '/../../config/koneksi.php';
$pengguna = wajib_staf();
wajib_post('pages/pengawas/permintaan.php');

$id   = (int) ($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$uid  = (int) $pengguna['id'];
$balik = 'pages/pengawas/permintaan.php';

$koneksi->begin_transaction();
try {
    // Kunci baris supaya dua pengawas tidak memproses permintaan yang sama
    $stmt = $koneksi->prepare(
        "SELECT p.id, p.pengguna_id, p.buku_id, u.nama, b.judul, b.stok
         FROM peminjaman p JOIN pengguna u ON u.id = p.pengguna_id JOIN buku b ON b.id = p.buku_id
         WHERE p.id = ? AND p.status = 'menunggu' FOR UPDATE"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) {
        throw new RuntimeException('Permintaan tidak ditemukan atau sudah diproses pengawas lain.');
    }
    $sekarang = date('Y-m-d H:i:s');

    if ($aksi === 'setuju') {
        $lama = durasi_valid($_POST['lama_hari'] ?? '', 1, pengaturan('lama_pinjam_maks', 30));
        if ($lama === null) {
            throw new RuntimeException('Batas pengembalian harus 1 sampai ' . pengaturan('lama_pinjam_maks', 30) . ' hari.');
        }
        if ($alasan = alasan_tidak_boleh_pinjam((int) $p['pengguna_id'], false)) {
            throw new RuntimeException($alasan . ' Tolak permintaan ini.');
        }
        if ($p['stok'] < 1) {
            throw new RuntimeException('Stok buku habis.');
        }
        $tgl_pinjam = date('Y-m-d');
        $jatuh      = date('Y-m-d', strtotime("+$lama days"));

        $stmt = $koneksi->prepare('UPDATE buku SET stok = stok - 1 WHERE id = ?');
        $stmt->bind_param('i', $p['buku_id']);
        $stmt->execute();

        $stmt = $koneksi->prepare(
            "UPDATE peminjaman SET status = 'dipinjam', diproses_oleh = ?, tgl_diproses = ?,
                    tgl_pinjam = ?, lama_hari = ?, tgl_jatuh_tempo = ? WHERE id = ?"
        );
        $stmt->bind_param('issisi', $uid, $sekarang, $tgl_pinjam, $lama, $jatuh, $id);
        $stmt->execute();
        $koneksi->commit();

        catat('peminjaman_disetujui', 'Menyetujui "' . $p['judul'] . '" untuk ' . $p['nama'] . ' (' . $lama . ' hari)');
        set_flash('sukses', 'Disetujui. ' . $p['nama'] . ' harus mengembalikan "' . $p['judul'] . '" sebelum ' . tanggal_indo($jatuh) . '.');

    } elseif ($aksi === 'tolak') {
        $alasan = trim($_POST['alasan'] ?? '');
        if (mb_strlen($alasan) > 255) {
            throw new RuntimeException('Alasan penolakan maksimal 255 karakter.');
        }
        $alasan = $alasan !== '' ? $alasan : null;
        $stmt = $koneksi->prepare(
            "UPDATE peminjaman SET status = 'ditolak', diproses_oleh = ?, tgl_diproses = ?, alasan_tolak = ? WHERE id = ?"
        );
        $stmt->bind_param('issi', $uid, $sekarang, $alasan, $id);
        $stmt->execute();
        $koneksi->commit();

        catat('peminjaman_ditolak', 'Menolak "' . $p['judul'] . '" dari ' . $p['nama']);
        set_flash('sukses', 'Permintaan ditolak.');

    } else {
        throw new RuntimeException('Aksi tidak dikenal.');
    }
} catch (RuntimeException $e) {
    $koneksi->rollback();
    set_flash('error', $e->getMessage());
}
redirect($balik);
