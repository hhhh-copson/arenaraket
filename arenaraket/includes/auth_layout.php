<?php /** Tata letak halaman login/daftar. Variabel: $judul, $isi (callable). */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="auth">
  <section class="auth-art">
    <div class="brand"><span class="logo"><svg viewBox="0 0 24 24" width="24" height="24" fill="#fff"><path d="M12 3 4 20h4l1.5-3.5h5L16 20h4zM10.7 13.5 12 10l1.3 3.5z"/></svg></span><span><b><?= APP_NAME ?></b><small><?= APP_SUBTITLE ?></small></span></div>
    <div>
      <small style="letter-spacing:2px">● BOOK YOUR NEXT GAME</small>
      <h1>Permainan seru<br>dimulai <em>di sini.</em></h1>
      <p>Kelola reservasi, jadwal, dan fasilitas olahraga raket dalam satu tempat.</p>
      <div class="chips"><span>Badminton</span><span>Tenis Lapangan</span><span>Tenis Meja</span><span>Padel</span><span>Pickleball</span></div>
    </div>
    <small style="letter-spacing:1.5px;opacity:.7">YOUR GAME, YOUR ARENA.</small>
  </section>
  <section class="auth-form"><div class="box">
    <?php foreach (ambil_flash() as [$tipe, $pesan]): ?><div class="alert <?= $tipe === 'ok' ? 'ok' : 'bad' ?>"><?= e($pesan) ?></div><?php endforeach; ?>
    <?php $isi(); ?>
  </div></section>
</div>
</body>
</html>
