<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
$judul = 'Pengajuan & Pembayaran'; $aktif = 'pengajuan';
$tab = $_GET['tab'] ?? 'periksa';
$kondisi = ['periksa' => ["r.status = 'Menunggu' AND r.tahap_proses = 'Pemeriksaan Admin'", 'r.created_at, r.id_reservasi'],
            'manajer' => ["r.status = 'Menunggu' AND r.tahap_proses = 'Keputusan Manajer'", 'r.created_at'],
            'semua'   => ['1=1', 'r.created_at DESC']];
if (!isset($kondisi[$tab])) $tab = 'periksa';
$daftar = reservasi_ambil($kondisi[$tab][0], [], $kondisi[$tab][1], 100);
$sub = 'Periksa kelengkapan dan bukti pembayaran, lalu teruskan ke manajer atau tolak.';
include __DIR__ . '/../includes/header.php';
?>
<div class="tabs"><a class="<?= $tab === 'periksa' ? 'on' : '' ?>" href="?tab=periksa">Perlu diperiksa</a><a class="<?= $tab === 'manajer' ? 'on' : '' ?>" href="?tab=manajer">Menunggu manajer</a><a class="<?= $tab === 'semua' ? 'on' : '' ?>" href="?tab=semua">Semua</a></div>
<?php if (!$daftar): ?><div class="card empty">Tidak ada data pada tab ini.</div><?php endif; ?>
<?php foreach ($daftar as $r): $periksa = $r['status'] === 'Menunggu' && $r['tahap_proses'] === 'Pemeriksaan Admin'; ?>
<div class="res-card">
  <div class="res-top"><div><b style="font-size:16px"><?= e($r['kode_reservasi']) ?></b> <span class="muted">· <?= e($r['nama_pemesan']) ?> (<?= e($r['no_telepon'] ?? '-') ?>)</span></div><div><?= badge_status($r['status']) ?> <span class="badge mute"><?= e($r['tahap_proses']) ?></span></div></div>
  <div class="kv">
    <div><small>Lapangan</small><b><?= e($r['nama_lapangan']) ?></b></div>
    <div><small>Jadwal</small><b><?= e(tgl($r['tanggal'])) ?>, <?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?></b></div>
    <div><small>Total biaya</small><b><?= rupiah($r['total_biaya']) ?></b></div>
    <div><small>Keperluan</small><b><?= e($r['keperluan'] ?: '-') ?></b></div>
    <div><small>Pembayaran (<?= e($r['metode'] ?? '-') ?>)</small><b><?= badge_status($r['status_bayar'] ?? 'Menunggu Verifikasi') ?></b></div>
    <div><small>Bukti bayar</small><b><?php if ($r['bukti_bayar']): ?><a target="_blank" rel="noopener" href="<?= url('assets/uploads/bukti_bayar/' . rawurlencode($r['bukti_bayar'])) ?>">Lihat bukti</a><?php else: ?>-<?php endif; ?></b></div>
  </div>
  <?= render_langkah($r) ?>
  <?php if ($periksa): ?>
    <div class="grid2" style="margin-top:12px">
      <form method="post" action="<?= url('proses/pembayaran_verifikasi.php') ?>" class="note">
        <?= csrf_field() ?><input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
        <b>Verifikasi pembayaran</b>
        <div class="actions" style="margin-top:8px"><button class="btn sm" name="keputusan" value="Terverifikasi">Terverifikasi</button><button class="btn danger sm" name="keputusan" value="Ditolak">Tolak bukti</button></div>
      </form>
      <form method="post" action="<?= url('proses/pengajuan_teruskan.php') ?>" class="note">
        <?= csrf_field() ?><input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
        <b>Keputusan pemeriksaan</b>
        <input type="text" name="catatan" placeholder="Catatan (wajib bila menolak)" maxlength="255" style="margin:8px 0">
        <div class="actions"><button class="btn sm" name="aksi" value="teruskan" <?= ($r['status_bayar'] ?? '') === 'Terverifikasi' ? '' : 'disabled title="Verifikasi pembayaran terlebih dahulu"' ?>>Teruskan ke Manajer</button><button class="btn danger sm" name="aksi" value="tolak">Tolak pengajuan</button></div>
      </form>
    </div>
  <?php endif; ?>
  <details><summary>Riwayat status</summary><?= render_timeline((int) $r['id_reservasi']) ?></details>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
