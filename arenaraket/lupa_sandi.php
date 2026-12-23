<?php
require_once __DIR__ . '/includes/auth.php';
if (user()) redirect(dashboard_url(user()['role']));
$judul = 'Lupa Kata Sandi';
$isi = function () { ?>
    <div class="eyebrow">PEMULIHAN AKUN</div>
    <h1>Lupa kata sandi</h1>
    <p class="muted" style="margin-bottom:24px">Masukkan email akun Anda. Permintaan reset akan dikirim ke admin, yang kemudian memberi Anda kata sandi sementara. Setelah masuk, segera ganti di menu Profil Saya.</p>
    <form method="post" action="<?= url('proses/lupa_sandi_proses.php') ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required autofocus></div>
      <button class="btn" style="width:100%;justify-content:center;padding:14px">Kirim permintaan reset</button>
    </form>
    <p class="muted" style="text-align:center;margin-top:22px"><a href="<?= url('login.php') ?>"><b>Kembali ke halaman masuk</b></a></p>
<?php };
require __DIR__ . '/includes/auth_layout.php';
