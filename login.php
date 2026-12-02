<?php
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Simulasi peran (hanya DEMO_MODE): masuk cepat tanpa mengetik kata sandi.
    if (DEMO_MODE && isset($_POST['demo_user'])) {
        $u = q('SELECT id FROM users WHERE username = ? AND aktif = 1', [(string)$_POST['demo_user']])->fetch();
        if ($u) {
            login_user((int)$u['id']);
            redirect('dashboard.php');
        }
        $error = 'Akun demo tidak ditemukan. Pastikan database.sql sudah diimpor.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $u = q('SELECT id, password_hash FROM users WHERE username = ? AND aktif = 1', [$username])->fetch();
        // Verifikasi tetap dijalankan agar waktu respons tidak membocorkan keberadaan akun.
        $hash = $u['password_hash'] ?? '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe';
        if (password_verify($password, $hash) && $u) {
            login_user((int)$u['id']);
            redirect('dashboard.php');
        }
        $error = 'Nama pengguna atau kata sandi salah.';
    }
}

$demoUsers = DEMO_MODE
    ? q("SELECT username, nama, role, jabatan FROM users WHERE aktif = 1
         ORDER BY FIELD(role,'pemesan','verifikator','taruna'), id")->fetchAll()
    : [];

$title = 'Masuk';
require __DIR__ . '/inc/header.php';
?>
<div class="login-wrap">
  <section class="hero">
    <div class="hero-logo-wrap">
      <div class="hero-logo-badge">
        <img src="assets/logo-pktj.png" alt="Logo Politeknik Keselamatan Transportasi Jalan">
      </div>
    </div>
    <div class="hero-brand">
      <div class="hero-brand-text">
        <span class="hero-pill">BADAN PENGEMBANGAN SDM PERHUBUNGAN</span>
        <strong><?= e(APP_ORG) ?></strong>
      </div>
    </div>

    <h1><?= e(APP_NAME) ?></h1>
    <p class="hero-sub"><?= e(APP_FULLNAME) ?> untuk mendukung efektivitas pembelajaran di <strong>Kampus Perintis</strong> dan <strong>Kampus Margadana</strong>.</p>

    <div class="hero-features">
      <div class="hero-feat">
        <span class="feat-ico"><svg viewBox="0 0 24 24"><path d="M4 21V5a1 1 0 011-1h8a1 1 0 011 1v16M14 9h5a1 1 0 011 1v11M3 21h18"/></svg></span>
        <div>
          <strong>Monitoring Ruang Real-Time</strong>
          <small>Matriks jadwal per jam (07.00–21.00 WIB) lengkap dengan gedung, kapasitas, dan fasilitas.</small>
        </div>
      </div>
      <div class="hero-feat">
        <span class="feat-ico"><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h9"/></svg></span>
        <div>
          <strong>Validasi H-1 &amp; Anti Double Booking</strong>
          <small>Perhitungan durasi otomatis, lampiran wajib terverifikasi, dan pencegahan bentrok jadwal.</small>
        </div>
      </div>
      <div class="hero-feat">
        <span class="feat-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <div>
          <strong>Rilis Kelas Lebih Awal</strong>
          <small>Taruna dapat menandai kelas selesai agar sisa slot langsung tersedia untuk kelompok lain.</small>
        </div>
      </div>
    </div>

    <div class="hero-meta">
      <span><i></i>2 Kampus Aktif</span>
      <span><i></i>Operasional <?= e(JAM_BUKA) ?>–<?= e(JAM_TUTUP) ?> WIB</span>
      <span><i></i>Verifikasi Terintegrasi</span>
    </div>
  </section>

  <section class="login-card">
    <div class="login-card-head">
      <h2>Silahkan Login Untuk Mengakses</h2>
      <p class="muted small" style="margin:0">Gunakan akun resmi yang diberikan oleh Petugas Sarpras.</p>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">Nama pengguna</label>
        <div class="input-icon">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/></svg>
          <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus autocomplete="username">
        </div>
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <div class="input-icon input-pw">
          <svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
          <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
          <button type="button" class="pw-toggle" id="pwToggle" aria-label="Tampilkan kata sandi" title="Tampilkan / sembunyikan kata sandi">
            <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg login-submit">Masuk ke Dashboard</button>
      </div>
    </form>

    <?php if (DEMO_MODE && $demoUsers): ?>
    <div class="demo">
      <div class="demo-head">
        <strong>Simulasi Peran (Mode Demo)</strong>
        <span class="badge badge-menunggu">1-Klik Masuk</span>
      </div>
      <p class="muted small" style="margin:.2rem 0 0">Kata sandi semua akun demo: <code>pktj2026</code></p>
      <form method="post" class="demo-grid">
        <?= csrf_field() ?>
        <?php foreach ($demoUsers as $d):
            $roleCls = $d['role'] === 'verifikator' ? 'badge-disetujui' : ($d['role'] === 'taruna' ? 'badge-berlangsung' : 'badge-menunggu');
        ?>
          <button type="submit" name="demo_user" value="<?= e($d['username']) ?>" class="demo-btn" data-allow-multi>
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($d['nama'], 0, 1))) ?></span>
            <span class="demo-info">
              <strong><?= e($d['nama']) ?></strong>
              <small><?= e($d['jabatan'] ?: ROLE_LABEL[$d['role']]) ?></small>
            </span>
            <span class="badge <?= e($roleCls) ?>"><?= e(ucfirst($d['role'])) ?></span>
          </button>
        <?php endforeach; ?>
      </form>
    </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
