# SIM-KELAS PKTJ

Sistem Pemesanan dan Pemantauan Ruang Kelas — Politeknik Keselamatan Transportasi Jalan
(Kampus Perintis & Kampus Margadana). Dibangun dengan PHP 8+ (PDO) dan MySQL/MariaDB.

> **Buku Panduan Pengguna & Flowchart Alur Bisnis:** lihat [PANDUAN_PENGGUNA.md](PANDUAN_PENGGUNA.md).

## Kebutuhan
- PHP 8.1+ dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`
- MySQL 5.7+ / MariaDB 10.4+
- Apache/Nginx atau server bawaan PHP

## Pemasangan
1. Impor database (membuat database `simkelas_pktj` + data contoh):
   `mysql -u root -p < database.sql`
2. Sesuaikan koneksi di `config.php` atau lewat environment variable
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
3. Pastikan folder `storage/uploads/` dapat ditulis oleh web server.
4. Jalankan secara lokal:
   `php -S localhost:8080` lalu buka http://localhost:8080

## Akun demo (kata sandi semua: `pktj2026`)
| Peran | Username |
|---|---|
| Pemesan (Prodi / Diklat / Dosen) | `prodi_mtj`, `diklat`, `dosen1` |
| Petugas Sarpras (Verifikator) | `petugas` |
| Taruna / Kelompok Belajar | `taruna_mtj1a`, `taruna_tro1a`, `taruna_pkb1` |

Halaman login memiliki tombol "Simulasi peran" untuk berpindah peran dengan satu klik.

## Alur uji cepat
1. Masuk sebagai **Pemesan** → *Ajukan Pemesanan*: pilih lokasi kampus (**Kampus Perintis** / **Kampus Margadana**), kelompok, tanggal (minimal H-1, atau aktifkan **Mode Demo H-0**), jam mulai & durasi, pilih ruang, unggah lampiran wajib (atau centang simulasi PDF), lalu kirim.
2. Masuk sebagai **Petugas Sarpras / Manajer Kelas** → *Antrean Verifikasi*: lihat penanda bentrok & lampiran, setujui/tolak (wajib isi alasan jika menolak).
3. Masuk sebagai **Taruna** (`taruna_mtj1a`) → *Jadwal Kelas Aktif* (atau Beranda): tekan **Tandai Kelas Selesai** pada sesi yang sedang berlangsung. Ruang langsung berubah menjadi **Tersedia / Kosong** di *Ketersediaan Kelas* dan sisa slot waktunya dapat dipesan kelompok lain.

## Aturan bisnis penting
- Pilihan kampus tegas antara **Kampus Perintis** dan **Kampus Margadana**, dengan daftar ruang lengkap (kapasitas, fasilitas, dan gedung).
- Pemilih Hari (otomatis), Tanggal, Jam Mulai, dan Durasi (30–180 menit atau kustom dengan jam selesai otomatis).
- Batas pemesanan maksimal **H-1** sebelum tanggal pembelajaran (disertai toggle **Mode Demo / Uji Coba** untuk mengizinkan H-0 saat pengujian).
- Lampiran wajib berupa **Jadwal Pembelajaran** atau **Surat Persetujuan Ketua Prodi / Kepala Pokja Unit Diklat** (PDF/JPG/PNG atau simulasi PDF pada mode demo).
- Bentrok dicek pada **ruang yang sama** dan **kelompok yang sama** pada jam beririsan (mencegah *double booking* di dalam transaksi dengan penguncian baris ruang).
- **Tandai Kelas Selesai** mengisi `jam_selesai_aktual` serta log pemakaian; seluruh pengecekan memakai `COALESCE(jam_selesai_aktual, jam_selesai)`.
- Taruna hanya bisa menandai selesai kelas milik kelompoknya sendiri, dan hanya saat sesi sedang berlangsung.

## Keamanan
Kata sandi di-hash (bcrypt), semua query memakai prepared statement, token CSRF di setiap form,
output di-escape, lampiran divalidasi (tipe asli & ukuran), disimpan di luar akses langsung
dan diunduh lewat `download.php` dengan pemeriksaan hak akses.

**Sebelum produksi:** set `DEMO_MODE` ke `false` di `config.php`, ganti seluruh kata sandi akun demo,
dan jalankan lewat HTTPS.

## Struktur
```
config.php  database.sql  index.php  login.php  logout.php  dashboard.php
availability.php  booking_new.php  bookings.php  booking_detail.php
queue.php  rooms.php  campuses.php  groups.php  schedule.php
api_rooms.php  download.php
inc/ (bootstrap, db, helpers, auth, booking, header, footer)  assets/ (style.css, app.js)
storage/uploads/
```
