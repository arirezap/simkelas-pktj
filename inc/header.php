<?php
/** @var string $title */
$user    = current_user();
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$title   = $title ?? APP_NAME;

$nav = [];
if ($user) {
    $nav[] = ['dashboard.php', 'Beranda', 'home'];
    $nav[] = ['availability.php', 'Ketersediaan Kelas', 'grid'];
    if ($user['role'] === 'pemesan') {
        $nav[] = ['booking_new.php', 'Ajukan Pemesanan', 'plus'];
        $nav[] = ['bookings.php', 'Pemesanan Saya', 'list'];
    } elseif ($user['role'] === 'verifikator') {
        $pending = (int)q("SELECT COUNT(*) FROM bookings WHERE status = 'menunggu'")->fetchColumn();
        $nav[] = ['queue.php', 'Antrean Verifikasi', 'check', $pending];
        $nav[] = ['rooms.php', 'Data Ruang Kelas', 'door'];
        $nav[] = ['campuses.php', 'Data Kampus', 'building'];
        $nav[] = ['groups.php', 'Kelompok Belajar', 'users'];
    } elseif ($user['role'] === 'taruna') {
        $nav[] = ['schedule.php', 'Jadwal Kelas Aktif', 'clock'];
    }
}

$icons = [
    'home'     => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
    'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'plus'     => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    'check'    => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h9"/>',
    'door'     => '<path d="M5 21V4a1 1 0 011-1h12a1 1 0 011 1v17M3 21h18M15 12h.01"/>',
    'building' => '<path d="M4 21V5a1 1 0 011-1h8a1 1 0 011 1v16M14 9h5a1 1 0 011 1v11M3 21h18M8 8h2M8 12h2M8 16h2"/>',
    'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M17 11a3 3 0 100-6M21.5 20c0-2.6-1.6-4.6-4-5.4"/>',
    'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
];
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $user ? 'app' : 'guest' ?>">
<?php if ($user): ?>
  <header class="topbar">
    <button class="icon-btn" id="navToggle" aria-label="Buka menu" aria-expanded="false">
      <svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <span class="topbar-title"><?= e(APP_NAME) ?></span>
  </header>
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="dashboard.php">
      <span class="brand-mark">SK</span>
      <span><strong><?= e(APP_NAME) ?></strong><small><?= e(APP_ORG) ?></small></span>
    </a>
    <nav>
      <?php foreach ($nav as $n): ?>
        <a href="<?= e($n[0]) ?>" class="<?= $current === $n[0] ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24"><?= $icons[$n[2]] ?></svg>
          <span><?= e($n[1]) ?></span>
          <?php if (!empty($n[3])): ?><em class="count"><?= (int)$n[3] ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-user">
      <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
      <div>
        <strong><?= e($user['nama']) ?></strong>
        <small><?= e(ROLE_LABEL[$user['role']]) ?><?= $user['group_nama'] ? ' · ' . e($user['group_nama']) : '' ?></small>
      </div>
      <a class="logout" href="logout.php" title="Keluar" aria-label="Keluar">
        <svg viewBox="0 0 24 24"><path d="M10 4H5a1 1 0 00-1 1v14a1 1 0 001 1h5M15 8l4 4-4 4M19 12H9"/></svg>
      </a>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>
<?php endif; ?>
<main class="<?= $user ? 'content' : 'content-guest' ?>">
<?php foreach (flash_pull() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
