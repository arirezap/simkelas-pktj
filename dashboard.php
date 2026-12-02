<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_login();

$today    = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$nowT     = date('H:i:s');
$hour     = (int)date('G');
$salam    = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

$campuses = q("SELECT id, kode, nama FROM campuses ORDER BY FIELD(kode, 'PRT', 'MGD'), nama")->fetchAll();
$prodiList = q("SELECT DISTINCT prodi FROM study_groups WHERE aktif = 1 AND prodi IS NOT NULL AND prodi <> '' ORDER BY prodi")->fetchAll(PDO::FETCH_COLUMN);

// Filter Cepat
$campusId = (int)($_GET['campus_id'] ?? 0);
$validCampusIds = array_map(static function ($c) { return (int)$c['id']; }, $campuses);
if ($campusId !== 0 && !in_array($campusId, $validCampusIds, true)) {
    $campusId = 0;
}

$tanggal = (string)($_GET['tanggal'] ?? $today);
if (!valid_date($tanggal)) {
    $tanggal = $today;
}

$statusOptions = [
    'semua'     => 'Semua Status',
    'tersedia'  => 'Tersedia',
    'digunakan' => 'Sedang Digunakan',
    'menunggu'  => 'Menunggu Verifikasi',
    'selesai'   => 'Selesai Lebih Awal',
];
$statusKelas = (string)($_GET['status_kelas'] ?? 'semua');
if (!isset($statusOptions[$statusKelas])) {
    $statusKelas = 'semua';
}

$jenisPengguna = trim((string)($_GET['jenis_pengguna'] ?? ''));

$dash = get_dashboard_data($campusId, $tanggal, $statusKelas, $jenisPengguna);
$kpi  = $dash['kpi'];
$matrixRooms = $dash['matrix_rooms'];
$logs        = $dash['logs'];
$isToday     = $dash['is_today'];
$nowMin      = $dash['now_min'];
$openMin     = $dash['open_min'];
$closeMin    = $dash['close_min'];
$totalSpan   = max(1, $closeMin - $openMin);
$hoursCount  = intdiv($totalSpan, 60);
$showNow     = $isToday && $nowMin >= $openMin && $nowMin <= $closeMin;

// Kelompokkan matriks berdasarkan kampus agar Kampus Perintis & Kampus Margadana tampil terstruktur.
$roomsByCampus = [];
foreach ($matrixRooms as $meta) {
    $cName = $meta['room']['campus_nama'];
    $roomsByCampus[$cName][] = $meta;
}

// Ringkasan cepat sesuai peran
$recentRejected = [];
if ($user['role'] === 'pemesan') {
    $recentRejected = q(
        "SELECT id, kode, catatan_verifikator FROM bookings WHERE user_id = ? AND status = 'ditolak' ORDER BY verified_at DESC LIMIT 2",
        [$user['id']]
    )->fetchAll();
}

$tarunaSessions = [];
if ($user['role'] === 'taruna' && $user['group_id']) {
    $tarunaSessions = q(
        "SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, r.gedung AS room_gedung, c.nama AS campus_nama
         FROM bookings b
         JOIN rooms r ON r.id = b.room_id
         JOIN campuses c ON c.id = r.campus_id
         WHERE b.group_id = ? AND b.tanggal = ? AND b.status IN ('disetujui','selesai')
         ORDER BY b.jam_mulai",
        [$user['group_id'], $today]
    )->fetchAll();
}

$dashQueryBase = http_build_query([
    'tanggal'        => $tanggal,
    'status_kelas'   => $statusKelas,
    'jenis_pengguna' => $jenisPengguna,
]);

$title = 'Dashboard Utama';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= e($salam) ?>, <?= e(explode(' ', $user['nama'])[0]) ?></h1>
    <p><?= e(tgl_id($today)) ?> · <?= e(ROLE_LABEL[$user['role']]) ?><?= $user['jabatan'] ? ' · ' . e($user['jabatan']) : '' ?></p>
  </div>
  <div class="actions">
    <?php if ($user['role'] === 'pemesan'): ?>
      <a class="btn btn-primary" href="booking_new.php?tanggal=<?= e($tanggal === $today ? $tomorrow : $tanggal) ?><?= $campusId ? '&campus_id=' . $campusId : '' ?>">+ Ajukan Pemesanan</a>
      <a class="btn" href="bookings.php">Pemesanan Saya</a>
    <?php elseif ($user['role'] === 'verifikator'): ?>
      <a class="btn btn-primary" href="queue.php">Antrean Verifikasi (<?= (int)$kpi['menunggu_total'] ?>)</a>
      <a class="btn" href="rooms.php">Kelola Ruang</a>
    <?php else: ?>
      <a class="btn btn-amber" href="schedule.php">Jadwal Kelas Aktif</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($user['role'] === 'pemesan' && $recentRejected): ?>
  <div class="alert alert-warn">
    <strong>Pemberitahuan pengajuan ditolak:</strong>
    <?php foreach ($recentRejected as $rej): ?>
      <div class="small">
        <a href="booking_detail.php?id=<?= (int)$rej['id'] ?>" class="mono"><?= e($rej['kode']) ?></a> — <?= e($rej['catatan_verifikator']) ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($user['role'] === 'taruna'): ?>
  <div class="card mb">
    <div class="card-head">
      <h2>Kelas kelompok Anda hari ini <?= $user['group_nama'] ? '(' . e($user['group_nama']) . ')' : '' ?></h2>
      <a class="btn btn-sm" href="schedule.php">Buka Jadwal Kelas Aktif</a>
    </div>
    <?php if (!$tarunaSessions): ?>
      <div class="empty" style="padding:1rem">Tidak ada sesi terjadwal untuk kelompok Anda hari ini.</div>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tbody>
        <?php foreach ($tarunaSessions as $b):
            $running = $b['status'] === 'disetujui' && $b['jam_mulai'] <= $nowT && $b['jam_selesai'] > $nowT;
        ?>
          <tr>
            <td class="nowrap"><strong><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($b['jam_selesai_aktual'] ?? $b['jam_selesai'])) ?></strong></td>
            <td><?= e($b['room_kode']) ?> · <?= e($b['room_nama']) ?>
              <small><?= e($b['campus_nama']) ?><?= !empty($b['room_gedung']) ? ' · ' . e($b['room_gedung']) : '' ?></small></td>
            <td><?= e($b['keperluan']) ?></td>
            <td><?= status_badge($b) ?></td>
            <td class="right nowrap">
              <?php if ($running): ?>
                <button class="btn btn-sm btn-amber" type="button" data-dialog="releaseDialog"
                        data-booking="<?= (int)$b['id'] ?>"
                        data-label="<?= e($b['room_kode'] . ' · jadwal sampai ' . jam($b['jam_selesai'])) ?>">
                  Tandai Kelas Selesai
                </button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- 1. FILTER CEPAT -->
<div class="card mb">
  <div class="card-head" style="margin-bottom:.7rem">
    <h2>Filter Cepat Perencanaan Kelas</h2>
    <div class="tabs" style="margin:0">
      <a class="tab <?= $campusId === 0 ? 'active' : '' ?>" href="?campus_id=0&<?= e($dashQueryBase) ?>">Semua Lokasi</a>
      <?php foreach ($campuses as $c): ?>
        <a class="tab <?= $campusId === (int)$c['id'] ? 'active' : '' ?>"
           href="?campus_id=<?= (int)$c['id'] ?>&<?= e($dashQueryBase) ?>"><?= e($c['nama']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <form method="get" class="filters dash-filters">
    <div class="field">
      <label for="campus_id">Lokasi Kampus</label>
      <select id="campus_id" name="campus_id">
        <option value="0" <?= $campusId === 0 ? 'selected' : '' ?>>Semua Lokasi</option>
        <?php foreach ($campuses as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $campusId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="tanggal">Tanggal</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>">
    </div>

    <div class="field">
      <label for="status_kelas">Status Kelas</label>
      <select id="status_kelas" name="status_kelas">
        <?php foreach ($statusOptions as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $statusKelas === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field" style="min-width:220px">
      <label for="jenis_pengguna">Jenis Pengguna / Prodi / Diklat</label>
      <select id="jenis_pengguna" name="jenis_pengguna">
        <option value="">Semua Pengguna / Prodi / Diklat</option>
        <optgroup label="Jenis Pengguna / Pemesan">
          <option value="role:prodi" <?= $jenisPengguna === 'role:prodi' ? 'selected' : '' ?>>Pengurus Program Studi (Prodi)</option>
          <option value="role:diklat" <?= $jenisPengguna === 'role:diklat' ? 'selected' : '' ?>>Pengurus / Unit Diklat</option>
          <option value="role:dosen" <?= $jenisPengguna === 'role:dosen' ? 'selected' : '' ?>>Dosen Pengampu</option>
        </optgroup>
        <?php if ($prodiList): ?>
          <optgroup label="Program Studi / Diklat">
            <?php foreach ($prodiList as $p): $val = 'prodi:' . $p; ?>
              <option value="<?= e($val) ?>" <?= $jenisPengguna === $val ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
      </select>
    </div>

    <div class="actions">
      <button class="btn btn-primary" type="submit" data-allow-multi>Terapkan</button>
      <a class="btn" href="?campus_id=<?= $campusId ?>&tanggal=<?= e($today) ?>&status_kelas=<?= e($statusKelas) ?>&jenis_pengguna=<?= urlencode($jenisPengguna) ?>">Hari ini</a>
      <a class="btn" href="?campus_id=<?= $campusId ?>&tanggal=<?= e($tomorrow) ?>&status_kelas=<?= e($statusKelas) ?>&jenis_pengguna=<?= urlencode($jenisPengguna) ?>">Besok (H-1)</a>
      <a class="btn" href="dashboard.php">Reset</a>
    </div>
  </form>
</div>

<!-- 2. RINGKASAN KPI HARIAN -->
<div class="kpi-grid">
  <div class="stat">
    <span>Total Ruang Kelas</span>
    <strong><?= (int)$kpi['total_ruang'] ?></strong>
    <small><?= $kpi['ruang_nonaktif'] > 0 ? (int)$kpi['ruang_nonaktif'] . ' ruang nonaktif' : 'Semua ruang aktif' ?></small>
  </div>
  <div class="stat green">
    <span><?= $isToday ? 'Kelas Tersedia Saat Ini' : 'Ruang Memiliki Slot Kosong' ?></span>
    <strong><?= (int)$kpi['tersedia_sekarang'] ?></strong>
    <small>Dari <?= (int)$kpi['total_ruang'] ?> ruang aktif</small>
  </div>
  <div class="stat">
    <span><?= $isToday ? 'Kelas Sedang Digunakan' : 'Ruang Terjadwal Disetujui' ?></span>
    <strong><?= (int)$kpi['sedang_digunakan'] ?></strong>
    <small><?= $isToday ? 'Berlangsung pukul ' . e(date('H:i')) . ' WIB' : e(tgl_id($tanggal, false)) ?></small>
  </div>
  <div class="stat amber">
    <span>Menunggu Verifikasi</span>
    <strong><?= (int)$kpi['menunggu_verifikasi'] ?></strong>
    <small>Pada tanggal ini (total antrean: <?= (int)$kpi['menunggu_total'] ?>)</small>
  </div>
  <div class="stat violet">
    <span>Okupansi Harian</span>
    <strong><?= e(number_format((float)$kpi['okupansi_persen'], 1, ',', '.')) ?>%</strong>
    <div class="meter" style="margin:.35rem 0 .2rem"><i style="width:<?= min(100, (float)$kpi['okupansi_persen']) ?>%"></i></div>
    <small><?= e((string)$kpi['jam_terpakai']) ?> / <?= e((string)$kpi['jam_kapasitas']) ?> jam ruang</small>
  </div>
</div>

<!-- 3. TIMELINE / MATRIKS PEMAKAIAN KELAS HARIAN -->
<div class="card">
  <div class="card-head">
    <div>
      <h2>Timeline Pemakaian Kelas Harian (<?= e(JAM_BUKA) ?>–<?= e(JAM_TUTUP) ?> WIB)</h2>
      <p class="muted small" style="margin:0">
        <?= e(tgl_id($tanggal)) ?>
        <?php if ($user['role'] === 'pemesan'): ?>
          · Klik <strong>slot waktu kosong</strong> pada ruang manapun untuk langsung memulai pemesanan.
        <?php endif; ?>
      </p>
    </div>
    <a class="btn btn-sm" href="availability.php?campus_id=<?= $campusId ?: ($campuses[0]['id'] ?? 0) ?>&tanggal=<?= e($tanggal) ?>">Tampilan Penuh Ketersediaan</a>
  </div>

  <?php if (!$matrixRooms): ?>
    <div class="empty">Tidak ada ruang yang cocok dengan filter yang dipilih.</div>
  <?php else: ?>
    <?php foreach ($roomsByCampus as $campusName => $items): ?>
      <div class="campus-section">
        <div class="campus-section-head">
          <h3><?= e($campusName) ?></h3>
          <span class="muted small"><?= count($items) ?> ruang ditampilkan</span>
        </div>
        <div class="tl-scroll">
          <div class="tl" style="--hours: <?= $hoursCount ?>">
            <div class="tl-row tl-head">
              <div class="tl-label">Ruang &amp; Gedung</div>
              <div class="tl-track">
                <?php for ($h = 0; $h <= $hoursCount; $h++): ?>
                  <span style="left: <?= round($h / $hoursCount * 100, 3) ?>%"><?= sprintf('%02d:00', intdiv($openMin, 60) + $h) ?></span>
                <?php endfor; ?>
              </div>
            </div>
            <?php foreach ($items as $meta):
                $r = $meta['room'];
                $liveBusy = $meta['live_busy'];
                $list = $meta['bookings'];
                $freeSlots = $meta['free_slots'];
            ?>
              <div class="tl-row">
                <div class="tl-label">
                  <strong><?= e($r['kode']) ?> · <?= e($r['nama']) ?></strong>
                  <small><?= e($r['gedung'] ?: '-') ?> · <?= (int)$r['kapasitas'] ?> org</small>
                  <?php if ($r['fasilitas']): ?><small><?= e($r['fasilitas']) ?></small><?php endif; ?>
                  <?php if ($isToday): ?>
                    <span class="chip <?= $liveBusy ? 'busy' : 'free' ?>">
                      <?= $liveBusy ? 'Digunakan · ' . e($liveBusy['group_nama']) : 'Tersedia / Kosong' ?>
                    </span>
                  <?php elseif ($meta['has_pending'] && !$meta['has_approved']): ?>
                    <span class="badge badge-menunggu">Ada pengajuan menunggu</span>
                  <?php elseif (count($freeSlots) > 0): ?>
                    <span class="chip free">Tersedia slot kosong</span>
                  <?php endif; ?>
                </div>
                <div class="tl-track">
                  <?php foreach ($freeSlots as $slot):
                      $sLeft  = round(($slot['start_min'] - $openMin) / $totalSpan * 100, 3);
                      $sWidth = round(($slot['end_min'] - $slot['start_min']) / $totalSpan * 100, 3);
                      $slotTitle = 'Kosong ' . $slot['jam_mulai'] . '–' . $slot['jam_akhir']
                          . ($user['role'] === 'pemesan' ? ' (Klik untuk pesan mulai ' . $slot['jam_mulai'] . ')' : '');
                  ?>
                    <?php if ($user['role'] === 'pemesan'):
                        $bookUrl = 'booking_new.php?' . http_build_query([
                            'campus_id' => (int)$r['campus_id'],
                            'room_id'   => (int)$r['id'],
                            'tanggal'   => $tanggal,
                            'jam_mulai' => $slot['jam_mulai'],
                            'durasi'    => $slot['durasi'],
                        ]);
                    ?>
                      <a class="tl-slot" href="<?= e($bookUrl) ?>"
                         style="left: <?= $sLeft ?>%; width: <?= $sWidth ?>%"
                         title="<?= e($slotTitle) ?>"
                         aria-label="<?= e($slotTitle) ?>">
                        <span>+</span>
                      </a>
                    <?php else: ?>
                      <div class="tl-slot readonly"
                           style="left: <?= $sLeft ?>%; width: <?= $sWidth ?>%"
                           title="<?= e($slotTitle) ?>"></div>
                    <?php endif; ?>
                  <?php endforeach; ?>

                  <?php foreach ($list as $b):
                      if ($statusKelas === 'digunakan' && $b['status'] !== 'disetujui') { continue; }
                      if ($statusKelas === 'menunggu' && $b['status'] !== 'menunggu') { continue; }
                      if ($statusKelas === 'selesai' && $b['status'] !== 'selesai') { continue; }
                      $sMin = max(to_min($b['jam_mulai']), $openMin);
                      $eRaw = $b['jam_selesai_aktual'] ?? $b['jam_selesai'];
                      $eMin = min(to_min($eRaw), $closeMin);
                      if ($eMin <= $sMin) { continue; }
                      $cls = $b['status'];
                      if ($cls === 'disetujui' && $isToday && to_min($b['jam_mulai']) <= $nowMin && to_min($b['jam_selesai']) > $nowMin) {
                          $cls = 'berlangsung';
                      }
                      $barTitle = $b['group_nama'] . ' · ' . jam($b['jam_mulai']) . '–' . jam($eRaw)
                                . ($b['status'] === 'menunggu' ? ' (Menunggu Verifikasi)' : '')
                                . ($b['status'] === 'selesai' ? ' (Selesai Lebih Awal)' : '')
                                . ' — ' . $b['keperluan'];
                      $canOpen = ($user['role'] === 'verifikator') || ($user['role'] === 'pemesan' && (int)$b['user_id'] === (int)$user['id']);
                  ?>
                    <?php if ($canOpen): ?>
                      <a class="tl-bar <?= e($cls) ?>" href="booking_detail.php?id=<?= (int)$b['id'] ?>"
                         style="left: <?= round(($sMin - $openMin) / $totalSpan * 100, 3) ?>%; width: <?= round(($eMin - $sMin) / $totalSpan * 100, 3) ?>%"
                         title="<?= e($barTitle) ?>">
                        <b><?= e($b['group_nama']) ?></b>
                        <span><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($eRaw)) ?></span>
                      </a>
                    <?php else: ?>
                      <div class="tl-bar <?= e($cls) ?>"
                           style="left: <?= round(($sMin - $openMin) / $totalSpan * 100, 3) ?>%; width: <?= round(($eMin - $sMin) / $totalSpan * 100, 3) ?>%"
                           title="<?= e($barTitle) ?>">
                        <b><?= e($b['group_nama']) ?></b>
                        <span><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($eRaw)) ?></span>
                      </div>
                    <?php endif; ?>
                  <?php endforeach; ?>

                  <?php if ($showNow): ?>
                    <div class="tl-now" style="left: <?= round(($nowMin - $openMin) / $totalSpan * 100, 3) ?>%" title="Sekarang <?= e(date('H:i')) ?> WIB"></div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="legend">
      <span><i style="background:#eef6f1;border:1px dashed #93c9ad"></i>Slot Kosong<?= $user['role'] === 'pemesan' ? ' (Klik untuk pesan)' : '' ?></span>
      <span><i style="background:var(--green-600)"></i>Sedang Digunakan</span>
      <span><i style="background:var(--blue-600)"></i>Disetujui (Terjadwal)</span>
      <span><i style="background:repeating-linear-gradient(135deg,#f7d27a,#f7d27a 4px,#fbe4a7 4px,#fbe4a7 8px)"></i>Menunggu Verifikasi</span>
      <span><i style="background:var(--violet-600)"></i>Selesai Lebih Awal (Sisa slot terbuka)</span>
      <?php if ($showNow): ?><span><i style="background:var(--red-600);width:3px"></i>Waktu Sekarang</span><?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<!-- 4. LAPORAN / LOG PEMAKAIAN HARIAN -->
<div class="card">
  <div class="card-head">
    <div>
      <h2>Laporan &amp; Log Pemakaian Harian</h2>
      <p class="muted small" style="margin:0">Menampilkan <?= count($logs) ?> catatan pemakaian untuk <?= e(tgl_id($tanggal)) ?>.</p>
    </div>
    <button type="button" class="btn btn-sm" onclick="window.print()">Cetak Laporan</button>
  </div>

  <?php if (!$logs): ?>
    <div class="empty">
      <?= $statusKelas === 'tersedia'
          ? 'Filter status "Tersedia" menampilkan ruang dengan slot kosong pada matriks jadwal di atas.'
          : 'Tidak ada catatan pemakaian / pengajuan kelas yang sesuai filter pada tanggal ini.' ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kampus</th>
            <th>Ruang</th>
            <th>Tanggal</th>
            <th>Jam Terjadwal vs Aktual</th>
            <th>Pemesan (Prodi / Diklat / Dosen)</th>
            <th>Status Verifikasi</th>
            <th>Lampiran</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $b):
            $canDownload = ($user['role'] === 'verifikator') || ($user['role'] === 'pemesan' && (int)$b['user_id'] === (int)$user['id']);
            $hasFile = !empty($b['lampiran']);
            $ext = $hasFile ? strtolower(pathinfo((string)$b['lampiran'], PATHINFO_EXTENSION)) : '';
        ?>
          <tr>
            <td><?= e($b['campus_nama']) ?></td>
            <td>
              <strong><?= e($b['room_kode']) ?></strong> · <?= e($b['room_nama']) ?>
              <small><?= e($b['room_gedung'] ?: '-') ?></small>
            </td>
            <td class="nowrap">
              <?= e(tgl_id($b['tanggal'], false)) ?>
              <small class="mono"><?= e($b['kode']) ?></small>
            </td>
            <td class="nowrap">
              <div>Terjadwal: <strong><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($b['jam_selesai'])) ?></strong></div>
              <?php if ($b['jam_selesai_aktual']): ?>
                <small class="txt-violet">Aktual selesai: <strong><?= e(jam($b['jam_selesai_aktual'])) ?></strong> (lebih awal)</small>
              <?php elseif (display_status($b) === 'terlaksana'): ?>
                <small>Aktual: <?= e(jam($b['jam_selesai'])) ?> (sesuai jadwal)</small>
              <?php elseif (display_status($b) === 'berlangsung'): ?>
                <small style="color:var(--green-600)">Sedang berlangsung</small>
              <?php else: ?>
                <small class="muted">Aktual: —</small>
              <?php endif; ?>
            </td>
            <td>
              <strong><?= e($b['pemesan_nama']) ?></strong>
              <small><?= e($b['pemesan_jabatan'] ?: '-') ?> · Kelompok <?= e($b['group_nama']) ?></small>
              <small><?= e($b['keperluan']) ?></small>
            </td>
            <td>
              <?= status_badge($b) ?>
              <?php if ($b['verifikator_nama']): ?>
                <small>Oleh <?= e($b['verifikator_nama']) ?></small>
              <?php endif; ?>
              <?php if ($b['status'] === 'ditolak' && $b['catatan_verifikator']): ?>
                <small style="color:var(--red-600)"><?= e($b['catatan_verifikator']) ?></small>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($b['jenis_lampiran'])): ?>
                <div class="small"><strong><?= e($b['jenis_lampiran']) ?></strong></div>
              <?php endif; ?>
              <?php if ($hasFile && $canDownload): ?>
                <div class="actions" style="margin-top:.25rem">
                  <button type="button" class="btn btn-sm"
                          data-preview-url="download.php?id=<?= (int)$b['id'] ?>"
                          data-preview-title="<?= e(($b['lampiran_asli'] ?: 'Lampiran') . ' — ' . $b['kode']) ?>"
                          data-preview-ext="<?= e($ext) ?>">
                    Pratinjau
                  </button>
                  <a class="btn btn-sm" href="download.php?id=<?= (int)$b['id'] ?>" target="_blank" rel="noopener">Buka</a>
                </div>
                <small class="muted"><?= e($b['lampiran_asli'] ?: 'Berkas lampiran') ?></small>
              <?php elseif ($hasFile): ?>
                <small class="muted"><?= e($b['lampiran_asli'] ?: 'Lampiran tersedia') ?> (akses pemilik/petugas)</small>
              <?php else: ?>
                <span class="muted small">Tidak ada lampiran</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php if ($user['role'] === 'taruna'): ?>
<dialog id="releaseDialog">
  <form method="post" action="schedule.php">
    <?= csrf_field() ?>
    <input type="hidden" name="booking_id" value="">
    <h2>Tandai kelas selesai sekarang?</h2>
    <p class="muted">Status ruang <strong data-fill="label"></strong> akan berubah menjadi <strong>Tersedia / Kosong</strong> pada pukul
      <strong><?= e(date('H:i')) ?> WIB</strong>. Sisa slot waktu hari ini otomatis terbuka untuk kelompok belajar lain.</p>
    <div class="field">
      <label for="dash_catatan">Catatan <span class="opt">(opsional)</span></label>
      <input type="text" id="dash_catatan" name="catatan" maxlength="255" placeholder="Contoh: Materi selesai lebih cepat">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-amber">Ya, Tandai Kelas Selesai</button>
      <button type="button" class="btn" data-close>Batal</button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<dialog id="attachmentPreviewDialog" class="preview-dialog">
  <div class="card-head" style="margin-bottom:.75rem">
    <h2 id="previewDialogTitle" style="margin:0;font-size:1rem">Pratinjau Lampiran</h2>
    <div class="actions">
      <a id="previewDialogOpen" class="btn btn-sm" href="#" target="_blank" rel="noopener">Buka di tab baru</a>
      <button type="button" class="btn btn-sm" data-close>Tutup</button>
    </div>
  </div>
  <div id="previewDialogBody" class="preview-body"></div>
</dialog>
<?php require __DIR__ . '/inc/footer.php'; ?>
