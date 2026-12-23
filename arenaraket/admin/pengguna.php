<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
$judul = 'Pengguna'; $aktif = 'pengguna';
$daftar = db()->query('SELECT * FROM users ORDER BY FIELD(role, "Admin","Manajer","Pelanggan"), nama_lengkap')->fetchAll();
$sandi_baru = $_SESSION['sandi_baru'] ?? null; unset($_SESSION['sandi_baru']);
$sub = 'Kelola akun, peran, dan status pengguna.';
include __DIR__ . '/../includes/header.php';
if ($sandi_baru): ?><div class="alert warn">Kata sandi sementara untuk <b><?= e($sandi_baru[0]) ?></b>: <code style="font-size:15px"><?= e($sandi_baru[1]) ?></code> — catat sekarang, tidak akan ditampilkan lagi.</div><?php endif; ?>
<div class="card"><h2>Tambah pengguna</h2>
  <form method="post" action="<?= url('proses/pengguna_simpan.php') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="grid3"><div class="field"><label>Nama lengkap *</label><input type="text" name="nama" required maxlength="100"></div>
      <div class="field"><label>Email *</label><input type="email" name="email" required maxlength="100"></div>
      <div class="field"><label>Telepon</label><input type="tel" name="telepon" maxlength="20"></div>
      <div class="field"><label>Peran *</label><select name="role"><option>Pelanggan</option><option>Admin</option><option>Manajer</option></select></div>
      <div class="field"><label>Kata sandi awal * (min. 8)</label><input type="password" name="password" required minlength="8"></div></div>
    <button class="btn">Tambah pengguna</button></form></div>
<div class="card flat"><div class="table-wrap"><table class="tbl"><thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($daftar as $x): $saya = (int) $x['id_user'] === $u['id']; ?>
<tr><td><b><?= e($x['nama_lengkap']) ?></b><small>Sejak <?= e(tgl_pendek($x['created_at'])) ?></small></td><td><?= e($x['email']) ?></td><td><?= e($x['no_telepon'] ?? '-') ?></td><td><?= e($x['role']) ?></td><td><?= badge_status($x['status_akun']) ?></td>
<td class="actions"><?php if (!$saya): ?>
  <form method="post" action="<?= url('proses/pengguna_simpan.php') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id_user" value="<?= $x['id_user'] ?>"><button class="btn ghost sm"><?= $x['status_akun'] === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
  <form method="post" action="<?= url('proses/pengguna_simpan.php') ?>" class="inline" onsubmit="return confirm('Reset kata sandi pengguna ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id_user" value="<?= $x['id_user'] ?>"><button class="btn ghost sm">Reset sandi</button></form>
<?php else: ?><span class="muted small">Akun Anda</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
