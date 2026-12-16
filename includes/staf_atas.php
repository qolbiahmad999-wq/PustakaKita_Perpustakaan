<?php
/**
 * Kerangka halaman admin & pengawas: menu samping + area kerja.
 * Sebelum di-include, isi $judul_halaman dan $menu.
 */
$judul_halaman = $judul_halaman ?? 'Ruang kerja';
$menu          = $menu ?? '';
$pengguna      = pengguna_sekarang();
$adalah_admin  = $pengguna['peran'] === 'admin';

// Angka kecil di menu: pekerjaan yang menunggu
$menunggu_pinjam = (int) $koneksi->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'")->fetch_row()[0];
$menunggu_staf   = $adalah_admin
    ? (int) $koneksi->query("SELECT COUNT(*) FROM pengguna WHERE peran = 'pengawas' AND status = 'menunggu'")->fetch_row()[0]
    : 0;

function item_menu(string $kunci, string $menu, string $path, string $teks, int $angka = 0): string
{
    $aktif = $kunci === $menu ? ' class="aktif" aria-current="page"' : '';
    $badge = $angka > 0 ? '<span class="angka">' . $angka . '</span>' : '';
    return '<li><a href="' . url($path) . '"' . $aktif . '>' . e($teks) . $badge . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="id"<?= atribut_tema() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?= e($judul_halaman) ?> – Pustaka Kita</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('assets/img/favicon.svg') ?>">
    <link rel="preload" href="<?= url('assets/fonts/literata.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="staf">
<a class="lompat" href="#isi">Langsung ke isi halaman</a>
<div class="staf-kerangka">
    <input type="checkbox" id="menu-buka" class="menu-buka">
    <header class="staf-bar">
        <a class="merek" href="<?= url('index.php') ?>" aria-label="PustakaKita, ke katalog">
            <img class="merek-ikon" src="<?= url('assets/img/logo-ikon.svg') ?>" alt="" width="40" height="35">
            <span class="merek-teks"><span class="merek-nama">Pustaka<b>Kita</b></span></span>
        </a>
        <label for="menu-buka" class="menu-tombol" aria-label="Buka menu"><span></span><span></span><span></span></label>
    </header>

    <aside class="staf-samping">
        <a class="merek merek-samping" href="<?= url('index.php') ?>" aria-label="PustakaKita, ke katalog"><img class="merek-ikon" src="<?= url('assets/img/logo-ikon.svg') ?>" alt="" width="40" height="35"><span class="merek-teks"><span class="merek-nama">Pustaka<b>Kita</b></span></span></a>
        <p class="staf-peran"><?= $adalah_admin ? 'Pemilik perpustakaan' : 'Ruang pengawas' ?></p>
        <nav aria-label="Menu ruang kerja">
            <?php if ($adalah_admin): ?>
                <p class="grup">Pemilik</p>
                <ul>
                    <?= item_menu('admin', $menu, 'pages/admin/dashboard.php', 'Ringkasan') ?>
                    <?= item_menu('staf', $menu, 'pages/admin/pengawas.php', 'Pengawas', $menunggu_staf) ?>
                    <?= item_menu('aktivitas', $menu, 'pages/admin/aktivitas.php', 'Aktivitas') ?>
                    <?= item_menu('pengaturan', $menu, 'pages/admin/pengaturan.php', 'Aturan perpustakaan') ?>
                </ul>
                <p class="grup">Meja pengawas</p>
            <?php endif; ?>
            <ul>
                <?= item_menu('dashboard', $menu, 'pages/pengawas/dashboard.php', 'Ringkasan') ?>
                <?= item_menu('permintaan', $menu, 'pages/pengawas/permintaan.php', 'Permintaan', $menunggu_pinjam) ?>
                <?= item_menu('peminjaman', $menu, 'pages/pengawas/peminjaman.php', 'Peminjaman') ?>
                <?= item_menu('peminjam', $menu, 'pages/pengawas/peminjam.php', 'Peminjam') ?>
                <?= item_menu('sanksi', $menu, 'pages/pengawas/sanksi.php', 'Sanksi') ?>
                <?= item_menu('buku', $menu, 'pages/pengawas/buku/index.php', 'Buku') ?>
                <?= item_menu('kategori', $menu, 'pages/pengawas/kategori/index.php', 'Rak & kategori') ?>
            </ul>
        </nav>
        <div class="staf-bawah">
            <?= form_tema() ?>
            <a href="<?= url('index.php') ?>">Lihat katalog publik</a>
            <a href="<?= url('pages/staf/akun.php') ?>"<?= $menu === 'akun_staf' ? ' class="aktif-kecil"' : '' ?>>Akun saya</a>
            <p class="staf-nama"><?= e($pengguna['nama']) ?></p>
            <a class="tombol tombol-garis tombol-kecil" href="<?= url('auth/logout.php') ?>">Keluar</a>
        </div>
    </aside>

    <main id="isi" class="staf-isi">
        <?php tampil_flash(); ?>
