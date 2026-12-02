<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('pemesan', 'verifikator');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$b  = get_booking($id);

if (!$b || ($user['role'] === 'pemesan' && (int)$b['user_id'] !== (int)$user['id'])) {
    http_response_code(404);
    $title = 'Tidak ditemukan';
    require __DIR__ . '/inc/header.php';
    echo '<div class="card"><h2>Pemesanan tidak ditemukan</h2><a class="btn" href="'
       . ($user['role'] === 'verifikator' ? 'queue.php' : 'bookings.php') . '">Kembali</a></div>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

$back = $user['role'] === 'verifikator' ? 'queue.php' : 'bookings.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $note   = trim((string)($_POST['catatan'] ?? ''));
    if (mb_strlen($note) > 500) {
        $note = mb_substr($note, 0, 500);
    }
    $self = 'booking_detail.php?id=' . $id;

    /* --- Pemesan membatalkan --- */
    if ($action === 'cancel' && $user['role'] === 'pemesan') {
        $started = ($b['tanggal'] . ' ' . $b['jam_mulai']) <= date('Y-m-d H:i:s');
        if (!in_array($b['status'], ['menunggu', 'disetujui'], true) || ($b['status'] === 'disetujui' && $started)) {
            flash('error', 'Pemesanan ini tidak dapat dibatalkan lagi.');
            redirect($self);
        }
        $n = q("UPDATE bookings SET status = 'dibatalkan' WHERE id = ? AND status IN ('menunggu','disetujui')", [$id])->rowCount();
        if ($n) {
            log_booking($id, (int)$user['id'], 'dibatalkan', $note ?: 'Dibatalkan oleh pemesan');
            flash('success', 'Pemesanan dibatalkan. Ruang kembali tersedia.');
        }
        redirect($self);
    }

    /* --- Petugas menyetujui / menolak --- */
    if (in_array($action, ['approve', 'reject'], true) && $user['role'] === 'verifikator') {
        if ($b['status'] !== 'menunggu') {
            flash('error', 'Pengajuan ini sudah diproses sebelumnya.');
            redirect($self);
        }

        if ($action === 'reject') {
            if ($note === '') {
                flash('error', 'Catatan penolakan wajib diisi agar pemesan tahu alasannya.');
                redirect($self);
            }
            $n = q("UPDATE bookings SET status = 'ditolak', catatan_verifikator = ?, verified_by = ?, verified_at = NOW()
                    WHERE id = ? AND status = 'menunggu'", [$note, $user['id'], $id])->rowCount();
            if ($n) {
                log_booking($id, (int)$user['id'], 'ditolak', $note);
                flash('success', 'Pengajuan ditolak.');
            }
            redirect($self);
        }

        // approve: periksa ulang bentrok di dalam transaksi dengan mengunci baris ruang
        if (($b['tanggal'] . ' ' . $b['jam_selesai']) <= date('Y-m-d H:i:s')) {
            flash('error', 'Jadwal ini sudah lewat dan tidak dapat disetujui. Silakan tolak dengan catatan.');
            redirect($self);
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q('SELECT id FROM rooms WHERE id = ? FOR UPDATE', [$b['room_id']]);
            $conf = find_conflicts((int)$b['room_id'], $b['tanggal'], $b['jam_mulai'], $b['jam_selesai'], (int)$b['group_id'], $id);
            if ($conf) {
                $pdo->rollBack();
                flash('error', 'Tidak dapat disetujui, terjadi bentrok: ' . conflict_text($conf[0])
                    . (count($conf) > 1 ? ' (+' . (count($conf) - 1) . ' lainnya)' : ''));
                redirect($self);
            }
            q("UPDATE bookings SET status = 'disetujui', catatan_verifikator = ?, verified_by = ?, verified_at = NOW()
               WHERE id = ? AND status = 'menunggu'", [$note ?: null, $user['id'], $id]);
            log_booking($id, (int)$user['id'], 'disetujui', $note ?: null);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
        flash('success', 'Pengajuan disetujui.');
        redirect($self);
    }

    flash('error', 'Aksi tidak dikenali.');
    redirect($self);
}

$logs = q("SELECT l.*, u.nama FROM booking_logs l LEFT JOIN users u ON u.id = l.user_id
           WHERE l.booking_id = ? ORDER BY l.id", [$id])->fetchAll();

$LOG_LABEL = [
    'diajukan' => 'Pengajuan dibuat', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak',
    'dibatalkan' => 'Dibatalkan', 'selesai' => 'Kelas selesai lebih awal (Tersedia / Kosong)',
];

$conflictsApproved = $conflictsPending = [];
if ($user['role'] === 'verifikator' && $b['status'] === 'menunggu') {
    $conflictsApproved = find_conflicts((int)$b['room_id'], $b['tanggal'], $b['jam_mulai'], $b['jam_selesai'], (int)$b['group_id'], $id);
    $conflictsPending  = find_conflicts((int)$b['room_id'], $b['tanggal'], $b['jam_mulai'], $b['jam_selesai'], null, $id, ['menunggu']);
}
$capacityShort = (int)$b['kapasitas'] < (int)$b['group_jumlah'];
$started = ($b['tanggal'] . ' ' . $b['jam_mulai']) <= date('Y-m-d H:i:s');
$canCancel = $user['role'] === 'pemesan'
    && ($b['status'] === 'menunggu' || ($b['status'] === 'disetujui' && !$started));

$title = 'Detail ' . $b['kode'];
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1>Pemesanan <span class="mono"><?= e($b['kode']) ?></span></h1>
    <p><?= status_badge($b) ?></p>
  </div>
  <a class="btn" href="<?= e($back) ?>">← Kembali</a>
</div>

<?php if ($conflictsApproved): ?>
  <div class="alert alert-error"><strong>Bentrok dengan jadwal yang sudah disetujui — pengajuan ini tidak dapat disetujui:</strong>
    <ul><?php foreach ($conflictsApproved as $c): ?><li><?= e(conflict_text($c)) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>
<?php if ($conflictsPending): ?>
  <div class="alert alert-warn"><strong>Ada pengajuan lain yang menunggu untuk ruang dan jam yang beririsan:</strong>
    <ul><?php foreach ($conflictsPending as $c): ?>
      <li><a href="booking_detail.php?id=<?= (int)$c['id'] ?>"><?= e($c['kode']) ?></a> · <?= e($c['group_nama']) ?> (<?= e(jam($c['jam_mulai'])) ?>–<?= e(jam($c['jam_selesai'])) ?>)</li>
    <?php endforeach; ?></ul>
    <span class="small">Menyetujui salah satunya akan membuat yang lain bentrok.</span>
  </div>
<?php endif; ?>
<?php if ($user['role'] === 'verifikator' && $b['status'] === 'menunggu' && $capacityShort): ?>
  <div class="alert alert-warn">Kapasitas ruang (<?= (int)$b['kapasitas'] ?>) lebih kecil dari jumlah anggota kelompok (<?= (int)$b['group_jumlah'] ?>).</div>
<?php endif; ?>

<div class="cols-2" style="grid-template-columns: 1.4fr 1fr; align-items:start">
  <div class="card">
    <h2>Rincian pemesanan</h2>
    <dl class="dl">
      <dt>Kampus</dt><dd><?= e($b['campus_nama']) ?></dd>
      <dt>Ruang</dt><dd><?= e($b['room_kode']) ?> · <?= e($b['room_nama']) ?>
        <span class="muted">(<?= e($b['room_gedung'] ?: '-') ?> · kapasitas <?= (int)$b['kapasitas'] ?> orang)</span></dd>
      <?php if (!empty($b['room_fasilitas'])): ?>
        <dt>Fasilitas ruang</dt><dd><?= e($b['room_fasilitas']) ?></dd>
      <?php endif; ?>
      <dt>Tanggal</dt><dd><?= e(tgl_id($b['tanggal'])) ?></dd>
      <dt>Jam terjadwal</dt><dd><?= e(jam($b['jam_mulai'])) ?>–<?= e(jam($b['jam_selesai'])) ?></dd>
      <?php if ($b['jam_selesai_aktual']): ?>
        <dt>Selesai aktual</dt><dd><strong><?= e(jam($b['jam_selesai_aktual'])) ?></strong>
          <span class="muted">— ditandai selesai lebih awal oleh <?= e($b['released_nama'] ?? '-') ?><?= $b['released_note'] ? ' (' . e($b['released_note']) . ')' : '' ?></span></dd>
      <?php endif; ?>
      <dt>Kelompok</dt><dd><?= e($b['group_nama']) ?> <span class="muted">(<?= (int)$b['group_jumlah'] ?> orang)</span></dd>
      <dt>Keperluan</dt><dd><?= e($b['keperluan']) ?></dd>
      <dt>Pemesan</dt><dd><?= e($b['pemesan_nama']) ?> <span class="muted">· <?= e($b['pemesan_jabatan']) ?></span></dd>
      <dt>Lampiran dokumen</dt>
      <dd>
        <?php if (!empty($b['jenis_lampiran'])): ?>
          <div><strong><?= e($b['jenis_lampiran']) ?></strong></div>
        <?php endif; ?>
        <?php if ($b['lampiran']): ?>
          <a href="download.php?id=<?= (int)$b['id'] ?>" target="_blank" rel="noopener"><?= e($b['lampiran_asli'] ?: 'Lihat lampiran') ?></a>
        <?php else: ?><span class="muted">Tidak ada lampiran</span><?php endif; ?>
      </dd>
      <?php if ($b['catatan_verifikator']): ?>
        <dt>Catatan petugas</dt><dd><?= nl2br(e($b['catatan_verifikator'])) ?></dd>
      <?php endif; ?>
    </dl>

    <?php if ($canCancel): ?>
      <form method="post" class="mt" data-confirm="Batalkan pemesanan ini?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="action" value="cancel">
        <button class="btn btn-danger" type="submit">Batalkan pemesanan</button>
      </form>
    <?php endif; ?>
  </div>

  <div>
    <?php if ($user['role'] === 'verifikator' && $b['status'] === 'menunggu'): ?>
    <div class="card mb">
      <h2>Keputusan verifikasi</h2>
      <form method="post" id="verifyDecisionForm">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
        <div class="field">
          <label for="catatan">Catatan / Alasan <span class="opt">(wajib diisi jika menolak)</span></label>
          <textarea id="catatan" name="catatan" maxlength="500" placeholder="Contoh: Ruang dipakai kegiatan lain, silakan pilih Ruang 102."></textarea>
          <span class="txt-danger small hidden" id="rejectNoteErr">Alasan penolakan wajib diisi sebelum menolak pengajuan.</span>
        </div>
        <div class="form-actions">
          <button class="btn btn-success" type="submit" name="action" value="approve" data-allow-multi <?= $conflictsApproved ? 'disabled' : '' ?>>Setujui</button>
          <button class="btn btn-danger" type="submit" name="action" value="reject" data-allow-multi>Tolak</button>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <div class="card">
      <h2>Riwayat</h2>
      <ul class="timeline-log">
        <?php foreach ($logs as $l): ?>
          <li>
            <strong><?= e($LOG_LABEL[$l['aksi']] ?? $l['aksi']) ?></strong>
            <small>· <?= e($l['nama'] ?? 'Sistem') ?> · <?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></small>
            <?php if ($l['catatan']): ?><div class="muted small"><?= e($l['catatan']) ?></div><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
