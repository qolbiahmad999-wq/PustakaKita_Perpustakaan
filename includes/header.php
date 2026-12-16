<?php
/**
 * Bagian atas halaman publik/peminjam (katalog, detail buku, login, pinjaman saya).
 * Halaman boleh mengisi sebelum include:
 *   $judul_halaman -> teks <title>
 *   $menu          -> menu yang sedang aktif
 *   $kelas_body    -> kelas tambahan untuk <body>
 */
$judul_halaman = $judul_halaman ?? 'Pustaka Kita';
$menu          = $menu ?? '';
$kelas_body    = $kelas_body ?? '';
$pengguna      = pengguna_sekarang();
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
<body class="<?= e($kelas_body) ?>">
<a class="lompat" href="#isi">Langsung ke isi halaman</a>
<header class="bar-atas">
    <div class="wadah bar-atas-isi">
        <a class="merek" href="<?= url('index.php') ?>" aria-label="PustakaKita, ke katalog">
            <img class="merek-ikon" src="<?= url('assets/img/logo-ikon.svg') ?>" alt="" width="40" height="35">
            <span class="merek-teks">
                <span class="merek-nama">Pustaka<b>Kita</b></span>
                <span class="merek-slogan">Perpustakaan &amp; komunitas membaca</span>
            </span>
        </a>

        <input type="checkbox" id="menu-buka" class="menu-buka">
        <label for="menu-buka" class="menu-tombol" aria-label="Buka menu"><span></span><span></span><span></span></label>

        <nav class="menu-utama" aria-label="Navigasi utama">
            <ul>
                <li><a href="<?= url('index.php') ?>"<?= $menu === 'katalog' ? ' class="aktif" aria-current="page"' : '' ?>>Katalog</a></li>
                <?php if ($pengguna && $pengguna['peran'] === 'peminjam'): ?>
                    <li><a href="<?= url('pages/peminjam/pinjaman.php') ?>"<?= $menu === 'pinjaman' ? ' class="aktif" aria-current="page"' : '' ?>>Pinjaman saya</a></li>
                    <li><a href="<?= url('pages/peminjam/akun.php') ?>"<?= $menu === 'akun' ? ' class="aktif" aria-current="page"' : '' ?>>Akun</a></li>
                <?php elseif ($pengguna): ?>
                    <li><a href="<?= url(beranda_peran($pengguna['peran'])) ?>">Ruang kerja <?= e(strtolower(nama_peran($pengguna['peran']))) ?></a></li>
                <?php endif; ?>
                <li class="menu-tema"><?= form_tema() ?></li>
                <?php if ($pengguna): ?>
                    <li class="menu-pengguna">
                        <span><?= e($pengguna['nama']) ?></span>
                        <a class="tombol tombol-garis tombol-kecil" href="<?= url('auth/logout.php') ?>">Keluar</a>
                    </li>
                <?php else: ?>
                    <li><a href="<?= url('auth/login.php') ?>"<?= $menu === 'login' ? ' class="aktif" aria-current="page"' : '' ?>>Masuk</a></li>
                    <li><a class="tombol tombol-label tombol-kecil" href="<?= url('auth/register.php') ?>">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="isi" class="wadah isi-utama">
    <?php tampil_flash(); ?>
