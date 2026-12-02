-- ============================================================
-- SIM-KELAS PKTJ - Skema database MySQL / MariaDB
-- Impor: mysql -u root -p < database.sql
-- Semua akun demo memakai kata sandi: pktj2026
-- ============================================================
CREATE DATABASE IF NOT EXISTS simkelas_pktj
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE simkelas_pktj;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS booking_logs;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS study_groups;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS campuses;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE campuses (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode       VARCHAR(10)  NOT NULL,
  nama       VARCHAR(100) NOT NULL,
  alamat     VARCHAR(255) NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_campuses_kode (kode)
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  campus_id  INT UNSIGNED NOT NULL,
  kode       VARCHAR(20)  NOT NULL,
  nama       VARCHAR(100) NOT NULL,
  gedung     VARCHAR(100) NULL,
  kapasitas  SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  fasilitas  VARCHAR(255) NULL,
  status     ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_campus_kode (campus_id, kode),
  CONSTRAINT fk_rooms_campus FOREIGN KEY (campus_id) REFERENCES campuses (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE study_groups (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama   VARCHAR(100) NOT NULL,
  prodi  VARCHAR(100) NULL,
  jumlah SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  aktif  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_groups_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  role          ENUM('pemesan','verifikator','taruna') NOT NULL,
  jabatan       VARCHAR(100) NULL,
  group_id      INT UNSIGNED NULL,
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  CONSTRAINT fk_users_group FOREIGN KEY (group_id) REFERENCES study_groups (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode                VARCHAR(20)  NOT NULL,
  user_id             INT UNSIGNED NOT NULL,
  room_id             INT UNSIGNED NOT NULL,
  group_id            INT UNSIGNED NOT NULL,
  tanggal             DATE         NOT NULL,
  jam_mulai           TIME         NOT NULL,
  jam_selesai         TIME         NOT NULL,
  jam_selesai_aktual  TIME         NULL COMMENT 'Diisi saat kelas dikosongkan lebih awal',
  keperluan           VARCHAR(255) NOT NULL,
  jenis_lampiran      VARCHAR(100) NULL,
  lampiran            VARCHAR(255) NULL,
  lampiran_asli       VARCHAR(255) NULL,
  status              ENUM('menunggu','disetujui','ditolak','dibatalkan','selesai')
                      NOT NULL DEFAULT 'menunggu',
  catatan_verifikator VARCHAR(500) NULL,
  verified_by         INT UNSIGNED NULL,
  verified_at         DATETIME     NULL,
  released_by         INT UNSIGNED NULL,
  released_at         DATETIME     NULL,
  released_note       VARCHAR(255) NULL,
  created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bookings_kode (kode),
  KEY idx_bookings_room_tgl (room_id, tanggal),
  KEY idx_bookings_group_tgl (group_id, tanggal),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_status (status),
  CONSTRAINT fk_bookings_user  FOREIGN KEY (user_id)     REFERENCES users (id)        ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_room  FOREIGN KEY (room_id)     REFERENCES rooms (id)        ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_group FOREIGN KEY (group_id)    REFERENCES study_groups (id) ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_ver   FOREIGN KEY (verified_by) REFERENCES users (id)        ON DELETE SET NULL,
  CONSTRAINT fk_bookings_rel   FOREIGN KEY (released_by) REFERENCES users (id)        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE booking_logs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  aksi       VARCHAR(30)  NOT NULL,
  catatan    VARCHAR(500) NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_booking (booking_id),
  CONSTRAINT fk_logs_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
  CONSTRAINT fk_logs_user    FOREIGN KEY (user_id)    REFERENCES users (id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- DATA CONTOH (silakan diganti dengan data riil)
-- ============================================================
INSERT INTO campuses (kode, nama, alamat) VALUES
 ('PRT', 'Kampus Perintis',   'Kota Tegal, Jawa Tengah'),
 ('MGD', 'Kampus Margadana',  'Kota Tegal, Jawa Tengah');

INSERT INTO rooms (campus_id, kode, nama, gedung, kapasitas, fasilitas, status) VALUES
 (1, 'PRT-101', 'Ruang Kelas 101',       'Gedung Kuliah A Lt. 1',       40, 'Proyektor, AC, Papan tulis', 'aktif'),
 (1, 'PRT-102', 'Ruang Kelas 102',       'Gedung Kuliah A Lt. 1',       40, 'Proyektor, AC, Papan tulis', 'aktif'),
 (1, 'PRT-103', 'Ruang Kelas 103',       'Gedung Kuliah B Lt. 1',       32, 'Proyektor, Kipas angin',     'aktif'),
 (1, 'PRT-201', 'Ruang Kelas 201',       'Gedung Kuliah A Lt. 2',       50, 'Proyektor, AC, Sound system','aktif'),
 (1, 'PRT-LK',  'Laboratorium Komputer', 'Gedung Laboratorium Terpadu', 30, 'PC, Proyektor, AC',          'aktif'),
 (2, 'MGD-101', 'Ruang Kelas 101',       'Gedung Diklat Utama Lt. 1',   36, 'Proyektor, AC',              'aktif'),
 (2, 'MGD-102', 'Ruang Kelas 102',       'Gedung Diklat Utama Lt. 1',   36, 'Proyektor, AC',              'aktif'),
 (2, 'MGD-201', 'Ruang Kelas 201',       'Gedung Diklat Utama Lt. 2',   60, 'Proyektor, AC, Sound system','aktif'),
 (2, 'MGD-202', 'Ruang Kelas 202',       'Gedung Bengkel & Praktik',    28, 'Proyektor, Kipas angin',     'nonaktif');

INSERT INTO study_groups (nama, prodi, jumlah) VALUES
 ('MTJ-1A',  'Manajemen Transportasi Jalan',  30),
 ('MTJ-2A',  'Manajemen Transportasi Jalan',  28),
 ('TRO-1A',  'Teknologi Rekayasa Otomotif',   32),
 ('TRO-2A',  'Teknologi Rekayasa Otomotif',   30),
 ('RSTJ-3A', 'Rekayasa Sistem Transportasi Jalan', 25),
 ('DIKLAT-PKB-1', 'Diklat Pengujian Kendaraan Bermotor Gel. 1', 40);

-- Kata sandi semua akun: pktj2026
INSERT INTO users (username, password_hash, nama, role, jabatan, group_id) VALUES
 ('prodi_mtj', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Pengurus Prodi MTJ',   'pemesan', 'Pengurus Program Studi', NULL),
 ('diklat',    '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Pengurus Diklat',      'pemesan', 'Pengurus Diklat',        NULL),
 ('dosen1',    '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Dosen Pengampu',       'pemesan', 'Dosen',                  NULL),
 ('petugas',   '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Petugas Sarpras',      'verifikator', 'Petugas Sarana Prasarana', NULL),
 ('taruna_mtj1a', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Ketua Kelompok MTJ-1A', 'taruna', 'Taruna', 1),
 ('taruna_tro1a', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Ketua Kelompok TRO-1A', 'taruna', 'Taruna', 3),
 ('taruna_pkb1',  '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Ketua Diklat PKB-1',    'taruna', 'Peserta Diklat', 6);

-- Pemesanan contoh: jadwal hari ini + pengajuan menunggu.
-- Sesi "sedang berlangsung" dibuat relatif terhadap jam saat impor agar tombol
-- "Selesai Pembelajaran" bisa langsung dicoba (dibatasi agar tidak melewati tengah malam).
SET @t = LEAST(CURTIME(), '21:00:00');

INSERT INTO bookings (kode, user_id, room_id, group_id, tanggal, jam_mulai, jam_selesai, keperluan, status, verified_by, verified_at) VALUES
 ('KLS-DEMO-0001', 1, 1, 1, CURDATE(), SUBTIME(@t,'00:30:00'), ADDTIME(@t,'01:30:00'), 'Kuliah Dasar Transportasi Jalan', 'disetujui', 4, NOW()),
 ('KLS-DEMO-0002', 1, 6, 3, CURDATE(), SUBTIME(@t,'00:20:00'), ADDTIME(@t,'01:40:00'), 'Praktik Sistem Kelistrikan Otomotif',  'disetujui', 4, NOW()),
 ('KLS-DEMO-0003', 2, 4, 6, CURDATE(), '08:00:00', '11:30:00', 'Pembekalan Diklat Pengujian Kendaraan', 'disetujui', 4, NOW()),
 ('KLS-DEMO-0004', 3, 2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '10:30:00', 'Kuliah Manajemen Lalu Lintas', 'menunggu', NULL, NULL),
 ('KLS-DEMO-0005', 1, 2, 5, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', '11:00:00', 'Seminar Rekayasa Sistem',        'menunggu', NULL, NULL),
 ('KLS-DEMO-0006', 2, 4, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00:00', '15:30:00', 'Praktik Mesin Diesel',           'menunggu', NULL, NULL);

INSERT INTO booking_logs (booking_id, user_id, aksi, catatan)
SELECT id, user_id, 'diajukan', 'Data contoh' FROM bookings;
INSERT INTO booking_logs (booking_id, user_id, aksi, catatan)
SELECT id, verified_by, 'disetujui', 'Data contoh' FROM bookings WHERE status = 'disetujui';
