<?php
require_once __DIR__ . '/includes/auth.php';
if (user()) redirect(dashboard_url(user()['role']));
$judul = 'Buat Akun';
$lama = $_SESSION['reg_lama'] ?? []; unset($_SESSION['reg_lama']);
$isi = function () use ($lama) { ?>
    <div class="eyebrow">PELANGGAN BARU</div>
    <h1>Buat akun</h1>
    <p class="muted" style="margin-bottom:24px">Daftar untuk mulai memesan lapangan ArenaRaket.</p>
    <form method="post" action="<?= url('proses/register_proses.php') ?>">
      <?= csrf_field() ?>
      <div class="field"><label>Nama lengkap</label><input type="text" name="nama" value="<?= e($lama['nama'] ?? '') ?>" required maxlength="100"></div>
      <div class="grid2">
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($lama['email'] ?? '') ?>" required maxlength="100"></div>
        <div class="field"><label>No. telepon / WhatsApp</label><input type="tel" name="telepon" value="<?= e($lama['telepon'] ?? '') ?>" required pattern="[0-9+ ]{9,20}" placeholder="08xxxxxxxxxx"></div>
      </div>
      <div class="grid2">
        <div class="field"><label>Kata sandi</label><input type="password" name="password" minlength="8" required><div class="hint">Minimal 8 karakter.</div></div>
        <div class="field"><label>Ulangi kata sandi</label><input type="password" name="password2" minlength="8" required></div>
      </div>
      <button class="btn" style="width:100%;justify-content:center;padding:14px">Daftar</button>
    </form>
    <p class="muted" style="text-align:center;margin-top:22px">Sudah punya akun? <a href="<?= url('login.php') ?>"><b>Masuk</b></a></p>
<?php };
require __DIR__ . '/includes/auth_layout.php';
