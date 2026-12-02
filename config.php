<?php
// Konfigurasi SIM-KELAS PKTJ. Bisa di-override lewat environment variable.
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SIM-KELAS PKTJ');
define('APP_FULLNAME', 'Sistem Pemesanan dan Pemantauan Ruang Kelas');
define('APP_ORG', 'Politeknik Keselamatan Transportasi Jalan');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'simkelas_pktj');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Tampilkan tombol "masuk cepat" per peran di halaman login.
// WAJIB diubah menjadi false saat dipakai di server produksi.
define('DEMO_MODE', true);

define('UPLOAD_DIR', __DIR__ . '/storage/uploads');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

// Rentang jam operasional kelas (dipakai pada formulir dan grafik ketersediaan).
define('JAM_BUKA', '07:00');
define('JAM_TUTUP', '21:00');
