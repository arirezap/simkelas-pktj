<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('verifikator');

$filter = (string)($_GET['status'] ?? 'menunggu');
$tabs = [
    'menunggu'   => 'Menunggu verifikasi',
    'disetujui'  => 'Disetujui',
    'selesai'    => 'Selesai lebih awal',
    'ditolak'    => 'Ditolak',
    'dibatalkan' => 'Dibatalkan',
    'semua'      => 'Semua',
];
if (!isset($tabs[$filter])) {
    $filter = 'menunggu';
}
$campusId = (int)($_GET['campus_id'] ?? 0);
$tanggal  = (string)($_GET['tanggal'] ?? '');
$campuses = q('SELECT id, nama FROM campuses ORDER BY nama')->fetchAll();

$sql = "SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, r.gedung AS room_gedung, r.kapasitas, c.nama AS campus_nama,
               g.nama AS group_nama, g.jumlah AS group_jumlah, u.nama AS pemesan_nama
        FROM bookings b
        JOIN rooms r ON r.id = b.room_id
        JOIN campuses c ON c.id = r.campus_id
        JOIN study_groups g ON g.id = b.group_id
        JOIN users u ON u.id = b.user_id
        WHERE 1 = 1";
$params = [];
if ($filter !== 'semua') {
    $sql .= ' AND b.status = ?';
    $params[] = $filter;
}
if ($campusId > 0) {
    $sql .= ' AND r.campus_id = ?';
    $params[] = $campusId;
}
if ($tanggal !== '' && valid_date($tanggal)) {
    $sql .= ' AND b.tanggal = ?';
    $params[] = $tanggal;
}
// Antrean: yang paling lama mengajukan didahulukan; riwayat: terbaru dahulu.
$sql .= $filter === 'menunggu'
    ? ' ORDER BY b.created_at ASC, b.id ASC LIMIT 300'
    : ' ORDER BY b.tanggal DESC, b.jam_mulai DESC LIMIT 300';
$rows = q($sql, $params)->fetchAll();

// Tandai potensi bentrok untuk pengajuan yang menunggu.
if ($filter === 'menunggu') {
    foreach ($rows as &$r) {
        $r['bentrok']  = find_conflicts((int)$r['room_id'], $r['tanggal'], $r['jam_mulai'], $r['jam_selesai'], (int)$r['group_id'], (int)$r['id']);
        $r['rebutan']  = find_conflicts((int)$r['room_id'], $r['tanggal'], $r['jam_mulai'], $r['jam_selesai'], null, (int)$r['id'], ['menunggu']);
    }
    unset($r);
}

$counts = [];
foreach (q('SELECT status, COUNT(*) n FROM bookings GROUP BY status')->fetchAll() as $c) {
    $counts[$c['status']] = (int)$c['n'];
}

$title = 'Antrean Verifikasi';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1>Antrean Verifikasi</h1>
    <p>Tinjau pengajuan, periksa bentrok jadwal, lalu setujui atau tolak dengan catatan.</p>
  </div>
</div>

<div class="tabs">
  <?php foreach ($tabs as $k => $label): ?>
    <a class="tab <?= $filter === $k ? 'active' : '' ?>"
       href="?status=<?= e($k) ?>&campus_id=<?= $campusId ?>&tanggal=<?= e($tanggal) ?>">
      <?= e($label) ?><?= $k !== 'semua' && !empty($counts[$k]) ? ' (' . $counts[$k] . ')' : '' ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card mb">
  <form method="get" class="filters">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <div class="field">
      <label for="campus_id">Kampus</label>
      <select id="campus_id" name="campus_id">
        <option value="0">Semua kampus</option>
        <?php foreach ($campuses as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $campusId ? 'selected' : '' ?>><?= e($c['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="tanggal">Tanggal pemakaian</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= e(valid_date($tanggal) ? $tanggal : '') ?>">
    </div>
    <button class="btn btn-primary" type="submit" data-allow-multi>Terapkan</button>
    <a class="btn" href="?status=<?= e($filter) ?>">Reset</a>
  </form>
</div>

<div class="card">
<?php if (!$rows): ?>
  <div class="empty"><?= $filter === 'menunggu' ? 'Tidak ada pengajuan yang menunggu. 🎉' : 'Tidak ada data.' ?></div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Diajukan</th><th>Jadwal</th><th>Ruang</th><th>Kelompok</th><th>Pemesan / keperluan</th><th>Status</th><th></th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $b): ?>
        <tr>
          <td class="nowrap"><?= e(date('d/m H:i', strtotime($b['created_at']))) ?>
            <small class="mono"><?= e($b['kode']) ?></small></td>
          <td class="nowrap"><?= e(tgl_id($b['tanggal'], false)) ?>
            <small><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($b['jam_selesai_aktual'] ?? $b['jam_selesai'])) ?></small></td>
          <td><?= e($b['room_kode']) ?><small><?= e($b['campus_nama']) ?><?= !empty($b['room_gedung']) ? ' · ' . e($b['room_gedung']) : '' ?></small></td>
          <td><?= e($b['group_nama']) ?><small><?= (int)$b['group_jumlah'] ?> orang</small></td>
          <td><?= e($b['pemesan_nama']) ?><small><?= e($b['keperluan']) ?></small></td>
          <td>
            <?= status_badge($b) ?>
            <?php if ($filter === 'menunggu'): ?>
              <?php if (!empty($b['bentrok'])): ?><br><span class="badge badge-bentrok" title="<?= e(conflict_text($b['bentrok'][0])) ?>">Bentrok</span>
              <?php elseif (!empty($b['rebutan'])): ?><br><span class="badge badge-rebutan">Ada pengajuan serupa</span>
              <?php else: ?><br><span class="badge badge-aman">Tidak bentrok</span><?php endif; ?>
              <?php if ((int)$b['kapasitas'] < (int)$b['group_jumlah']): ?><br><span class="badge badge-rebutan">Kapasitas kurang</span><?php endif; ?>
            <?php endif; ?>
          </td>
          <td class="right"><a class="btn btn-sm <?= $b['status'] === 'menunggu' ? 'btn-primary' : '' ?>"
              href="booking_detail.php?id=<?= (int)$b['id'] ?>"><?= $b['status'] === 'menunggu' ? 'Tinjau' : 'Detail' ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
