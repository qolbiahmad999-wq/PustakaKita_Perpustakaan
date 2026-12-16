<?php
require_once __DIR__ . '/../config/koneksi.php';

// Hapus semua data session lalu hancurkan session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Session baru hanya untuk pesan flash
session_start();
set_flash('sukses', 'Anda sudah keluar.');
redirect('auth/login.php');
