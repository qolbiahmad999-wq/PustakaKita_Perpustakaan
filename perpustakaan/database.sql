-- =========================================================
-- Database : db_perpustakaan
-- Proyek   : Perpustakaan Pustaka Kita (PHP native + MySQL)
-- Penulis  : Achmad Madad NorQolbi - 2411102441097
-- Cara pakai: impor file ini lewat phpMyAdmin (tab Import).
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_perpustakaan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_perpustakaan;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS aktivitas;
DROP TABLE IF EXISTS sanksi;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS pengguna;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- pengguna : semua akun. Peran menentukan halaman yang boleh dibuka.
--   admin    = pemilik perpustakaan (menyetujui pengawas, mengatur aturan)
--   pengawas = penjaga perpustakaan (menyetujui peminjaman, memberi sanksi)
--   peminjam = anggota yang meminjam buku
-- status 'menunggu' dipakai pengawas baru sebelum disetujui admin.
-- ---------------------------------------------------------
CREATE TABLE pengguna (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama            VARCHAR(100) NOT NULL,
  username        VARCHAR(30)  NOT NULL UNIQUE,
  email           VARCHAR(100) NULL,
  telepon         VARCHAR(20)  NULL,
  password        VARCHAR(255) NOT NULL,                -- hasil password_hash()
  peran           ENUM('admin','pengawas','peminjam') NOT NULL DEFAULT 'peminjam',
  status          ENUM('menunggu','aktif','ditolak','nonaktif') NOT NULL DEFAULT 'aktif',
  kode_anggota    VARCHAR(20)  NULL UNIQUE,             -- hanya untuk peminjam
  catatan_status  VARCHAR(255) NULL,                    -- alasan ditolak / dinonaktifkan
  disetujui_oleh  INT UNSIGNED NULL,
  disetujui_pada  DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pengguna_peran_status (peran, status),
  CONSTRAINT fk_pengguna_penyetuju FOREIGN KEY (disetujui_oleh)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- pengaturan : aturan perpustakaan yang diatur admin
-- ---------------------------------------------------------
CREATE TABLE pengaturan (
  kunci VARCHAR(40) PRIMARY KEY,
  nilai INT NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- kategori : rak buku. 'warna' menentukan warna punggung rak di katalog.
-- ---------------------------------------------------------
CREATE TABLE kategori (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50)  NOT NULL UNIQUE,
  keterangan    VARCHAR(255) NULL,
  warna         VARCHAR(20)  NOT NULL DEFAULT 'slate'
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- buku : relasi N-1 ke kategori
-- ---------------------------------------------------------
CREATE TABLE buku (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kategori_id  INT UNSIGNED NOT NULL,
  judul        VARCHAR(150) NOT NULL,
  penulis      VARCHAR(100) NOT NULL,
  penerbit     VARCHAR(100) NULL,
  tahun_terbit SMALLINT UNSIGNED NULL,
  isbn         VARCHAR(20)  NULL,
  deskripsi    TEXT NULL,
  stok         INT UNSIGNED NOT NULL DEFAULT 0,        -- eksemplar yang tersedia di rak
  sampul       VARCHAR(255) NULL,                      -- nama file di assets/uploads/
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_buku_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_buku_judul (judul),
  INDEX idx_buku_penulis (penulis),
  INDEX idx_buku_kategori (kategori_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- peminjaman : alur  menunggu -> dipinjam -> dikembalikan
--                    menunggu -> ditolak / dibatalkan
-- ---------------------------------------------------------
CREATE TABLE peminjaman (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id     INT UNSIGNED NOT NULL,               -- peminjam
  buku_id         INT UNSIGNED NOT NULL,
  status          ENUM('menunggu','ditolak','dipinjam','dikembalikan','dibatalkan') NOT NULL DEFAULT 'menunggu',
  tgl_ajuan       DATETIME NOT NULL,
  diproses_oleh   INT UNSIGNED NULL,                   -- pengawas yang menyetujui/menolak
  tgl_diproses    DATETIME NULL,
  alasan_tolak    VARCHAR(255) NULL,
  tgl_pinjam      DATE NULL,
  lama_hari       SMALLINT UNSIGNED NULL,              -- ditentukan pengawas saat menyetujui
  tgl_jatuh_tempo DATE NULL,
  tgl_kembali     DATE NULL,
  diterima_oleh   INT UNSIGNED NULL,                   -- pengawas yang menerima pengembalian
  sanksi_dicek    TINYINT(1) NOT NULL DEFAULT 0,       -- 1 = keterlambatan sudah diproses sistem
  CONSTRAINT fk_pinjam_pengguna FOREIGN KEY (pengguna_id)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pinjam_buku FOREIGN KEY (buku_id)
    REFERENCES buku(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pinjam_diproses FOREIGN KEY (diproses_oleh)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pinjam_diterima FOREIGN KEY (diterima_oleh)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_pinjam_status (status, tgl_jatuh_tempo),
  INDEX idx_pinjam_pengguna (pengguna_id, status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- sanksi : pembekuan hak pinjam. Dibuat otomatis oleh sistem saat buku
-- terlambat, atau manual oleh pengawas. Lama sanksi diatur pengawas.
-- ---------------------------------------------------------
CREATE TABLE sanksi (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id    INT UNSIGNED NOT NULL,
  peminjaman_id  INT UNSIGNED NULL,
  jenis          ENUM('terlambat','manual') NOT NULL DEFAULT 'manual',
  alasan         VARCHAR(255) NOT NULL,
  mulai          DATETIME NOT NULL,
  berakhir       DATETIME NOT NULL,
  dibuat_oleh    INT UNSIGNED NULL,                    -- NULL = dibuat sistem
  dicabut_pada   DATETIME NULL,
  dicabut_oleh   INT UNSIGNED NULL,
  CONSTRAINT fk_sanksi_pengguna FOREIGN KEY (pengguna_id)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_sanksi_pinjam FOREIGN KEY (peminjaman_id)
    REFERENCES peminjaman(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_sanksi_pembuat FOREIGN KEY (dibuat_oleh)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_sanksi_pencabut FOREIGN KEY (dicabut_oleh)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_sanksi_aktif (pengguna_id, dicabut_pada, berakhir)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- aktivitas : jejak kegiatan supaya admin bisa memantau pengawas
-- ---------------------------------------------------------
CREATE TABLE aktivitas (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NULL,                       -- NULL = sistem
  aksi        VARCHAR(40)  NOT NULL,
  keterangan  VARCHAR(255) NOT NULL,
  waktu       DATETIME NOT NULL,
  CONSTRAINT fk_aktivitas_pengguna FOREIGN KEY (pengguna_id)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_aktivitas_waktu (waktu)
) ENGINE=InnoDB;

-- =========================================================
-- Data awal (seed)
-- =========================================================

-- Akun demo (password ada di README):
--   admin / admin123 | pengawas1 / pengawas123 | siti, rizky, dewi, fajar / peminjam123
INSERT INTO pengguna (id, nama, username, email, telepon, password, peran, status, kode_anggota, catatan_status, disetujui_oleh, disetujui_pada) VALUES
(1, 'Achmad Madad NorQolbi', 'admin', 'admin@pustakakita.test', NULL, '$2y$10$uOy9/uDS53Znj8./QHW/IuS/a6As2rrEkl9y.LehvBnpJRYf3hfmC', 'admin',    'aktif',    NULL,      NULL, NULL, NULL),
(2, 'Bagas Setiawan',  'pengawas1', 'bagas@pustakakita.test', '081234567890', '$2y$10$pMDyr2v4qNr6MpJh0OLK1.Rec3ZRBHPW3XoG.53I/NKbsYUR344Zm', 'pengawas', 'aktif',    NULL,      NULL, 1, NOW() - INTERVAL 60 DAY),
(3, 'Nadia Putri',     'pengawas2', 'nadia@pustakakita.test', '081234567891', '$2y$10$pMDyr2v4qNr6MpJh0OLK1.Rec3ZRBHPW3XoG.53I/NKbsYUR344Zm', 'pengawas', 'menunggu', NULL,      NULL, NULL, NULL),
(4, 'Siti Rahmawati',  'siti',      'siti@example.com',       '081234567801', '$2y$10$lJsur.8xFN4mwrnmZHLRHOlMU4M8iwy32vQiYVr4SG8kQAIgbHqae', 'peminjam', 'aktif',    'AGT0004', NULL, NULL, NULL),
(5, 'Rizky Pratama',   'rizky',     'rizky@example.com',      '081234567802', '$2y$10$lJsur.8xFN4mwrnmZHLRHOlMU4M8iwy32vQiYVr4SG8kQAIgbHqae', 'peminjam', 'aktif',    'AGT0005', NULL, NULL, NULL),
(6, 'Dewi Lestari',    'dewi',      'dewi@example.com',       '081234567803', '$2y$10$lJsur.8xFN4mwrnmZHLRHOlMU4M8iwy32vQiYVr4SG8kQAIgbHqae', 'peminjam', 'aktif',    'AGT0006', NULL, NULL, NULL),
(7, 'Fajar Nugroho',   'fajar',     'fajar@example.com',      '081234567804', '$2y$10$lJsur.8xFN4mwrnmZHLRHOlMU4M8iwy32vQiYVr4SG8kQAIgbHqae', 'peminjam', 'aktif',    'AGT0007', NULL, NULL, NULL);

INSERT INTO pengaturan (kunci, nilai) VALUES
('sanksi_otomatis_hari', 7),    -- lama sanksi otomatis saat terlambat (0 = matikan)
('maks_pinjam_aktif',    3),    -- batas buku per peminjam (menunggu + dipinjam)
('lama_pinjam_default',  7),    -- isian awal batas pengembalian (hari)
('lama_pinjam_maks',     30);   -- batas pengembalian terlama yang boleh dipilih pengawas

INSERT INTO kategori (id, nama_kategori, keterangan, warna) VALUES
(1, 'Novel',              'Cerita fiksi berbentuk prosa panjang',        'oxblood'),
(2, 'Komik & Manga',      'Cerita bergambar, komik, dan manga',          'ochre'),
(3, 'Teknologi',          'Pemrograman, jaringan, dan komputer',         'petrol'),
(4, 'Sejarah',            'Sejarah Indonesia dan dunia',                 'moss'),
(5, 'Sains',              'Ilmu pengetahuan alam dan semesta',           'indigo'),
(6, 'Pengembangan Diri',  'Kebiasaan, mindset, dan keterampilan hidup',  'plum'),
(7, 'Bisnis',             'Kewirausahaan, keuangan, dan manajemen',      'slate');

INSERT INTO buku (id, kategori_id, judul, penulis, penerbit, tahun_terbit, isbn, stok) VALUES
(1,  1, 'Laskar Pelangi',                              'Andrea Hirata',              'Bentang Pustaka',   2005, '9789793062792', 3),
(2,  1, 'Bumi Manusia',                                'Pramoedya Ananta Toer',      'Lentera Dipantara', 1980, '9789799731234', 2),
(3,  1, 'Negeri 5 Menara',                             'Ahmad Fuadi',                'Gramedia',          2009, '9789792248616', 3),
(4,  1, 'Pulang',                                      'Tere Liye',                  NULL,                2015, NULL, 2),
(5,  1, 'Cantik Itu Luka',                             'Eka Kurniawan',              NULL,                2002, NULL, 2),
(6,  1, 'Ronggeng Dukuh Paruk',                        'Ahmad Tohari',               NULL,                1982, NULL, 1),
(7,  1, 'Laut Bercerita',                              'Leila S. Chudori',           NULL,                2017, NULL, 3),
(8,  1, 'Dilan 1990',                                  'Pidi Baiq',                  NULL,                2014, NULL, 4),
(9,  1, 'Supernova: Ksatria, Puteri, dan Bintang Jatuh','Dee Lestari',               NULL,                2001, NULL, 2),
(10, 1, 'Ayat-Ayat Cinta',                             'Habiburrahman El Shirazy',   NULL,                2004, NULL, 3),
(11, 1, 'Sang Pemimpi',                                'Andrea Hirata',              'Bentang Pustaka',   2006, NULL, 2),
(12, 1, 'Orang-Orang Biasa',                           'Andrea Hirata',              'Bentang Pustaka',   2019, NULL, 2),
(13, 2, 'Detektif Conan Vol. 1',                       'Gosho Aoyama',               NULL,                1994, NULL, 3),
(14, 2, 'Naruto Vol. 1',                               'Masashi Kishimoto',          NULL,                1999, NULL, 2),
(15, 2, 'One Piece Vol. 1',                            'Eiichiro Oda',               NULL,                1997, NULL, 2),
(16, 2, 'Dragon Ball Vol. 1',                          'Akira Toriyama',             NULL,                1985, NULL, 1),
(17, 3, 'Belajar PHP dan MySQL',                       'Budi Raharjo',               'Informatika',       2019, NULL, 4),
(18, 3, 'Dasar-Dasar HTML dan CSS',                    'Rina Kusuma',                'Andi Offset',       2021, NULL, 3),
(19, 3, 'Algoritma dan Struktur Data',                 'Rinaldi Munir',              'Informatika',       2016, NULL, 2),
(20, 3, 'Clean Code',                                  'Robert C. Martin',           'Prentice Hall',     2008, NULL, 2),
(21, 3, 'The Pragmatic Programmer',                    'Andrew Hunt & David Thomas', 'Addison-Wesley',    1999, NULL, 2),
(22, 3, 'Computer Networking: A Top-Down Approach',    'James F. Kurose & Keith W. Ross','Pearson',       NULL, NULL, 1),
(23, 4, 'Sejarah Indonesia Modern',                    'M.C. Ricklefs',              'Serambi',           2008, NULL, 1),
(24, 4, 'Max Havelaar',                                'Multatuli',                  NULL,                1860, NULL, 2),
(25, 4, 'Sapiens',                                     'Yuval Noah Harari',          NULL,                NULL, NULL, 3),
(26, 4, 'Guns, Germs, and Steel',                      'Jared Diamond',              NULL,                1997, NULL, 1),
(27, 5, 'Fisika Dasar',                                'Halliday & Resnick',         'Erlangga',          2010, NULL, 2),
(28, 5, 'A Brief History of Time',                     'Stephen Hawking',            NULL,                1988, NULL, 2),
(29, 5, 'Cosmos',                                      'Carl Sagan',                 NULL,                1980, NULL, 1),
(30, 5, 'The Selfish Gene',                            'Richard Dawkins',            NULL,                1976, NULL, 1),
(31, 5, 'Astrophysics for People in a Hurry',          'Neil deGrasse Tyson',        NULL,                2017, NULL, 2),
(32, 6, 'Filosofi Teras',                              'Henry Manampiring',          'Kompas',            2018, '9786024125189', 3),
(33, 6, 'Atomic Habits',                               'James Clear',                NULL,                2018, NULL, 4),
(34, 6, 'Mindset',                                     'Carol S. Dweck',             NULL,                2006, NULL, 2),
(35, 6, 'Berani Tidak Disukai',                        'Ichiro Kishimi & Fumitake Koga', NULL,            2013, NULL, 2),
(36, 6, 'Man''s Search for Meaning',                   'Viktor E. Frankl',           NULL,                1946, NULL, 1),
(37, 6, 'Deep Work',                                   'Cal Newport',                NULL,                2016, NULL, 2),
(38, 7, 'Rich Dad Poor Dad',                           'Robert T. Kiyosaki',         NULL,                1997, NULL, 3),
(39, 7, 'Zero to One',                                 'Peter Thiel & Blake Masters',NULL,                2014, NULL, 2),
(40, 7, 'The Lean Startup',                            'Eric Ries',                  NULL,                2011, NULL, 2);

-- Contoh transaksi (tanggal dihitung dari hari impor):
-- 1 dipinjam normal | 2 terlambat + sanksi otomatis | 3 menunggu ACC
-- 4 sudah kembali (tapi rusak -> sanksi manual) | 5 ditolak | 6 kembali, riwayat lama
INSERT INTO peminjaman (id, pengguna_id, buku_id, status, tgl_ajuan, diproses_oleh, tgl_diproses, alasan_tolak, tgl_pinjam, lama_hari, tgl_jatuh_tempo, tgl_kembali, diterima_oleh, sanksi_dicek) VALUES
(1, 4, 1,  'dipinjam',     NOW() - INTERVAL 3 DAY,  2, NOW() - INTERVAL 3 DAY,  NULL, CURDATE() - INTERVAL 3 DAY,  7, CURDATE() + INTERVAL 4 DAY,  NULL, NULL, 0),
(2, 6, 17, 'dipinjam',     NOW() - INTERVAL 10 DAY, 2, NOW() - INTERVAL 10 DAY, NULL, CURDATE() - INTERVAL 10 DAY, 7, CURDATE() - INTERVAL 3 DAY,  NULL, NULL, 1),
(3, 5, 2,  'menunggu',     NOW() - INTERVAL 2 HOUR, NULL, NULL,                 NULL, NULL, NULL, NULL, NULL, NULL, 0),
(4, 7, 20, 'dikembalikan', NOW() - INTERVAL 12 DAY, 2, NOW() - INTERVAL 12 DAY, NULL, CURDATE() - INTERVAL 12 DAY, 7, CURDATE() - INTERVAL 5 DAY,  CURDATE() - INTERVAL 4 DAY, 2, 1),
(5, 5, 14, 'ditolak',      NOW() - INTERVAL 5 DAY,  2, NOW() - INTERVAL 5 DAY,  'Volume ini sedang dicadangkan untuk pameran perpustakaan.', NULL, NULL, NULL, NULL, NULL, 0),
(6, 4, 32, 'dikembalikan', NOW() - INTERVAL 50 DAY, 2, NOW() - INTERVAL 50 DAY, NULL, CURDATE() - INTERVAL 50 DAY, 7, CURDATE() - INTERVAL 43 DAY, CURDATE() - INTERVAL 40 DAY, 2, 1);

INSERT INTO sanksi (id, pengguna_id, peminjaman_id, jenis, alasan, mulai, berakhir, dibuat_oleh, dicabut_pada, dicabut_oleh) VALUES
(1, 6, 2, 'terlambat', 'Terlambat mengembalikan "Belajar PHP dan MySQL"', NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 5 DAY, NULL, NULL, NULL),
(2, 7, 4, 'manual',    'Buku dikembalikan dalam keadaan halaman robek',  NOW() - INTERVAL 4 DAY, NOW() + INTERVAL 10 DAY, 2, NULL, NULL),
(3, 4, 6, 'terlambat', 'Terlambat mengembalikan "Filosofi Teras"',       NOW() - INTERVAL 43 DAY, NOW() - INTERVAL 36 DAY, NULL, NULL, NULL);

INSERT INTO aktivitas (pengguna_id, aksi, keterangan, waktu) VALUES
(2, 'peminjaman_disetujui', 'Menyetujui peminjaman "Laskar Pelangi" untuk Siti Rahmawati (7 hari)', NOW() - INTERVAL 3 DAY),
(2, 'peminjaman_ditolak',   'Menolak permintaan "Naruto Vol. 1" dari Rizky Pratama',                 NOW() - INTERVAL 5 DAY),
(2, 'sanksi_diberikan',     'Memberi sanksi 14 hari kepada Fajar Nugroho: buku dikembalikan rusak',  NOW() - INTERVAL 4 DAY),
(NULL, 'sanksi_otomatis',   'Sistem memberi sanksi 7 hari kepada Dewi Lestari karena terlambat',     NOW() - INTERVAL 2 DAY),
(3, 'pengawas_mendaftar',   'Nadia Putri mendaftar sebagai pengawas dan menunggu persetujuan',       NOW() - INTERVAL 1 DAY);
