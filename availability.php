<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_login();

$campuses = q('SELECT id, kode, nama FROM campuses ORDER BY nama')->fetchAll();
$tanggal  = (string)($_GET['tanggal'] ?? date('Y-m-d'));
if (!valid_date($tanggal)) {
    $tanggal = date('Y-m-d');
}
$campusId = (int)($_GET['campus_id'] ?? ($campuses[0]['id'] ?? 0));
$campus   = null;
foreach ($campuses as $c) {
    if ((int)$c['id'] === $campusId) {
        $campus = $c;
    }
}
if (!$campus && $campuses) {
    $campus   = $campuses[0];
    $campusId = (int)$campus['id'];
}

$rooms = $campus
    ? q("SELECT id, kode, nama, gedung, kapasitas, fasilitas, status FROM rooms WHERE campus_id = ? ORDER BY kode", [$campusId])->fetchAll()
    : [];

$bookingsByRoom = [];
if ($rooms) {
    $rows = q("SELECT b.*, g.nama AS group_nama
               FROM bookings b
               JOIN study_groups g ON g.id = b.group_id
               JOIN rooms r ON r.id = b.room_id
               WHERE r.campus_id = ? AND b.tanggal = ? AND b.status IN ('menunggu','disetujui','selesai')
               ORDER BY b.jam_mulai", [$campusId, $tanggal])->fetchAll();
    foreach ($rows as $r) {
        $bookingsByRoom[(int)$r['room_id']][] = $r;
    }
}

$startMin = to_min(JAM_BUKA);
$endMin   = to_min(JAM_TUTUP);
$total    = $endMin - $startMin;
$hours    = intdiv($total, 60);

$isToday = ($tanggal === date('Y-m-d'));
$nowMin  = to_min(date('H:i'));
$showNow = $isToday && $nowMin >= $startMin && $nowMin <= $endMin;

$busyNow = 0;
$activeRooms = 0;
foreach ($rooms as $r) {
    if ($r['status'] === 'aktif') {
        $activeRooms++;
    }
}

function room_busy_now(array $list, int $nowMin): ?array
{
    foreach ($list as $b) {
        if (!in_array($b['status'], ['disetujui', 'selesai'], true)) {
            continue;
        }
        $end = $b['jam_selesai_aktual'] ?? $b['jam_selesai'];
        if (to_min($b['jam_mulai']) <= $nowMin && to_min($end) > $nowMin) {
            return $b;
        }
    }
    return null;
}

$title = 'Ketersediaan Kelas';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1>Ketersediaan Kelas</h1>
    <p><?= e(tgl_id($tanggal)) ?><?= $campus ? ' · ' . e($campus['nama']) : '' ?></p>
  </div>
  <?php if ($user['role'] === 'pemesan'): ?>
    <a class="btn btn-primary" href="booking_new.php?tanggal=<?= e($tanggal) ?>&campus_id=<?= (int)$campusId ?>">+ Ajukan pemesanan</a>
  <?php endif; ?>
</div>

<div class="tabs">
  <?php foreach ($campuses as $c): ?>
    <a class="tab <?= (int)$c['id'] === $campusId ? 'active' : '' ?>"
       href="?campus_id=<?= (int)$c['id'] ?>&tanggal=<?= e($tanggal) ?>"><?= e($c['nama']) ?></a>
  <?php endforeach; ?>
</div>

<div class="card mb">
  <form method="get" class="filters">
    <input type="hidden" name="campus_id" value="<?= (int)$campusId ?>">
    <div class="field">
      <label for="tanggal">Tanggal</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>">
    </div>
    <button class="btn btn-primary" type="submit" data-allow-multi>Tampilkan</button>
    <a class="btn" href="?campus_id=<?= (int)$campusId ?>&tanggal=<?= e(date('Y-m-d', strtotime($tanggal . ' -1 day'))) ?>">← Sebelumnya</a>
    <a class="btn" href="?campus_id=<?= (int)$campusId ?>&tanggal=<?= e(date('Y-m-d')) ?>">Hari ini</a>
    <a class="btn" href="?campus_id=<?= (int)$campusId ?>&tanggal=<?= e(date('Y-m-d', strtotime($tanggal . ' +1 day'))) ?>">Berikutnya →</a>
  </form>
</div>

<div class="card">
<?php if (!$rooms): ?>
  <div class="empty">Belum ada ruang kelas pada kampus ini.</div>
<?php else: ?>
  <div class="tl-scroll">
    <div class="tl" style="--hours: <?= $hours ?>">
      <div class="tl-row tl-head">
        <div class="tl-label"></div>
        <div class="tl-track">
          <?php for ($h = 0; $h <= $hours; $h++): ?>
            <span style="left: <?= round($h / $hours * 100, 3) ?>%"><?= sprintf('%02d:00', intdiv($startMin, 60) + $h) ?></span>
          <?php endfor; ?>
        </div>
      </div>
      <?php foreach ($rooms as $r):
          $list = $bookingsByRoom[(int)$r['id']] ?? [];
          $now  = ($isToday && $r['status'] === 'aktif') ? room_busy_now($list, $nowMin) : null;
          if ($now) { $busyNow++; }
      ?>
        <div class="tl-row">
          <div class="tl-label">
            <strong><?= e($r['kode']) ?> · <?= e($r['nama']) ?></strong>
            <small><?= e($r['gedung'] ?: '-') ?> · Kapasitas <?= (int)$r['kapasitas'] ?> orang</small>
            <?php if ($r['fasilitas']): ?><small><?= e($r['fasilitas']) ?></small><?php endif; ?>
            <?php if ($r['status'] !== 'aktif'): ?>
              <span class="chip busy">Nonaktif</span>
            <?php elseif ($isToday): ?>
              <span class="chip <?= $now ? 'busy' : 'free' ?>"><?= $now ? 'Terpakai · ' . e($now['group_nama']) : 'Tersedia / Kosong' ?></span>
            <?php endif; ?>
          </div>
          <div class="tl-track">
            <?php foreach ($list as $b):
                $s = max(to_min($b['jam_mulai']), $startMin);
                $eRaw = $b['jam_selesai_aktual'] ?? $b['jam_selesai'];
                $e2 = min(to_min($eRaw), $endMin);
                if ($e2 <= $s) { continue; }
                $cls = $b['status'];
                if ($cls === 'disetujui' && $isToday && to_min($b['jam_mulai']) <= $nowMin && to_min($b['jam_selesai']) > $nowMin) {
                    $cls = 'berlangsung';
                }
                $label = $b['group_nama'] . ' · ' . jam($b['jam_mulai']) . '–' . jam($eRaw)
                       . ($b['status'] === 'menunggu' ? ' (menunggu verifikasi)' : '')
                       . ($b['status'] === 'selesai' ? ' (dikosongkan lebih awal)' : '')
                       . ' — ' . $b['keperluan'];
            ?>
              <div class="tl-bar <?= e($cls) ?>"
                   style="left: <?= round(($s - $startMin) / $total * 100, 3) ?>%; width: <?= round(($e2 - $s) / $total * 100, 3) ?>%"
                   title="<?= e($label) ?>">
                <b><?= e($b['group_nama']) ?></b>
                <span><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($eRaw)) ?></span>
              </div>
            <?php endforeach; ?>
            <?php if ($showNow): ?>
              <div class="tl-now" style="left: <?= round(($nowMin - $startMin) / $total * 100, 3) ?>%" title="Sekarang <?= e(date('H:i')) ?>"></div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="legend">
    <span><i style="background:var(--blue-600)"></i>Disetujui</span>
    <span><i style="background:var(--green-600)"></i>Sedang berlangsung</span>
    <span><i style="background:var(--violet-600)"></i>Dikosongkan lebih awal</span>
    <span><i style="background:repeating-linear-gradient(135deg,#f7d27a,#f7d27a 4px,#fbe4a7 4px,#fbe4a7 8px)"></i>Menunggu verifikasi</span>
    <?php if ($showNow): ?><span><i style="background:var(--red-600);width:3px"></i>Waktu sekarang</span><?php endif; ?>
  </div>
  <?php if ($isToday): ?>
    <p class="muted small mt" style="margin-bottom:0">
      Saat ini <strong><?= $activeRooms - $busyNow ?></strong> dari <strong><?= $activeRooms ?></strong> ruang aktif berstatus <strong>Tersedia / Kosong</strong>.
    </p>
  <?php endif; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
