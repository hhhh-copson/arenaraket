<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
$judul = 'Fasilitas'; $aktif = 'fasilitas';
$pdo = db();
$fas = $pdo->query('SELECT f.*, (SELECT COUNT(*) FROM detail_fasilitas d WHERE d.id_fasilitas = f.id_fasilitas) AS dipakai FROM fasilitas f ORDER BY nama_fasilitas')->fetchAll();
$lap = lapangan_daftar();
$det = $pdo->query('SELECT d.id_detail, d.jumlah, l.nama_lapangan, f.nama_fasilitas FROM detail_fasilitas d JOIN lapangan l ON l.id_lapangan = d.id_lapangan JOIN fasilitas f ON f.id_fasilitas = d.id_fasilitas ORDER BY l.nama_lapangan, f.nama_fasilitas')->fetchAll();
$sub = 'Kelola daftar fasilitas dan atur fasilitas pada setiap lapangan.';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid2">
  <div class="card"><h2>Daftar fasilitas</h2>
    <form method="post" action="<?= url('proses/fasilitas_simpan.php') ?>" class="filters"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
      <div><label>Nama fasilitas</label><input type="text" name="nama" required maxlength="100"></div><div><label>Deskripsi</label><input type="text" name="deskripsi" maxlength="255"></div><button class="btn">Tambah</button></form>
    <table class="tbl"><thead><tr><th>Fasilitas</th><th>Dipakai</th><th></th></tr></thead><tbody>
    <?php foreach ($fas as $f): ?><tr><td><?= e($f['nama_fasilitas']) ?><small><?= e($f['deskripsi'] ?? '') ?></small></td><td><?= (int) $f['dipakai'] ?> lapangan</td>
    <td><form method="post" action="<?= url('proses/fasilitas_simpan.php') ?>" onsubmit="return confirm('Hapus fasilitas ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_fasilitas" value="<?= $f['id_fasilitas'] ?>"><button class="btn danger sm">Hapus</button></form></td></tr><?php endforeach; ?></tbody></table></div>
  <div class="card"><h2>Atur fasilitas lapangan</h2>
    <form method="post" action="<?= url('proses/fasilitas_simpan.php') ?>" class="filters"><?= csrf_field() ?><input type="hidden" name="aksi" value="atur">
      <div><label>Lapangan</label><select name="id_lapangan"><?php foreach ($lap as $l): ?><option value="<?= $l['id_lapangan'] ?>"><?= e($l['nama_lapangan']) ?></option><?php endforeach; ?></select></div>
      <div><label>Fasilitas</label><select name="id_fasilitas"><?php foreach ($fas as $f): ?><option value="<?= $f['id_fasilitas'] ?>"><?= e($f['nama_fasilitas']) ?></option><?php endforeach; ?></select></div>
      <div style="min-width:90px"><label>Jumlah</label><input type="number" name="jumlah" value="1" min="1" max="999"></div><button class="btn">Simpan</button></form>
    <table class="tbl"><thead><tr><th>Lapangan</th><th>Fasilitas</th><th>Jumlah</th><th></th></tr></thead><tbody>
    <?php foreach ($det as $d): ?><tr><td><?= e($d['nama_lapangan']) ?></td><td><?= e($d['nama_fasilitas']) ?></td><td>× <?= (int) $d['jumlah'] ?></td>
    <td><form method="post" action="<?= url('proses/fasilitas_simpan.php') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="lepas"><input type="hidden" name="id_detail" value="<?= $d['id_detail'] ?>"><button class="btn danger sm">Lepas</button></form></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
