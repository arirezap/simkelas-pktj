<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('pemesan');

$filter = (string)($_GET['status'] ?? 'semua');
$tabs = [
    'semua'      => 'Semua',
    'menunggu'   => 'Menunggu',
    'disetujui'  => 'Disetujui',
    'selesai'    => 'Selesai lebih awal',
    'ditolak'    => 'Ditolak',
    'dibatalkan' => 'Dibatalkan',
];
if (!isset($tabs[$filter])) {
    $filter = 'semua';
}

$sql = "SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, c.nama AS campus_nama, g.nama AS group_nama
        FROM bookings b
        JOIN rooms r ON r.id = b.room_id
        JOIN campuses c ON c.id = r.campus_id
        JOIN study_groups g ON g.id = b.group_id
        WHERE b.user_id = ?";
$params = [$user['id']];
if ($filter !== 'semua') {
    $sql .= ' AND b.status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY b.tanggal DESC, b.jam_mulai DESC LIMIT 200';
$rows = q($sql, $params)->fetchAll();

$counts = [];
foreach (q('SELECT status, COUNT(*) n FROM bookings WHERE user_id = ? GROUP BY status', [$user['id']])->fetchAll() as $r) {
    $counts[$r['status']] = (int)$r['n'];
}

$title = 'Pemesanan Saya';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1>Pemesanan Saya</h1>
    <p>Pantau status seluruh pengajuan kelas yang Anda buat.</p>
  </div>
  <a class="btn btn-primary" href="booking_new.php">+ Ajukan pemesanan</a>
</div>

<div class="tabs">
  <?php foreach ($tabs as $k => $label): ?>
    <a class="tab <?= $filter === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?>">
      <?= e($label) ?><?= $k !== 'semua' && !empty($counts[$k]) ? ' (' . $counts[$k] . ')' : '' ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card">
<?php if (!$rows): ?>
  <div class="empty">Belum ada pemesanan<?= $filter !== 'semua' ? ' dengan status ini' : '' ?>.</div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kode</th><th>Jadwal</th><th>Ruang</th><th>Kelompok</th><th>Keperluan</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $b): ?>
        <tr>
          <td class="mono nowrap"><?= e($b['kode']) ?></td>
          <td class="nowrap"><?= e(tgl_id($b['tanggal'], false)) ?>
            <small><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($b['jam_selesai_aktual'] ?? $b['jam_selesai'])) ?></small></td>
          <td><?= e($b['room_kode']) ?><small><?= e($b['campus_nama']) ?></small></td>
          <td><?= e($b['group_nama']) ?></td>
          <td><?= e($b['keperluan']) ?></td>
          <td><?= status_badge($b) ?></td>
          <td class="right"><a class="btn btn-sm" href="booking_detail.php?id=<?= (int)$b['id'] ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
