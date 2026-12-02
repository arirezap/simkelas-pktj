<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('verifikator');

$campuses = q('SELECT id, nama FROM campuses ORDER BY nama')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);
    $back   = 'rooms.php' . ($id && $action === 'save' ? '?edit=' . $id : '');

    if ($action === 'save') {
        $campus = (int)($_POST['campus_id'] ?? 0);
        $kode   = strtoupper(trim((string)($_POST['kode'] ?? '')));
        $nama   = trim((string)($_POST['nama'] ?? ''));
        $gedung = trim((string)($_POST['gedung'] ?? ''));
        $kap    = (int)($_POST['kapasitas'] ?? 0);
        $fas    = trim((string)($_POST['fasilitas'] ?? ''));
        $status = ($_POST['status'] ?? '') === 'nonaktif' ? 'nonaktif' : 'aktif';

        $ok = q('SELECT COUNT(*) FROM campuses WHERE id = ?', [$campus])->fetchColumn() > 0;
        if (!$ok || $kode === '' || $nama === '' || mb_strlen($kode) > 20 || mb_strlen($nama) > 100
            || mb_strlen($gedung) > 100 || $kap < 1 || $kap > 1000 || mb_strlen($fas) > 255) {
            flash('error', 'Lengkapi kampus, kode, nama, gedung, dan kapasitas (1–1000) dengan benar.');
            redirect($back);
        }
        try {
            if ($id) {
                q('UPDATE rooms SET campus_id = ?, kode = ?, nama = ?, gedung = ?, kapasitas = ?, fasilitas = ?, status = ? WHERE id = ?',
                  [$campus, $kode, $nama, $gedung ?: null, $kap, $fas ?: null, $status, $id]);
                $msg = 'Data ruang diperbarui.';
                if ($status === 'nonaktif') {
                    $open = (int)q("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('menunggu','disetujui')
                                    AND CONCAT(tanggal, ' ', jam_selesai) > NOW()", [$id])->fetchColumn();
                    if ($open) {
                        $msg .= " Perhatian: masih ada $open pemesanan mendatang pada ruang ini yang perlu ditinjau.";
                    }
                }
                flash($msg === 'Data ruang diperbarui.' ? 'success' : 'warn', $msg);
            } else {
                q('INSERT INTO rooms (campus_id, kode, nama, gedung, kapasitas, fasilitas, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
                  [$campus, $kode, $nama, $gedung ?: null, $kap, $fas ?: null, $status]);
                flash('success', 'Ruang kelas ditambahkan.');
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { throw $ex; }
            flash('error', 'Kode ruang sudah dipakai pada kampus tersebut.');
            redirect($back);
        }
    } elseif ($action === 'delete' && $id) {
        $n = (int)q('SELECT COUNT(*) FROM bookings WHERE room_id = ?', [$id])->fetchColumn();
        if ($n > 0) {
            flash('error', 'Ruang sudah punya riwayat pemesanan dan tidak dapat dihapus. Ubah statusnya menjadi nonaktif.');
        } else {
            q('DELETE FROM rooms WHERE id = ?', [$id]);
            flash('success', 'Ruang dihapus.');
        }
    }
    redirect('rooms.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = q('SELECT * FROM rooms WHERE id = ?', [(int)$_GET['edit']])->fetch() ?: null;
}
$rows = q('SELECT r.*, c.nama AS campus_nama FROM rooms r JOIN campuses c ON c.id = r.campus_id
           ORDER BY c.nama, r.kode')->fetchAll();

$title = 'Data Ruang Kelas';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><div><h1>Data Ruang Kelas</h1><p>Tambah, ubah, atau nonaktifkan ruang (misalnya saat perbaikan).</p></div></div>

<div class="cols-2" style="grid-template-columns:1.5fr 1fr; align-items:start">
  <div class="card">
    <?php if (!$rows): ?><div class="empty">Belum ada ruang kelas.</div><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Kampus</th><th>Ruang</th><th>Kapasitas</th><th>Status</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['campus_nama']) ?></td>
          <td><strong><?= e($r['kode']) ?> · <?= e($r['nama']) ?></strong>
            <small><?= $r['gedung'] ? e($r['gedung']) : '-' ?><?= $r['fasilitas'] ? ' · ' . e($r['fasilitas']) : '' ?></small></td>
          <td><?= (int)$r['kapasitas'] ?></td>
          <td><span class="badge <?= $r['status'] === 'aktif' ? 'badge-berlangsung' : 'badge-dibatalkan' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
          <td class="right nowrap">
            <a class="btn btn-sm" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
            <form method="post" style="display:inline" data-confirm="Hapus ruang ini?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2><?= $edit ? 'Ubah ruang kelas' : 'Tambah ruang kelas' ?></h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="field"><label for="campus_id">Kampus</label>
          <select id="campus_id" name="campus_id" required>
            <?php foreach ($campuses as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)($edit['campus_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nama']) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="field"><label for="kode">Kode ruang</label>
          <input type="text" id="kode" name="kode" maxlength="20" required value="<?= e($edit['kode'] ?? '') ?>" placeholder="PRT-101"></div>
        <div class="field"><label for="nama">Nama ruang</label>
          <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($edit['nama'] ?? '') ?>"></div>
        <div class="field"><label for="gedung">Gedung</label>
          <input type="text" id="gedung" name="gedung" maxlength="100" value="<?= e($edit['gedung'] ?? '') ?>" placeholder="Gedung Kuliah A Lt. 1"></div>
        <div class="field"><label for="kapasitas">Kapasitas (orang)</label>
          <input type="number" id="kapasitas" name="kapasitas" min="1" max="1000" required value="<?= e((string)($edit['kapasitas'] ?? 30)) ?>"></div>
        <div class="field"><label for="fasilitas">Fasilitas <span class="opt">(opsional)</span></label>
          <input type="text" id="fasilitas" name="fasilitas" maxlength="255" value="<?= e($edit['fasilitas'] ?? '') ?>" placeholder="Proyektor, AC"></div>
        <div class="field"><label for="status">Status</label>
          <select id="status" name="status">
            <option value="aktif" <?= ($edit['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= ($edit['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          </select></div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah ruang' ?></button>
        <?php if ($edit): ?><a class="btn" href="rooms.php">Batal</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
