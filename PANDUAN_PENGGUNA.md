# Buku Panduan Penggunaan — SIM-KELAS PKTJ

**Sistem Pemesanan dan Pemantauan Ruang Kelas**  
Politeknik Keselamatan Transportasi Jalan (Kampus Perintis & Kampus Margadana)

---

## 1. Sekilas Aplikasi

**SIM-KELAS PKTJ** digunakan untuk merencanakan, memesan, memverifikasi, dan memantau penggunaan ruang kelas di **Kampus Perintis** dan **Kampus Margadana** pada jam operasional **07.00–21.00 WIB**.

Aplikasi ini memiliki **3 peran pengguna**:

| Peran | Contoh Pengguna | Tugas Utama |
|---|---|---|
| **Pemesan** | Pengurus Prodi, Pengurus Diklat, Dosen | Merencanakan jadwal, mengecek ruang kosong, dan mengajukan pemesanan kelas |
| **Petugas Sarpras / Manajer Kelas** | Petugas Sarana Prasarana | Memverifikasi (menyetujui/menolak) pengajuan serta mengelola data kampus, ruang, dan kelompok |
| **Taruna** | Ketua Kelompok Taruna / Peserta Diklat | Memantau jadwal kelas aktif dan melakukan rilis kelas lebih awal (*Tandai Kelas Selesai*) |

---

## 2. Alur Bisnis Proses (Flowchart)

### 2.1 Alur Utama Pemesanan hingga Rilis Kelas

```mermaid
flowchart TD
    A(["Mulai: Pengguna Login"]) --> B["Buka Dashboard Utama / Ketersediaan Kelas"]
    B --> C{"Pilih Cara Pesan"}
    C -->|"Klik slot kosong di Timeline"| D["Buka Form Ajukan Pemesanan<br/>(Kampus, Ruang, Tanggal, Jam terisi otomatis)"]
    C -->|"Menu Ajukan Pemesanan"| D

    D --> E["Pilih Lokasi Kampus & Kelompok Belajar"]
    E --> F["Pilih Tanggal, Jam Mulai & Durasi<br/>(Jam Selesai terhitung otomatis)"]
    F --> G{"Validasi Batas H-1<br/>(atau Mode Demo H-0 aktif)?"}
    G -->|"Tidak valid (H-0 / tanggal lewat)"| G1["Peringatan H-1 tampil<br/>Ubah tanggal ke H-1+ atau aktifkan Mode Demo"] --> F
    G -->|"Valid"| H{"Cek Kapasitas &<br/>Double Booking Ruang/Kelompok"}

    H -->|"Bentrok / Kapasitas kurang"| H1["Ruang nonaktif di daftar<br/>Pilih ruang atau jam lain"] --> F
    H -->|"Tersedia / Kosong"| I["Isi Keperluan & Unggah Lampiran Wajib<br/>(PDF/JPG/PNG maks. 2 MB atau Simulasi PDF)"]
    I --> J["Kirim Pengajuan<br/>Status: Menunggu Verifikasi"]

    J --> K["Petugas Sarpras / Manajer Kelas<br/>Meninjau di Antrean Verifikasi"]
    K --> L{"Keputusan Verifikator"}
    L -->|"Tolak (wajib isi alasan)"| M["Status: Ditolak<br/>Pemesan melihat catatan alasan"]
    L -->|"Setujui (cek ulang bentrok + kunci ruang)"| N["Status: Disetujui<br/>Ruang terjadwal pada Timeline"]

    N --> O["Saat Jam Pelajaran Tiba<br/>Status: Sedang Berlangsung"]
    O --> P{"Kelas selesai lebih awal<br/>sebelum jam selesai?"}
    P -->|"Ya (oleh Taruna kelompok terkait)"| Q["Taruna klik 'Tandai Kelas Selesai'<br/>Catat jam_selesai_aktual & log pemakaian"]
    Q --> R["Status Ruang: Tersedia / Kosong<br/>Sisa slot waktu hari itu terbuka lagi"]
    P -->|"Tidak (hingga jam selesai)"| S["Status otomatis menjadi Terlaksana"]
```

### 2.2 Alur Validasi Aturan Bisnis Form Pemesanan

```mermaid
flowchart LR
    V1["1. Kampus<br/>Perintis / Margadana"] --> V2["2. Waktu & Durasi<br/>Hari otomatis, 30–180 mnt / kustom<br/>Rentang 07.00–21.00 WIB"]
    V2 --> V3{"3. Aturan H-1"}
    V3 -->|"Normal"| V3A["Tanggal >= Besok (H-1)"]
    V3 -->|"Mode Demo H-0"| V3B["Boleh Hari Ini (H-0)<br/>selama jam selesai > sekarang"]
    V3A --> V4
    V3B --> V4
    V4["4. Anti Double Booking<br/>Cek ruang & kelompok pada<br/>status menunggu/disetujui/selesai"] --> V5["5. Lampiran Wajib<br/>Jadwal Pembelajaran /<br/>Surat Persetujuan Kaprodi/Diklat"]
```

---

## 3. Cara Masuk ke Aplikasi

1. Buka halaman login aplikasi (`login.php`).
2. Masukkan **Nama pengguna** dan **Kata sandi** (gunakan tombol ikon mata untuk menampilkan/menyembunyikan kata sandi).
3. **Untuk pengujian (Mode Demo aktif):** klik langsung salah satu tombol pada bagian **Simulasi Peran (Mode Demo)** di bagian bawah kartu login (kata sandi semua akun demo: `pktj2026`):
   - **Pemesan:** `prodi_mtj`, `diklat`, `dosen1`
   - **Petugas Sarpras / Manajer Kelas:** `petugas`
   - **Taruna / Kelompok Belajar:** `taruna_mtj1a`, `taruna_tro1a`, `taruna_pkb1`

---

## 4. Panduan Penggunaan Berdasarkan Peran

### A. Pemesan (Prodi / Diklat / Dosen)

#### 1) Merencanakan Kelas di Dashboard Utama
- **Filter Cepat:** saring tampilan berdasarkan **Lokasi Kampus** (*Semua Lokasi / Kampus Perintis / Kampus Margadana*), **Tanggal**, **Status Kelas** (*Tersedia / Sedang Digunakan / Menunggu Verifikasi / Selesai Lebih Awal*), serta **Jenis Pengguna / Prodi / Diklat**.
- **Ringkasan KPI Harian:** pantau *Total Ruang Kelas*, *Kelas Tersedia Saat Ini*, *Kelas Sedang Digunakan*, *Menunggu Verifikasi*, dan *Persentase Okupansi Harian*.
- **Timeline Jadwal (07.00–21.00 WIB):** lihat blok waktu yang sudah terisi dan blok kosong bertanda `+`. **Klik slot kosong** mana saja untuk langsung membuka form pemesanan dengan kampus, ruang, tanggal, dan jam yang terisi otomatis.
- **Laporan & Log Pemakaian Harian:** lihat riwayat pemakaian harian, perbandingan *Jam Terjadwal vs Jam Selesai Aktual*, status verifikasi, dan tombol **Pratinjau / Buka** lampiran (khusus pengajuan milik Anda) atau **Cetak Laporan**.

#### 2) Mengajukan Pemesanan Kelas (`Ajukan Pemesanan`)
1. **Lokasi Kampus & Kelompok:** pilih tegas antara **Kampus Perintis** atau **Kampus Margadana**, lalu pilih **Kelompok Belajar / Taruna**.
2. **Hari, Tanggal, Jam Mulai & Durasi:**
   - Pilih **Tanggal Pembelajaran** (**Hari** terisi otomatis).
   - Secara default berlaku aturan **H-1** (minimal tanggal besok). Jika memilih hari ini (H-0) pada mode normal, sistem menampilkan peringatan validasi. Saat pengujian, Anda dapat mencentang **Mode Demo / Uji Coba: Izinkan pemesanan hari ini (H-0)**.
   - Pilih **Jam Mulai** dan **Durasi Waktu** (`30`, `60`, `90`, `120`, `150`, `180` menit, atau `Kustom`), maka **Jam Selesai** akan terhitung otomatis.
3. **Pilih Ruang Kelas:** daftar ruang tampil sesuai kampus terpilih lengkap dengan **gedung, kapasitas, fasilitas**, dan statusnya. Ruang yang bentrok atau kapasitasnya lebih kecil dari jumlah anggota kelompok otomatis dinonaktifkan.
4. **Keperluan & Lampiran Wajib:**
   - Isi **Keperluan / Mata Kuliah**.
   - Pilih **Jenis Dokumen Lampiran** (*Jadwal Pembelajaran* atau *Surat Persetujuan Ketua Prodi / Kepala Pokja Unit Diklat*).
   - Unggah berkas **PDF / JPG / PNG** (maksimal **2 MB**) dengan pratinjau nama berkas, atau centang **lampiran simulasi** pada mode uji coba.
5. Klik **Kirim Pengajuan**. Status awal pengajuan adalah **Menunggu Verifikasi**.

#### 3) Memantau & Membatalkan Pemesanan (`Pemesanan Saya`)
- Buka menu **Pemesanan Saya** untuk menyaring status pengajuan (`Menunggu`, `Disetujui`, `Selesai lebih awal`, `Ditolak`, `Dibatalkan`).
- Buka **Detail** untuk melihat riwayat status, catatan penolakan petugas, mengunduh lampiran, atau menekan **Batalkan pemesanan** (dapat dilakukan selama status masih *Menunggu* atau *Disetujui* sebelum kelas dimulai).

---

### B. Petugas Sarpras / Manajer Kelas (Verifikator)

#### 1) Memverifikasi Pengajuan (`Antrean Verifikasi`)
1. Buka menu **Antrean Verifikasi** (angka lencana di sidebar menunjukkan jumlah pengajuan yang menunggu).
2. Perhatikan penanda otomatis pada tabel:
   - `Tidak bentrok` — aman untuk disetujui.
   - `Bentrok` — beririsan dengan jadwal yang sudah disetujui.
   - `Ada pengajuan serupa` — ada pengajuan lain yang juga menunggu di slot beririsan.
   - `Kapasitas kurang` — jumlah anggota kelompok melebihi kapasitas ruang.
3. Klik **Tinjau** untuk membuka halaman detail, periksa rincian dan **Lampiran Dokumen**, lalu:
   - Klik **Setujui** (sistem mengunci baris ruang di database dan mengecek ulang bentrok agar tidak terjadi *double booking*), atau
   - Klik **Tolak** (**wajib mengisi Catatan / Alasan penolakan**).

#### 2) Mengelola Data Master
- **Data Ruang Kelas:** tambah/ubah ruang beserta kampus, kode, nama, **gedung**, kapasitas, fasilitas, dan status (`Aktif` / `Nonaktif` misalnya saat perbaikan).
- **Data Kampus:** kelola data lokasi kampus.
- **Kelompok Belajar:** kelola daftar kelompok taruna/diklat, program studi, dan jumlah anggota.

---

### C. Taruna / Kelompok Belajar

#### Rilis Kelas Lebih Awal (`Tandai Kelas Selesai`)
1. Masuk ke **Beranda** atau buka menu **Jadwal Kelas Aktif**.
2. Pada sesi milik kelompok Anda yang berstatus **Sedang berlangsung**, klik tombol **Tandai Kelas Selesai**.
3. Isi catatan singkat bila perlu (opsional), lalu klik **Ya, Tandai Kelas Selesai**.
4. Sistem langsung:
   - Mengubah status ruang menjadi **Tersedia / Kosong**.
   - Mencatat **waktu selesai aktual** (`jam_selesai_aktual`) pada data pemesanan dan riwayat/log pemakaian.
   - Membuka kembali **sisa slot waktu** pada hari tersebut agar dapat dipesan atau digunakan kelompok belajar lain.

---

## 5. Arti Status Pemesanan & Warna Timeline

| Status / Warna | Arti |
|---|---|
| **Menunggu verifikasi** (Garis kuning/amber bergaris) | Pengajuan sudah masuk dan memblokir *double booking*, menunggu keputusan Petugas Sarpras |
| **Disetujui** (Biru) | Pengajuan disetujui dan siap digunakan sesuai jadwal |
| **Sedang berlangsung** (Hijau) | Kelas sedang dipakai saat ini (dapat diakhiri lebih awal oleh Taruna kelompok terkait) |
| **Selesai lebih awal** (Ungu) | Kelas sudah selesai lebih awal; sisa waktu setelah `jam_selesai_aktual` kembali **Tersedia / Kosong** |
| **Terlaksana** (Abu-abu) | Jadwal yang disetujui telah melewati jam selesai normal |
| **Ditolak** (Merah) | Pengajuan ditolak Petugas Sarpras beserta catatan alasan |
| **Dibatalkan** (Abu-abu muda) | Pengajuan dibatalkan oleh pemesan sebelum sesi dimulai |

---

## 6. Pertanyaan Umum (FAQ)

- **Mengapa pengajuan untuk hari ini (H-0) ditolak?**  
  Karena aturan bisnis mewajibkan pengajuan maksimal **H-1** (1 hari sebelum jadwal kelas). Untuk keperluan uji coba di hari yang sama, aktifkan toggle **Mode Demo / Uji Coba (Izinkan H-0)** pada formulir pemesanan.
- **Mengapa ruang tidak bisa dipilih pada form pemesanan?**  
  Pastikan jam berada pada rentang **07.00–21.00 WIB**, kapasitas ruang mencukupi jumlah anggota kelompok, dan slot waktu tersebut tidak beririsan dengan jadwal *Disetujui* maupun *Menunggu Verifikasi*.
- **Mengapa tombol *Tandai Kelas Selesai* tidak muncul bagi Taruna?**  
  Tombol hanya tampil untuk akun **Taruna** yang tergabung dalam kelompok pemilik sesi tersebut, pada tanggal hari ini, dan saat waktu berjalan berada di antara `jam_mulai` dan `jam_selesai`.
