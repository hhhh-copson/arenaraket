<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
$judul = 'Data Lapangan'; $aktif = 'lapangan';
$edit = null;
if (isset($_GET['edit'])) { $x = lapangan_daftar('l.id_lapangan = ?', [(int) $_GET['edit']]); $edit = $x[0] ?? null; }
$daftar = lapangan_daftar();
$kategori = kategori_semua();
$pakai = db()->query('SELECT id_kategori, COUNT(*) n FROM lapangan GROUP BY id_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);
$sub = 'Kelola informasi, tarif, dan status setiap lapangan.';
$v = fn($k, $d = '') => e($edit[$k] ?? $d);
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-head"><h2><?= $edit ? 'Ubah lapangan' : 'Tambah lapangan' ?></h2><?php if ($edit): ?><a class="btn ghost sm" href="<?= url('admin/lapangan.php') ?>">Batal ubah</a><?php endif; ?></div>
  <form method="post" action="<?= url('proses/lapangan_simpan.php') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_lapangan" value="<?= (int) ($edit['id_lapangan'] ?? 0) ?>">
    <div class="grid3">
      <div class="field"><label>Kode *</label><input type="text" name="kode" value="<?= $v('kode_lapangan') ?>" required maxlength="20" placeholder="BD-02"></div>
      <div class="field"><label>Nama lapangan *</label><input type="text" name="nama" value="<?= $v('nama_lapangan') ?>" required maxlength="100"></div>
      <div class="field"><label>Jenis olahraga *</label><select name="id_kategori" required><?php foreach ($kategori as $k): ?><option value="<?= $k['id_kategori'] ?>" <?= (int) ($edit['id_kategori'] ?? 0) === (int) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Lokasi</label><input type="text" name="lokasi" value="<?= $v('lokasi') ?>" maxlength="100" placeholder="Indoor · Gedung B"></div>
      <div class="field"><label>Tarif per jam (Rp) *</label><input type="number" name="tarif" value="<?= $edit ? (int) $edit['tarif_per_jam'] : '' ?>" required min="0" max="99999999" step="1000"></div>
      <div class="field"><label>Kapasitas pemain</label><input type="number" name="kapasitas" value="<?= $edit ? (int) $edit['kapasitas_pemain'] : 4 ?>" min="1" max="50"></div>
      <div class="field"><label>Jenis permukaan</label><input type="text" name="permukaan" value="<?= $v('jenis_permukaan') ?>" maxlength="50"></div>
      <div class="field"><label>Status *</label><select name="status"><?php foreach (['Aktif', 'Perawatan', 'Nonaktif'] as $s): ?><option <?= ($edit['status_lapangan'] ?? 'Aktif') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Foto (JPG/PNG, maks 2 MB)</label><input type="file" name="foto" accept="image/jpeg,image/png"></div>
    </div>
    <div class="field"><label>Deskripsi</label><textarea name="deskripsi" rows="2"><?= $v('deskripsi') ?></textarea></div>
    <button class="btn"><?= $edit ? 'Simpan perubahan' : 'Tambah lapangan' ?></button>
  </form>
</div>
<div class="card flat"><div class="table-wrap"><table class="tbl"><thead><tr><th>Nama lapangan</th><th>Jenis</th><th>Lokasi</th><th>Fasilitas</th><th>Tarif / jam</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($daftar as $l): ?><tr><td><b><?= e($l['nama_lapangan']) ?></b><small><?= e($l['kode_lapangan']) ?></small></td><td><?= e($l['nama_kategori']) ?></td><td><?= e($l['lokasi'] ?? '-') ?></td><td><?= e($l['fasilitas'] ?? '-') ?></td>
<td><?= rupiah($l['tarif_per_jam']) ?></td><td><?= badge_status($l['status_lapangan']) ?></td>
<td class="actions"><a class="btn ghost sm" href="?edit=<?= $l['id_lapangan'] ?>">Edit</a>
<form method="post" action="<?= url('proses/lapangan_simpan.php') ?>" class="inline" onsubmit="return confirm('Hapus lapangan ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_lapangan" value="<?= $l['id_lapangan'] ?>"><button class="btn danger sm">Hapus</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="card"><h2>Jenis olahraga (kategori)</h2><p class="muted" style="margin-bottom:12px">Kategori yang masih dipakai lapangan tidak dapat dihapus.</p>
  <form method="post" action="<?= url('proses/lapangan_simpan.php') ?>" class="filters"><?= csrf_field() ?><input type="hidden" name="aksi" value="kategori_tambah">
    <div><label>Nama kategori</label><input type="text" name="nama_kategori" required maxlength="50"></div><div><label>Deskripsi</label><input type="text" name="deskripsi_kategori" maxlength="255"></div><button class="btn">Tambah</button></form>
  <div class="actions"><?php foreach ($kategori as $k): ?>
    <form method="post" action="<?= url('proses/lapangan_simpan.php') ?>" class="inline" onsubmit="return confirm('Hapus kategori ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="kategori_hapus"><input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
    <span class="badge info"><?= e($k['nama_kategori']) ?> (<?= (int) ($pakai[$k['id_kategori']] ?? 0) ?>)</span> <button class="btn danger sm" style="padding:2px 8px">×</button></form><?php endforeach; ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
