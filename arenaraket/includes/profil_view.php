<?php
/** Profil dan ganti kata sandi (semua peran). Variabel dari pemanggil: $u. */
$judul = 'Profil Saya'; $aktif = 'profil'; $sub = 'Perbarui data akun dan kata sandi Anda.';
$q = db()->prepare('SELECT * FROM users WHERE id_user = ?'); $q->execute([$u['id']]); $x = $q->fetch();
include __DIR__ . '/header.php';
?>
<div class="grid2">
  <div class="card"><h2>Data akun</h2><p class="muted" style="margin-bottom:16px">Email tidak dapat diubah. Hubungi admin bila perlu.</p>
    <form method="post" action="<?= url('proses/profil_simpan.php') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="data">
      <div class="field"><label>Nama lengkap *</label><input type="text" name="nama" value="<?= e($x['nama_lengkap']) ?>" required maxlength="100"></div>
      <div class="field"><label>Email</label><input type="email" value="<?= e($x['email']) ?>" disabled></div>
      <div class="field"><label>No. telepon / WhatsApp</label><input type="tel" name="telepon" value="<?= e($x['no_telepon'] ?? '') ?>" pattern="[0-9+ ]{9,20}" placeholder="08xxxxxxxxxx"></div>
      <div class="field"><label>Peran</label><input type="text" value="<?= e($x['role']) ?>" disabled></div>
      <button class="btn">Simpan perubahan</button></form></div>
  <div class="card"><h2>Ganti kata sandi</h2><p class="muted" style="margin-bottom:16px">Gunakan minimal 8 karakter.</p>
    <form method="post" action="<?= url('proses/profil_simpan.php') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
      <div class="field"><label>Kata sandi saat ini *</label><input type="password" name="lama" required autocomplete="current-password"></div>
      <div class="field"><label>Kata sandi baru *</label><input type="password" name="baru" required minlength="8" autocomplete="new-password"></div>
      <div class="field"><label>Ulangi kata sandi baru *</label><input type="password" name="baru2" required minlength="8" autocomplete="new-password"></div>
      <button class="btn">Ganti kata sandi</button></form></div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
