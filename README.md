# PustakaKita: Perpustakaan dan Komunitas Membaca

Tugas Proyek Mata Kuliah **Pemrograman Web Dasar**

| | |
|---|---|
| **Nama** | Achmad Madad NorQolbi |
| **NIM** | 2411102441097 |
| **Tema** | Aplikasi Perpustakaan |
| **Teknologi** | HTML5, CSS3 native, PHP native (mysqli), MySQL |

## Deskripsi Singkat

PustakaKita adalah aplikasi perpustakaan dengan tiga peran:

- **Peminjam** menjelajah katalog lewat rak kategori atau pencarian, lalu mengajukan peminjaman.
- **Pengawas** (penjaga perpustakaan) menyetujui atau menolak peminjaman, menentukan batas pengembalian, menerima buku kembali, memberi sanksi, dan mengelola buku beserta tampilannya.
- **Admin** (pemilik perpustakaan) menyetujui akun pengawas, memantau kinerja pengawas, dan mengatur aturan perpustakaan.

## Alur Peminjaman

1. Peminjam membuka detail buku lalu menekan **Ajukan peminjaman** (status *menunggu*).
2. Pengawas meninjau di **Permintaan**. Saat **menyetujui**, pengawas mengisi **batas pengembalian (hari)**; stok berkurang saat itu. Bisa juga **menolak** dengan alasan.
3. Peminjam melihat tanggal batas pengembalian di **Pinjaman saya**.
4. Jika batas lewat dan buku belum kembali, sistem langsung memasang **sanksi otomatis**, dan peminjam tidak bisa mengajukan buku lain sampai bukunya dikembalikan dan masa sanksi selesai.
5. Saat pengawas **menerima pengembalian** buku yang terlambat, pengawas menentukan **lama sanksi** (0 = tanpa sanksi).
6. Pengawas juga bisa memberi **sanksi manual** (misalnya buku rusak) dengan lama bebas, mengubah lamanya, atau mencabutnya kapan saja.

Pengecekan keterlambatan berjalan otomatis setiap halaman dibuka (`perbarui_keterlambatan()` di `includes/fungsi.php`), jadi tidak perlu cron job.

## Peran & Persetujuan Akun

- Daftar sebagai **peminjam**: langsung aktif.
- Daftar sebagai **pengawas**: status *menunggu*, tidak bisa masuk sampai **admin menyetujui** di menu *Pengawas*. Admin juga bisa menolak atau menonaktifkan pengawas kapan saja (langsung tidak bisa masuk).
- Akun **admin** dibuat lewat `database.sql` (tidak ada pendaftaran admin).
- Admin boleh membuka semua halaman meja pengawas.

## Fitur Sesuai Ketentuan Tugas

| Ketentuan | Implementasi |
|---|---|
| HTML5 semantik | `<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<footer>` |
| Flexbox / Grid | Grid: katalog, detail, form, ruang kerja. Flexbox: bilah atas, rak buku, pencarian |
| Responsif | Media query 900px (menu jadi tombol, ruang kerja jadi bilah atas) dan 720px (tabel jadi kartu) |
| Tanpa framework CSS | Semua gaya ditulis manual di `assets/css/style.css` |
| Register, Login, Logout | `auth/`, memakai `$_SESSION`, `password_hash()`, `password_verify()`, `session_regenerate_id()` |
| Proteksi halaman | `wajib_login([...peran])` memeriksa peran dan status akun di database pada setiap halaman |
| CRUD tabel berelasi | Kategori → Buku (1:N); Pengguna + Buku → Peminjaman; Pengguna → Sanksi |
| Pencarian & filter | `LIKE` pada katalog (judul/penulis/penerbit), filter rak, filter tersedia, serta pencarian di semua tabel staf |
| Upload file | Foto sampul buku: ekstensi (jpg/jpeg/png/webp), maks. 2 MB, cek MIME asli, nama file acak |
| Keamanan | Prepared statement di semua query berinput pengguna; `htmlspecialchars()` lewat `e()`; token CSRF di semua form POST; aksi hapus/ubah hanya lewat POST; transaksi + `FOR UPDATE` saat menyetujui/mengembalikan; `.htaccess` mencegah eksekusi script di folder upload |
| Tema terang/gelap | Tiga pilihan (Terang, Auto, Gelap) di header dan menu samping. Pilihan disimpan di cookie oleh `tema.php` (PHP), warna diatur lewat variabel CSS, tanpa JavaScript |
| Katalog banyak buku | Hasil dibagi per halaman (12 buku/halaman), pencarian + filter rak digabung |

## Bahasa yang Dipakai

Hanya yang ada di ketentuan tugas: **HTML5, CSS3, PHP native, dan SQL (MySQL)**. **Tidak ada JavaScript**: menu mobile memakai checkbox CSS, kotak konfirmasi memakai elemen HTML `<details>`, dan pilihan tema memakai form + cookie PHP.

File pendukung selain kode: `.htaccess` (konfigurasi Apache di folder upload), `README.md` (Markdown), dan font `Literata` serta `Public Sans` (lisensi SIL OFL, disimpan lokal di `assets/fonts/` agar tampil walau tanpa internet).

## Struktur Folder

```
perpustakaan/
├── assets/
│   ├── css/style.css
│   ├── fonts/                 # Literata, Public Sans (woff2)
│   ├── img/                   # logo PustakaKita (SVG + PNG) dan favicon
│   └── uploads/               # sampul buku yang diunggah
├── config/koneksi.php         # koneksi DB, session, BASE_URL, cek keterlambatan
├── includes/
│   ├── fungsi.php             # fungsi bantu: auth, aturan pinjam, sanksi, upload, CSRF
│   ├── header.php / footer.php            # kerangka halaman publik
│   └── staf_atas.php / staf_bawah.php     # kerangka ruang kerja admin & pengawas
├── tema.php                   # menyimpan pilihan tema (cookie)
├── auth/                      # login.php, register.php, logout.php
├── pages/
│   ├── peminjam/              # ajukan, batal, pinjaman, akun
│   ├── pengawas/              # dashboard, permintaan, peminjaman, kembali, peminjam,
│   │   ├── buku/              #   peminjam_detail, sanksi, sanksi_aksi
│   │   └── kategori/          # CRUD buku (+upload sampul) dan CRUD rak
│   ├── staf/                  # akun.php (ubah nama & kata sandi admin/pengawas)
│   └── admin/                 # dashboard, pengawas, aktivitas, pengaturan
├── database.sql
├── index.php                  # katalog publik (rak + pencarian)
├── buku.php                   # detail buku + ajukan pinjam
└── README.md
```

## Skema Database

```
pengguna   (id, nama, username, email, telepon, password, peran, status, kode_anggota,
            catatan_status, disetujui_oleh, disetujui_pada, created_at)
pengaturan (kunci, nilai)
kategori   (id, nama_kategori, keterangan, warna)
buku       (id, kategori_id → kategori, judul, penulis, penerbit, tahun_terbit, isbn,
            deskripsi, stok, sampul, created_at)
peminjaman (id, pengguna_id → pengguna, buku_id → buku, status, tgl_ajuan, diproses_oleh,
            tgl_diproses, alasan_tolak, tgl_pinjam, lama_hari, tgl_jatuh_tempo, tgl_kembali,
            diterima_oleh, sanksi_dicek)
sanksi     (id, pengguna_id → pengguna, peminjaman_id → peminjaman, jenis, alasan, mulai,
            berakhir, dibuat_oleh, dicabut_pada, dicabut_oleh)
aktivitas  (id, pengguna_id, aksi, keterangan, waktu)
```

## Cara Instalasi di Localhost

### XAMPP
1. Salin folder `perpustakaan` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, tab **Import**, pilih `database.sql`. Database `db_perpustakaan` dibuat otomatis.
4. Buka `http://localhost/perpustakaan/`.

### Laragon
1. Salin folder ke `C:\laragon\www\`, klik **Start All**.
2. Impor `database.sql` lewat HeidiSQL atau phpMyAdmin.
3. Buka `http://localhost/perpustakaan/`.

> Jika user/password MySQL bukan `root` / kosong, ubah di `config/koneksi.php`. Ekstensi `mysqli` dan `fileinfo` harus aktif (default di XAMPP/Laragon).

## Akun Demo

| Peran | Username | Password |
|---|---|---|
| Admin (pemilik: Achmad Madad NorQolbi) | `admin` | `admin123` |
| Pengawas (aktif, Bagas Setiawan) | `pengawas1` | `pengawas123` |
| Pengawas (menunggu persetujuan) | `pengawas2` | `pengawas123` |
| Peminjam | `siti`, `rizky`, `dewi`, `fajar` | `peminjam123` |

Data contoh: `dewi` sedang terlambat dan disanksi, `fajar` disanksi manual, `rizky` punya satu permintaan menunggu, dan `pengawas2` menunggu persetujuan admin.

## Mengganti Nama Pemilik

Masuk sebagai admin, buka **Akun saya** di menu samping, lalu ubah nama. Nama itu tampil di sapaan dashboard dan catatan aktivitas.

## Mencoba Alur dengan Cepat

1. Masuk sebagai `rizky`, buka buku lain, tekan **Ajukan peminjaman**.
2. Masuk sebagai `pengawas1`, buka **Permintaan**, setujui dengan batas 3 hari.
3. Masuk sebagai `dewi`: lihat banner sanksi dan coba ajukan buku (ditolak).
4. Masuk sebagai `admin`: setujui `pengawas2` di menu **Pengawas**, lalu lihat **Aktivitas**.
