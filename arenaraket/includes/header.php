<?php
/** Kerangka halaman (atas + sidebar). Variabel: $u (pengguna), $judul, $aktif, $sub (opsional), $aksi (opsional, HTML tombol). */
$u    = $u ?? user();
$sub  = $sub ?? '';
$aksi = $aksi ?? '';
$notif = jumlah_notif_belum($u['id']);
$menu_semua = [
    'Pelanggan' => [
        ['dashboard', 'Dashboard', 'pelanggan/dashboard.php', 'grid'],
        ['lapangan', 'Data Lapangan', 'pelanggan/lapangan.php', 'box'],
        ['jadwal', 'Jadwal Lapangan', 'pelanggan/jadwal.php', 'cal'],
        ['reservasi', 'Reservasi Saya', 'pelanggan/status_reservasi.php', 'ticket'],
        ['riwayat', 'Riwayat Penyewaan', 'pelanggan/riwayat_reservasi.php', 'clock'],
        ['profil', 'Profil Saya', 'pelanggan/profil.php', 'user'],
        ['notifikasi', 'Notifikasi', 'pelanggan/notifikasi.php', 'bell'],
    ],
    'Admin' => [
        ['dashboard', 'Dashboard', 'admin/dashboard.php', 'grid'],
        ['lapangan', 'Data Lapangan', 'admin/lapangan.php', 'box'],
        ['fasilitas', 'Fasilitas', 'admin/fasilitas.php', 'tool'],
        ['pengguna', 'Pengguna', 'admin/pengguna.php', 'user'],
        ['pengajuan', 'Pengajuan & Pembayaran', 'admin/pengajuan.php', 'check'],
        ['laporan', 'Laporan', 'admin/laporan.php', 'chart'],
        ['profil', 'Profil Saya', 'admin/profil.php', 'user'],
        ['notifikasi', 'Notifikasi', 'admin/notifikasi.php', 'bell'],
    ],
    'Manajer' => [
        ['dashboard', 'Dashboard', 'manajer/dashboard.php', 'grid'],
        ['persetujuan', 'Persetujuan Reservasi', 'manajer/persetujuan.php', 'check'],
        ['laporan', 'Laporan', 'manajer/laporan.php', 'chart'],
        ['profil', 'Profil Saya', 'manajer/profil.php', 'user'],
        ['notifikasi', 'Notifikasi', 'manajer/notifikasi.php', 'bell'],
    ],
][$u['role']];
$ikon = [
    'grid'   => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'box'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 12h18M12 3v18"/>',
    'cal'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
    'ticket' => '<path d="M3 8a2 2 0 0 0 0 4v4a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-4a2 2 0 0 1 0-4V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/>',
    'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'bell'   => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21a2 2 0 0 0 4 0"/>',
    'tool'   => '<path d="M14 6a4 4 0 0 0 5 5l-9 9a2.1 2.1 0 0 1-3-3l9-9a4 4 0 0 0-2-2z"/>',
    'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'check'  => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
    'chart'  => '<path d="M3 3v18h18"/><path d="m7 15 4-5 3 3 5-7"/>',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url(dashboard_url($u['role'])) ?>">
      <span class="logo"><svg viewBox="0 0 24 24" width="22" height="22" fill="#fff"><path d="M12 3 4 20h4l1.5-3.5h5L16 20h4zM10.7 13.5 12 10l1.3 3.5z"/></svg></span>
      <span><b><?= APP_NAME ?></b><small><?= APP_SUBTITLE ?></small></span>
    </a>
    <div class="menu-label">MENU <?= strtoupper(e($u['role'])) ?></div>
    <nav>
      <?php foreach ($menu_semua as [$kode, $label, $path, $ik]): ?>
        <a class="menu-item <?= $aktif === $kode ? 'active' : '' ?>" href="<?= url($path) ?>">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $ikon[$ik] ?></svg>
          <span><?= e($label) ?></span>
          <?php if ($kode === 'notifikasi' && $notif > 0): ?><em class="pill"><?= $notif ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="burger" type="button" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menu">☰</button>
      <div class="crumb"><?= APP_NAME ?> <span>/</span> <b><?= e($judul) ?></b></div>
      <div class="topbar-right">
        <a class="bell" href="<?= url($menu_semua[count($menu_semua) - 1][2]) ?>" title="Notifikasi">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $ikon['bell'] ?></svg>
          <?php if ($notif > 0): ?><i class="dot"></i><?php endif; ?>
        </a>
        <div class="who"><span class="avatar"><?= e(kapital_awal($u['nama'])) ?></span><span><b><?= e(explode(' ', $u['nama'])[0]) ?></b><small><?= e($u['role']) ?></small></span></div>
        <a class="btn ghost sm" href="<?= url('logout.php') ?>">Keluar</a>
      </div>
    </header>
    <main class="content">
      <?php foreach (ambil_flash() as [$tipe, $pesan]): ?>
        <div class="alert <?= $tipe === 'ok' ? 'ok' : ($tipe === 'warn' ? 'warn' : 'bad') ?>"><?= e($pesan) ?></div>
      <?php endforeach; ?>
      <div class="page-head">
        <div>
          <div class="eyebrow"><?= APP_NAME ?> <?= APP_SUBTITLE ?> / <?= strtoupper(e($u['role'])) ?></div>
          <h1><?= e($judul) ?></h1>
          <?php if ($sub): ?><p class="muted"><?= e($sub) ?></p><?php endif; ?>
        </div>
        <div class="head-actions"><?= $aksi ?></div>
      </div>
