<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Manajer']);
$judul = 'Persetujuan Reservasi'; $aktif = 'persetujuan';
$tab = $_GET['tab'] ?? 'tunggu';
$daftar = $tab === 'riwayat'
    ? reservasi_ambil("r.status IN ('Disetujui','Ditolak','Selesai') AND EXISTS (SELECT 1 FROM persetujuan p WHERE p.id_reservasi = r.id_reservasi AND p.tahap = 'Manajer')", [], 'r.updated_at DESC', 50)
    : reservasi_ambil("r.status = 'Menunggu' AND r.tahap_proses = 'Keputusan Manajer'", [], 'r.tanggal, r.jam_mulai', 100);
$sub = 'Putuskan pengajuan yang telah diperiksa dan diteruskan admin.';
include __DIR__ . '/../includes/header.php';
?>
<div class="tabs"><a class="<?= $tab !== 'riwayat' ? 'on' : '' ?>" href="?tab=tunggu">Menunggu keputusan</a><a class="<?= $tab === 'riwayat' ? 'on' : '' ?>" href="?tab=riwayat">Sudah diputuskan</a></div>
<?php if (!$daftar): ?><div class="card empty">Tidak ada data.</div><?php endif; ?>
<?php foreach ($daftar as $r): ?>
<div class="res-card">
  <div class="res-top"><div><b style="font-size:16px"><?= e($r['kode_reservasi']) ?></b> <span class="muted">· <?= e($r['nama_pemesan']) ?></span></div><div><?= badge_status($r['status']) ?></div></div>
  <div class="kv">
    <div><small>Lapangan</small><b><?= e($r['nama_lapangan']) ?></b></div>
    <div><small>Jadwal</small><b><?= e(tgl($r['tanggal'])) ?>, <?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?></b></div>
    <div><small>Total biaya</small><b><?= rupiah($r['total_biaya']) ?></b></div>
    <div><small>Pembayaran</small><b><?= badge_status($r['status_bayar'] ?? 'Menunggu Verifikasi') ?></b></div>
    <div><small>Keperluan</small><b><?= e($r['keperluan'] ?: '-') ?></b></div>
  </div>
  <?= render_langkah($r) ?>
  <?php if ($tab !== 'riwayat'): ?>
  <form method="post" action="<?= url('proses/persetujuan_simpan.php') ?>" style="margin-top:12px">
    <?= csrf_field() ?><input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
    <div class="actions"><input type="text" name="catatan" placeholder="Catatan (wajib bila menolak)" maxlength="255" style="max-width:360px">
      <button class="btn sm" name="aksi" value="setujui" onclick="return confirm('Setujui reservasi ini?')">Setujui</button>
      <button class="btn danger sm" name="aksi" value="tolak" onclick="return confirm('Tolak reservasi ini?')">Tolak</button></div>
  </form>
  <?php elseif ($r['catatan_terakhir']): ?><p class="muted small">Catatan: <?= e($r['catatan_terakhir']) ?></p><?php endif; ?>
  <details><summary>Riwayat status</summary><?= render_timeline((int) $r['id_reservasi']) ?></details>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
