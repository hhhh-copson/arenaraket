<?php
require_once __DIR__ . '/includes/auth.php';
if (user()) redirect(dashboard_url(user()['role']));
$judul = 'Masuk';
$email_lama = $_SESSION['email_lama'] ?? ''; unset($_SESSION['email_lama']);
$isi = function () use ($email_lama) { ?>
    <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
    <h1>Masuk ke akun Anda</h1>
    <p class="muted" style="margin-bottom:24px">Masukkan email dan kata sandi untuk melanjutkan ke dashboard.</p>
    <form method="post" action="<?= url('proses/login_proses.php') ?>" autocomplete="on">
      <?= csrf_field() ?>
      <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($email_lama) ?>" required autofocus></div>
      <div class="field"><label for="password" style="display:flex;justify-content:space-between">Kata sandi <a href="<?= url('lupa_sandi.php') ?>" style="font-weight:600">Lupa kata sandi?</a></label><input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required></div>
      <button class="btn" style="width:100%;justify-content:center;padding:14px">Masuk ke dashboard →</button>
    </form>
    <p class="muted" style="text-align:center;margin-top:22px">Belum punya akun? <a href="<?= url('register.php') ?>"><b>Buat akun</b></a></p>
<?php };
require __DIR__ . '/includes/auth_layout.php';
