<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('pemesan');

$campuses = q("SELECT c.id, c.kode, c.nama, c.alamat,
                      (SELECT COUNT(*) FROM rooms r WHERE r.campus_id = c.id AND r.status = 'aktif') AS jml_aktif
               FROM campuses c
               ORDER BY FIELD(c.kode, 'PRT', 'MGD'), c.nama")->fetchAll();
$groups   = q('SELECT id, nama, prodi, jumlah FROM study_groups WHERE aktif = 1 ORDER BY nama')->fetchAll();

$defaultDate = date('Y-m-d', strtotime('+1 day'));
$reqDate     = (string)($_GET['tanggal'] ?? '');
$reqStart    = (string)($_GET['jam_mulai'] ?? '');
$reqDur      = (int)($_GET['durasi'] ?? 0);
$initStart   = valid_time($reqStart) && $reqStart >= JAM_BUKA && $reqStart < JAM_TUTUP ? $reqStart : '08:00';
$initDur     = in_array($reqDur, BOOKING_DURATIONS, true) ? (string)$reqDur : '120';
$initEnd     = add_minutes_time($initStart, (int)$initDur);
if ($initEnd > JAM_TUTUP) {
    $initDur = '60';
    $initEnd = add_minutes_time($initStart, 60);
    if ($initEnd > JAM_TUTUP) {
        $initDur = '30';
        $initEnd = add_minutes_time($initStart, 30);
    }
}

$in = [
    'campus_id'         => (int)($_GET['campus_id'] ?? ($campuses[0]['id'] ?? 0)),
    'group_id'          => 0,
    'room_id'           => (int)($_GET['room_id'] ?? 0),
    'tanggal'           => valid_date($reqDate) ? $reqDate : $defaultDate,
    'jam_mulai'         => $initStart,
    'durasi'            => $initDur,
    'jam_selesai'       => $initEnd,
    'keperluan'         => '',
    'jenis_lampiran'    => LAMPIRAN_JENIS[0],
    'demo_h0'           => DEMO_MODE && !empty($_GET['demo_h0']),
    'simulasi_lampiran' => false,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['campus_id', 'group_id', 'room_id'] as $k) {
        $in[$k] = (int)($_POST[$k] ?? 0);
    }
    foreach (['tanggal', 'jam_mulai', 'durasi', 'jam_selesai'] as $k) {
        $in[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $in['keperluan']         = trim((string)($_POST['keperluan'] ?? ''));
    $in['jenis_lampiran']    = trim((string)($_POST['jenis_lampiran'] ?? ''));
    $in['demo_h0']           = DEMO_MODE && !empty($_POST['demo_h0']);
    $in['simulasi_lampiran'] = DEMO_MODE && !empty($_POST['simulasi_lampiran']);

    if (in_array((int)$in['durasi'], BOOKING_DURATIONS, true) && valid_time($in['jam_mulai'])) {
        $in['jam_selesai'] = add_minutes_time($in['jam_mulai'], (int)$in['durasi']);
    } elseif ($in['durasi'] !== 'custom') {
        $in['durasi'] = 'custom';
    }

    $room  = $in['room_id'] ? q('SELECT * FROM rooms WHERE id = ?', [$in['room_id']])->fetch() : null;
    $group = $in['group_id'] ? q('SELECT * FROM study_groups WHERE id = ? AND aktif = 1', [$in['group_id']])->fetch() : null;

    $campusOk = false;
    foreach ($campuses as $c) {
        if ((int)$c['id'] === $in['campus_id']) {
            $campusOk = true;
            break;
        }
    }
    if (!$campusOk) {
        $errors[] = 'Pilih lokasi kampus (Kampus Perintis atau Kampus Margadana).';
    }
    if (!$group) {
        $errors[] = 'Pilih kelompok belajar.';
    }

    $today    = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    if (!valid_date($in['tanggal'])) {
        $errors[] = 'Tanggal tidak valid.';
    } elseif ($in['tanggal'] < $today) {
        $errors[] = 'Tanggal pemesanan sudah lewat dan melewati batas waktu H-1.';
    } elseif (!$in['demo_h0'] && $in['tanggal'] < $tomorrow) {
        $errors[] = 'Batas waktu pemesanan adalah minimal H-1 (1 hari sebelum tanggal pembelajaran). '
                  . 'Tanggal hari ini (H-0) tidak dapat diajukan pada mode normal.';
    }

    if (!valid_time($in['jam_mulai']) || !valid_time($in['jam_selesai'])) {
        $errors[] = 'Jam mulai dan jam selesai tidak valid.';
    } elseif ($in['jam_mulai'] >= $in['jam_selesai']) {
        $errors[] = 'Jam selesai harus setelah jam mulai.';
    } elseif ($in['jam_mulai'] < JAM_BUKA || $in['jam_selesai'] > JAM_TUTUP) {
        $errors[] = 'Jam pemesanan harus berada dalam rentang operasional ' . JAM_BUKA . '–' . JAM_TUTUP . '.';
    } elseif ($in['tanggal'] === $today && $in['jam_selesai'] <= date('H:i')) {
        $errors[] = 'Jam selesai sudah lewat. Pilih waktu yang masih berlangsung atau akan datang.';
    }

    if ($in['keperluan'] === '') {
        $errors[] = 'Keperluan / mata kuliah wajib diisi.';
    } elseif (mb_strlen($in['keperluan']) > 255) {
        $errors[] = 'Keperluan maksimal 255 karakter.';
    }
    if (!in_array($in['jenis_lampiran'], LAMPIRAN_JENIS, true)) {
        $errors[] = 'Pilih jenis dokumen lampiran yang valid.';
    }

    if (!$room || $room['status'] !== 'aktif') {
        $errors[] = 'Pilih ruang kelas yang tersedia.';
    } elseif ((int)$room['campus_id'] !== $in['campus_id']) {
        $errors[] = 'Ruang yang dipilih tidak berada di lokasi kampus tersebut.';
    }
    if ($room && $group && (int)$room['kapasitas'] < (int)$group['jumlah']) {
        $errors[] = sprintf(
            'Kapasitas %s (%d) lebih kecil dari jumlah anggota %s (%d).',
            $room['kode'],
            $room['kapasitas'],
            $group['nama'],
            $group['jumlah']
        );
    }

    if (!$errors) {
        foreach (find_conflicts((int)$room['id'], $in['tanggal'], $in['jam_mulai'], $in['jam_selesai'], (int)$group['id'], null, BOOKING_ACTIVE_STATUSES) as $c) {
            $errors[] = 'Bentrok (double booking): ' . conflict_text($c);
        }
    }

    $file = [null, null];
    $hasRealUpload = !empty($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE;
    if (!$errors) {
        if ($hasRealUpload) {
            [$stored, $orig, $upErr] = handle_upload('lampiran');
            if ($upErr) {
                $errors[] = $upErr;
            } else {
                $file = [$stored, $orig];
            }
        } elseif ($in['simulasi_lampiran']) {
            [$stored, $orig, $simErr] = create_simulated_pdf($in['jenis_lampiran']);
            if ($simErr) {
                $errors[] = $simErr;
            } else {
                $file = [$stored, $orig];
            }
        } else {
            $errors[] = 'Lampiran wajib disertakan (Jadwal Pembelajaran atau Surat Persetujuan Ketua Prodi / Kepala Pokja Unit Diklat).';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Kunci baris ruang untuk mencegah race condition / double booking bersamaan.
            q('SELECT id FROM rooms WHERE id = ? FOR UPDATE', [$room['id']]);
            $raceConflicts = find_conflicts((int)$room['id'], $in['tanggal'], $in['jam_mulai'], $in['jam_selesai'], (int)$group['id'], null, BOOKING_ACTIVE_STATUSES);
            if ($raceConflicts) {
                $pdo->rollBack();
                if ($file[0]) {
                    @unlink(UPLOAD_DIR . '/' . $file[0]);
                }
                foreach ($raceConflicts as $c) {
                    $errors[] = 'Bentrok (double booking): ' . conflict_text($c);
                }
            } else {
                q(
                    "INSERT INTO bookings (kode, user_id, room_id, group_id, tanggal, jam_mulai, jam_selesai,
                                           keperluan, jenis_lampiran, lampiran, lampiran_asli, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')",
                    [
                        new_booking_code(),
                        $user['id'],
                        $room['id'],
                        $group['id'],
                        $in['tanggal'],
                        norm_time($in['jam_mulai']),
                        norm_time($in['jam_selesai']),
                        $in['keperluan'],
                        $in['jenis_lampiran'],
                        $file[0],
                        $file[1],
                    ]
                );
                $id = (int)$pdo->lastInsertId();
                $logNote = $in['jenis_lampiran'] . ($in['simulasi_lampiran'] && !$hasRealUpload ? ' (Simulasi)' : '')
                         . ($in['demo_h0'] && $in['tanggal'] === $today ? ' · Mode Demo H-0' : '');
                log_booking($id, (int)$user['id'], 'diajukan', $logNote);
                $pdo->commit();
                flash('success', 'Pengajuan terkirim dengan status Menunggu Verifikasi oleh Petugas Sarpras / Manajer Kelas.');
                redirect('booking_detail.php?id=' . $id);
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($file[0]) {
                @unlink(UPLOAD_DIR . '/' . $file[0]);
            }
            throw $ex;
        }
    }
}

$title = 'Ajukan Pemesanan';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <div>
    <h1>Ajukan Pemesanan Kelas</h1>
    <p>Pilih lokasi kampus, waktu, dan ruang yang tersedia. Pengajuan normal wajib dilakukan maksimal H-1.</p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert-error"><strong>Pengajuan belum dapat dikirim:</strong>
    <ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" id="bookingForm"
      data-today="<?= e(date('Y-m-d')) ?>"
      data-tomorrow="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>"
      data-open="<?= e(JAM_BUKA) ?>"
      data-close="<?= e(JAM_TUTUP) ?>"
      novalidate>
  <?= csrf_field() ?>

  <div class="card">
    <h2>1. Lokasi Kampus &amp; Kelompok Belajar</h2>
    <div class="field mb">
      <span class="label">Lokasi Kampus <span class="req">*</span></span>
      <div class="campus-cards">
        <?php foreach ($campuses as $c): ?>
          <label class="campus-card">
            <input type="radio" name="campus_id" value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $in['campus_id'] ? 'checked' : '' ?> required>
            <span class="box">
              <strong><?= e($c['nama']) ?></strong>
              <small><?= (int)$c['jml_aktif'] ?> ruang aktif<?= $c['alamat'] ? ' · ' . e($c['alamat']) : '' ?></small>
            </span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="form-grid">
      <div class="field full">
        <label for="group_id">Kelompok Belajar / Taruna <span class="req">*</span></label>
        <select id="group_id" name="group_id" required>
          <option value="">— Pilih kelompok belajar —</option>
          <?php foreach ($groups as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= (int)$g['id'] === $in['group_id'] ? 'selected' : '' ?>>
              <?= e($g['nama']) ?> (<?= (int)$g['jumlah'] ?> orang<?= $g['prodi'] ? ' · ' . e($g['prodi']) : '' ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="card">
    <h2>2. Hari, Tanggal, Jam Mulai &amp; Durasi</h2>
    <div class="form-grid">
      <div class="field">
        <label for="tanggal">Tanggal Pembelajaran <span class="req">*</span></label>
        <input type="date" id="tanggal" name="tanggal" value="<?= e($in['tanggal']) ?>" required>
        <span class="hint">Aturan H-1: pemesanan maksimal 1 hari sebelum tanggal pembelajaran (minimal <?= e(tgl_id(date('Y-m-d', strtotime('+1 day')), false)) ?>).</span>
      </div>
      <div class="field">
        <label for="hari_display">Hari</label>
        <input type="text" id="hari_display" value="<?= e(valid_date($in['tanggal']) ? HARI_ID[(int)date('w', strtotime($in['tanggal']))] : '-') ?>" readonly tabindex="-1">
        <span class="hint">Terisi otomatis sesuai tanggal yang dipilih.</span>
      </div>

      <div class="field">
        <label for="jam_mulai">Jam Mulai <span class="req">*</span></label>
        <input type="time" id="jam_mulai" name="jam_mulai" min="<?= e(JAM_BUKA) ?>" max="<?= e(JAM_TUTUP) ?>" value="<?= e($in['jam_mulai']) ?>" required>
        <span class="hint">Jam operasional: <?= e(JAM_BUKA) ?>–<?= e(JAM_TUTUP) ?> WIB.</span>
      </div>
      <div class="field">
        <div class="form-grid" style="gap:.6rem">
          <div class="field">
            <label for="durasi">Durasi Waktu <span class="req">*</span></label>
            <select id="durasi" name="durasi">
              <?php foreach (BOOKING_DURATIONS as $dur): ?>
                <option value="<?= $dur ?>" <?= (string)$dur === $in['durasi'] ? 'selected' : '' ?>><?= $dur ?> menit</option>
              <?php endforeach; ?>
              <option value="custom" <?= $in['durasi'] === 'custom' ? 'selected' : '' ?>>Kustom (isi jam selesai)</option>
            </select>
          </div>
          <div class="field">
            <label for="jam_selesai">Jam Selesai <span class="opt" id="jamSelesaiMode">(otomatis)</span></label>
            <input type="time" id="jam_selesai" name="jam_selesai" min="<?= e(JAM_BUKA) ?>" max="<?= e(JAM_TUTUP) ?>"
                   value="<?= e($in['jam_selesai']) ?>" <?= $in['durasi'] !== 'custom' ? 'readonly' : '' ?> required>
          </div>
        </div>
        <span class="hint" id="timeSummaryHint">Durasi dan jam selesai dihitung otomatis.</span>
      </div>
    </div>

    <div id="h1Alert" class="alert hidden mt" role="alert"></div>

    <?php if (DEMO_MODE): ?>
      <label class="toggle-demo mt">
        <input type="checkbox" id="demo_h0" name="demo_h0" value="1" <?= $in['demo_h0'] ? 'checked' : '' ?>>
        <span>
          <strong>Mode Demo / Uji Coba: Izinkan pemesanan hari ini (H-0)</strong>
          <small>Aktifkan saat pengujian agar dapat memesan kelas pada hari yang sama untuk menguji status berlangsung &amp; rilis kelas lebih awal.</small>
        </span>
      </label>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-head">
      <h2>3. Pilih Ruang Kelas</h2>
      <span class="hint" id="roomInfo" aria-live="polite"></span>
    </div>
    <div id="groupConflictAlert" class="alert alert-error hidden mb" role="alert"></div>
    <div class="room-cards" id="roomCards" data-selected="<?= (int)$in['room_id'] ?: '' ?>"></div>
  </div>

  <div class="card">
    <h2>4. Keperluan &amp; Lampiran Wajib</h2>
    <div class="form-grid">
      <div class="field full">
        <label for="keperluan">Keperluan / Mata Kuliah <span class="req">*</span></label>
        <input type="text" id="keperluan" name="keperluan" maxlength="255" value="<?= e($in['keperluan']) ?>"
               placeholder="Contoh: Kuliah Manajemen Lalu Lintas" required>
      </div>

      <div class="field">
        <label for="jenis_lampiran">Jenis Dokumen Lampiran <span class="req">*</span></label>
        <select id="jenis_lampiran" name="jenis_lampiran" required>
          <?php foreach (LAMPIRAN_JENIS as $jl): ?>
            <option value="<?= e($jl) ?>" <?= $jl === $in['jenis_lampiran'] ? 'selected' : '' ?>><?= e($jl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="lampiran">Unggah Dokumen Lampiran <span class="req">*</span></label>
        <input type="file" id="lampiran" name="lampiran" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
        <span class="hint">Wajib format PDF, JPG, atau PNG (maksimal 2 MB).</span>
      </div>

      <?php if (DEMO_MODE): ?>
        <div class="field full">
          <label class="toggle-demo">
            <input type="checkbox" id="simulasi_lampiran" name="simulasi_lampiran" value="1" <?= $in['simulasi_lampiran'] ? 'checked' : '' ?>>
            <span>
              <strong>Gunakan file lampiran simulasi (Mode Uji Coba)</strong>
              <small>Centang jika belum menyiapkan berkas PDF/JPG/PNG untuk membuat dokumen simulasi dengan pratinjau nama file.</small>
            </span>
          </label>
        </div>
      <?php endif; ?>

      <div class="field full">
        <div id="filePreview" class="file-preview hidden" aria-live="polite"></div>
      </div>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary btn-lg" type="submit" id="submitBookingBtn">Kirim Pengajuan</button>
      <a class="btn btn-lg" href="bookings.php">Batal</a>
    </div>
  </div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
