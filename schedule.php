<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('taruna');

/* --- Aksi: Selesai Pembelajaran / Kosongkan Kelas Lebih Awal --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bid  = (int)($_POST['booking_id'] ?? 0);
    $note = mb_substr(trim((string)($_POST['catatan'] ?? '')), 0, 255);
    $b    = get_booking($bid);
    $nowD = date('Y-m-d');
    $nowT = date('H:i:s');

    if (!$b || !$user['group_id'] || (int)$b['group_id'] !== (int)$user['group_id']) {
        flash('error', 'Anda hanya dapat mengosongkan kelas milik kelompok Anda.');
    } elseif ($b['status'] !== 'disetujui') {
        flash('error', 'Sesi ini sudah tidak aktif atau sudah dikosongkan.');
    } elseif ($b['tanggal'] !== $nowD || $b['jam_mulai'] > $nowT) {
        flash('error', 'Sesi belum dimulai, sehingga belum bisa diakhiri.');
    } elseif ($b['jam_selesai'] <= $nowT) {
        flash('info', 'Jadwal sesi ini sudah berakhir dengan sendirinya.');
    } else {
        $n = q("UPDATE bookings
                SET status = 'selesai', jam_selesai_aktual = ?, released_by = ?, released_at = NOW(), released_note = ?
                WHERE id = ? AND status = 'disetujui'", [$nowT, $user['id'], $note ?: null, $bid])->rowCount();
        if ($n) {
            log_booking($bid, (int)$user['id'], 'selesai',
                'Tandai Kelas Selesai pukul ' . substr($nowT, 0, 5) . ' WIB (jadwal semula ' . jam($b['jam_selesai']) . ' WIB)' . ($note ? ' — ' . $note : ''));
            flash('success', 'Terima kasih! Waktu selesai aktual (' . substr($nowT, 0, 5) . ' WIB) telah dicatat. Ruang ' . $b['room_kode'] . ' kini berstatus Tersedia / Kosong dan sisa slot waktu terbuka untuk kelompok lain.');
        } else {
            flash('error', 'Sesi ini sudah diproses.');
        }
    }
    redirect('schedule.php');
}

$today = date('Y-m-d');
$nowT  = date('H:i:s');

$sessions = q("SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, r.gedung AS room_gedung, c.nama AS campus_nama, g.nama AS group_nama
               FROM bookings b
               JOIN rooms r ON r.id = b.room_id
               JOIN campuses c ON c.id = r.campus_id
               JOIN study_groups g ON g.id = b.group_id
               WHERE b.tanggal = ? AND b.status IN ('disetujui','selesai')
               ORDER BY c.nama, b.jam_mulai, r.kode", [$today])->fetchAll();

$upcoming = [];
if ($user['group_id']) {
    $upcoming = q("SELECT b.*, r.kode AS room_kode, c.nama AS campus_nama
                   FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN campuses c ON c.id = r.campus_id
                   WHERE b.group_id = ? AND b.status = 'disetujui' AND b.tanggal > ?
                   ORDER BY b.tanggal, b.jam_mulai LIMIT 10", [$user['group_id'], $today])->fetchAll();
}

$title = 'Jadwal Kelas Aktif';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1>Jadwal Kelas Aktif</h1>
    <p><?= e(tgl_id($today)) ?> · <span id="clock" class="mono"><?= e(date('H:i')) ?></span> WIB
      <?= $user['group_nama'] ? ' · Kelompok Anda: <strong>' . e($user['group_nama']) . '</strong>' : '' ?></p>
  </div>
  <a class="btn" href="availability.php">Lihat ketersediaan ruang</a>
</div>

<div class="card">
  <div class="card-head"><h2>Sesi hari ini</h2></div>
<?php if (!$sessions): ?>
  <div class="empty">Belum ada sesi kelas yang disetujui untuk hari ini.</div>
<?php endif; ?>
<?php foreach ($sessions as $s):
    $mine    = $user['group_id'] && (int)$s['group_id'] === (int)$user['group_id'];
    $running = $s['status'] === 'disetujui' && $s['jam_mulai'] <= $nowT && $s['jam_selesai'] > $nowT;
    $endTime = $s['jam_selesai_aktual'] ?? $s['jam_selesai'];
    $over    = $s['status'] === 'disetujui' && $s['jam_selesai'] <= $nowT;
    $future  = $s['status'] === 'disetujui' && $s['jam_mulai'] > $nowT;
?>
  <div class="session <?= $mine ? 'mine' : '' ?>">
    <div>
      <h3><?= e($s['group_nama']) ?> <?= $mine ? '<span class="badge badge-berlangsung">Kelompok Anda</span>' : '' ?></h3>
      <div class="muted"><?= e($s['room_kode']) ?> · <?= e($s['room_nama']) ?> · <?= e($s['campus_nama']) ?><?= !empty($s['room_gedung']) ? ' (' . e($s['room_gedung']) . ')' : '' ?></div>
      <div class="small muted"><?= e($s['keperluan']) ?></div>
    </div>
    <div class="when"><?= e(jam($s['jam_mulai'])) ?>–<?= e(jam($endTime)) ?></div>
    <div>
      <?php if ($s['status'] === 'selesai'): ?>
        <span class="badge badge-selesai">Tersedia / Kosong (selesai <?= e(jam($s['jam_selesai_aktual'])) ?>)</span>
      <?php elseif ($over): ?>
        <span class="badge badge-terlaksana">Terlaksana</span>
      <?php elseif ($future): ?>
        <span class="badge badge-disetujui">Belum dimulai</span>
      <?php elseif ($running): ?>
        <span class="badge badge-berlangsung">Sedang berlangsung</span>
      <?php endif; ?>
      <?php if ($mine && $running): ?>
        <button class="btn btn-amber" type="button" data-dialog="releaseDialog"
                data-booking="<?= (int)$s['id'] ?>"
                data-label="<?= e($s['room_kode'] . ' · jadwal sampai ' . jam($s['jam_selesai'])) ?>">
          Tandai Kelas Selesai
        </button>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>

<?php if ($upcoming): ?>
<div class="card">
  <h2>Jadwal mendatang kelompok Anda</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Tanggal</th><th>Jam</th><th>Ruang</th><th>Keperluan</th></tr></thead>
    <tbody><?php foreach ($upcoming as $u): ?>
      <tr><td><?= e(tgl_id($u['tanggal'])) ?></td><td><?= e(jam($u['jam_mulai'])) ?>–<?= e(jam($u['jam_selesai'])) ?></td>
          <td><?= e($u['room_kode']) ?><small><?= e($u['campus_nama']) ?></small></td><td><?= e($u['keperluan']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div>
<?php endif; ?>

<dialog id="releaseDialog">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="booking_id" value="">
    <h2>Tandai kelas selesai sekarang?</h2>
    <p class="muted">Status ruang <strong data-fill="label"></strong> akan berubah menjadi <strong>Tersedia / Kosong</strong> pada pukul
      <strong><?= e(date('H:i')) ?> WIB</strong>. Sisa slot waktu hari ini otomatis terbuka untuk kelompok belajar lain dan waktu selesai aktual dicatat di log pemakaian.</p>
    <div class="field">
      <label for="catatan">Catatan <span class="opt">(opsional)</span></label>
      <input type="text" id="catatan" name="catatan" maxlength="255" placeholder="Contoh: Materi selesai lebih cepat">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-amber">Ya, Tandai Kelas Selesai</button>
      <button type="button" class="btn" data-close>Batal</button>
    </div>
  </form>
</dialog>

<script>
  // Jam berjalan agar taruna tahu waktu sesi
  (function () {
    var el = document.getElementById('clock');
    if (!el) return;
    setInterval(function () {
      var d = new Date();
      el.textContent = ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
    }, 15000);
  })();
</script>
<?php require __DIR__ . '/inc/footer.php'; ?>
