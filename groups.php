<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('verifikator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $nama  = trim((string)($_POST['nama'] ?? ''));
        $prodi = trim((string)($_POST['prodi'] ?? ''));
        $jml   = (int)($_POST['jumlah'] ?? 0);
        $aktif = isset($_POST['aktif']) ? 1 : 0;
        if ($nama === '' || mb_strlen($nama) > 100 || mb_strlen($prodi) > 100 || $jml < 1 || $jml > 1000) {
            flash('error', 'Nama kelompok dan jumlah anggota (1–1000) wajib diisi dengan benar.');
            redirect('groups.php' . ($id ? '?edit=' . $id : ''));
        }
        try {
            if ($id) {
                q('UPDATE study_groups SET nama = ?, prodi = ?, jumlah = ?, aktif = ? WHERE id = ?', [$nama, $prodi ?: null, $jml, $aktif, $id]);
                flash('success', 'Kelompok belajar diperbarui.');
            } else {
                q('INSERT INTO study_groups (nama, prodi, jumlah, aktif) VALUES (?, ?, ?, ?)', [$nama, $prodi ?: null, $jml, $aktif]);
                flash('success', 'Kelompok belajar ditambahkan.');
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { throw $ex; }
            flash('error', 'Nama kelompok sudah ada.');
            redirect('groups.php' . ($id ? '?edit=' . $id : ''));
        }
    } elseif ($action === 'delete' && $id) {
        $n = (int)q('SELECT COUNT(*) FROM bookings WHERE group_id = ?', [$id])->fetchColumn();
        if ($n > 0) {
            flash('error', 'Kelompok sudah punya riwayat pemesanan. Nonaktifkan saja agar tidak muncul di formulir.');
        } else {
            q('DELETE FROM study_groups WHERE id = ?', [$id]);
            flash('success', 'Kelompok dihapus.');
        }
    }
    redirect('groups.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = q('SELECT * FROM study_groups WHERE id = ?', [(int)$_GET['edit']])->fetch() ?: null;
}
$rows = q('SELECT * FROM study_groups ORDER BY aktif DESC, nama')->fetchAll();

$title = 'Kelompok Belajar';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><div><h1>Kelompok Belajar</h1><p>Daftar kelompok taruna / peserta diklat yang dapat dipesankan kelas.</p></div></div>

<div class="cols-2" style="grid-template-columns:1.4fr 1fr; align-items:start">
  <div class="card">
    <div class="table-wrap"><table>
      <thead><tr><th>Kelompok</th><th>Anggota</th><th>Status</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $g): ?>
        <tr>
          <td><strong><?= e($g['nama']) ?></strong><small><?= e($g['prodi']) ?></small></td>
          <td><?= (int)$g['jumlah'] ?></td>
          <td><span class="badge <?= $g['aktif'] ? 'badge-berlangsung' : 'badge-dibatalkan' ?>"><?= $g['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td class="right nowrap">
            <a class="btn btn-sm" href="?edit=<?= (int)$g['id'] ?>">Ubah</a>
            <form method="post" style="display:inline" data-confirm="Hapus kelompok ini?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>

  <div class="card">
    <h2><?= $edit ? 'Ubah kelompok' : 'Tambah kelompok' ?></h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="field"><label for="nama">Nama kelompok</label>
          <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($edit['nama'] ?? '') ?>" placeholder="MTJ-1A"></div>
        <div class="field"><label for="prodi">Program studi / diklat <span class="opt">(opsional)</span></label>
          <input type="text" id="prodi" name="prodi" maxlength="100" value="<?= e($edit['prodi'] ?? '') ?>"></div>
        <div class="field"><label for="jumlah">Jumlah anggota</label>
          <input type="number" id="jumlah" name="jumlah" min="1" max="1000" required value="<?= e((string)($edit['jumlah'] ?? 30)) ?>"></div>
        <div class="field"><label><input type="checkbox" name="aktif" value="1" <?= ($edit['aktif'] ?? 1) ? 'checked' : '' ?>> Aktif (tampil di formulir pemesanan)</label></div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah kelompok' ?></button>
        <?php if ($edit): ?><a class="btn" href="groups.php">Batal</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
