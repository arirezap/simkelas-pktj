<?php
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('verifikator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $kode   = strtoupper(trim((string)($_POST['kode'] ?? '')));
        $nama   = trim((string)($_POST['nama'] ?? ''));
        $alamat = trim((string)($_POST['alamat'] ?? ''));
        if ($kode === '' || $nama === '' || mb_strlen($kode) > 10 || mb_strlen($nama) > 100 || mb_strlen($alamat) > 255) {
            flash('error', 'Kode (maks. 10 karakter) dan nama kampus wajib diisi dengan benar.');
            redirect('campuses.php' . ($id ? '?edit=' . $id : ''));
        }
        try {
            if ($id) {
                q('UPDATE campuses SET kode = ?, nama = ?, alamat = ? WHERE id = ?', [$kode, $nama, $alamat ?: null, $id]);
                flash('success', 'Data kampus diperbarui.');
            } else {
                q('INSERT INTO campuses (kode, nama, alamat) VALUES (?, ?, ?)', [$kode, $nama, $alamat ?: null]);
                flash('success', 'Kampus ditambahkan.');
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { throw $ex; }
            flash('error', 'Kode kampus sudah dipakai.');
            redirect('campuses.php' . ($id ? '?edit=' . $id : ''));
        }
    } elseif ($action === 'delete' && $id) {
        $n = (int)q('SELECT COUNT(*) FROM rooms WHERE campus_id = ?', [$id])->fetchColumn();
        if ($n > 0) {
            flash('error', 'Kampus tidak dapat dihapus karena masih memiliki ' . $n . ' ruang kelas.');
        } else {
            q('DELETE FROM campuses WHERE id = ?', [$id]);
            flash('success', 'Kampus dihapus.');
        }
    }
    redirect('campuses.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = q('SELECT * FROM campuses WHERE id = ?', [(int)$_GET['edit']])->fetch() ?: null;
}
$rows = q('SELECT c.*, (SELECT COUNT(*) FROM rooms r WHERE r.campus_id = c.id) AS jml_ruang,
                  (SELECT COUNT(*) FROM rooms r WHERE r.campus_id = c.id AND r.status = \'aktif\') AS jml_aktif
           FROM campuses c ORDER BY c.nama')->fetchAll();

$title = 'Data Kampus';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><div><h1>Data Kampus</h1><p>Kelola lokasi kampus yang memiliki ruang kelas.</p></div></div>

<div class="cols-2" style="grid-template-columns:1.4fr 1fr; align-items:start">
  <div class="card">
    <?php if (!$rows): ?><div class="empty">Belum ada kampus.</div><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Kode</th><th>Nama</th><th>Ruang aktif</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $c): ?>
        <tr>
          <td class="mono"><?= e($c['kode']) ?></td>
          <td><strong><?= e($c['nama']) ?></strong><small><?= e($c['alamat']) ?></small></td>
          <td><?= (int)$c['jml_aktif'] ?> / <?= (int)$c['jml_ruang'] ?></td>
          <td class="right nowrap">
            <a class="btn btn-sm" href="?edit=<?= (int)$c['id'] ?>">Ubah</a>
            <form method="post" style="display:inline" data-confirm="Hapus kampus ini?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2><?= $edit ? 'Ubah kampus' : 'Tambah kampus' ?></h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="field"><label for="kode">Kode</label>
          <input type="text" id="kode" name="kode" maxlength="10" required value="<?= e($edit['kode'] ?? '') ?>" placeholder="PRT"></div>
        <div class="field"><label for="nama">Nama kampus</label>
          <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($edit['nama'] ?? '') ?>"></div>
        <div class="field"><label for="alamat">Alamat <span class="opt">(opsional)</span></label>
          <textarea id="alamat" name="alamat" maxlength="255"><?= e($edit['alamat'] ?? '') ?></textarea></div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah kampus' ?></button>
        <?php if ($edit): ?><a class="btn" href="campuses.php">Batal</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
