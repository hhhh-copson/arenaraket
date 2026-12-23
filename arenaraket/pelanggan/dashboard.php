<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$judul = 'Dashboard'; $aktif = 'dashboard';
$pdo = db();
$total = (int) $pdo->query("SELECT COUNT(*) FROM lapangan WHERE status_lapangan = 'Aktif'")->fetchColumn();
$sekarang = (int) $pdo->query("SELECT COUNT(*) FROM lapangan l WHERE l.status_lapangan = 'Aktif' AND NOT EXISTS (
    SELECT 1 FROM reservasi r WHERE r.id_lapangan = l.id_lapangan AND r.status IN ('Menunggu','Disetujui')
    AND r.tanggal = CURDATE() AND CURTIME() >= r.jam_mulai AND CURTIME() < r.jam_selesai)")->fetchColumn();
$q = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE id_user = ? AND tanggal = CURDATE() AND status IN ('Menunggu','Disetujui')"); $q->execute([$u['id']]); $hari_ini = (int) $q->fetchColumn();
$q = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE id_user = ? AND status = 'Menunggu'"); $q->execute([$u['id']]); $menunggu = (int) $q->fetchColumn();
$akan = reservasi_ambil("r.id_user = ? AND r.status IN ('Menunggu','Disetujui') AND TIMESTAMP(r.tanggal, r.jam_selesai) >= NOW()", [$u['id']], 'r.tanggal, r.jam_mulai', 5);
$aksi = '<a class="btn" href="' . url('pelanggan/reservasi_form.php') . '">+ Buat reservasi</a>';
$sub = tgl(date('Y-m-d'), true) . ' · Jam operasional ' . sprintf('%02d.00–%02d.00', JAM_BUKA, JAM_TUTUP) . ' WIB';
include __DIR__ . '/../includes/header.php';
?>
<div class="hero">
  <small>ARENA RAKET SPORTS CENTER</small>
  <h2>Halo, <?= e(explode(' ', $u['nama'])[0]) ?>. Waktunya turun ke lapangan.</h2>
  <p>Cek jadwal, ajukan reservasi, dan pantau persetujuannya dalam satu dashboard.</p>
  <a class="btn light" href="<?= url('pelanggan/jadwal.php') ?>">Lihat jadwal →</a>
</div>
<div class="stats">
  <div class="stat"><small>Total lapangan</small><b><?= $total ?></b><span>Lapangan aktif terdaftar</span></div>
  <div class="stat"><small>Tersedia sekarang</small><b><?= $sekarang ?></b><span>Siap untuk dipesan</span></div>
  <div class="stat"><small>Reservasi hari ini</small><b><?= $hari_ini ?></b><span>Milik Anda</span></div>
  <div class="stat"><small>Menunggu persetujuan</small><b><?= $menunggu ?></b><span>Pengajuan Anda</span></div>
</div>
<div class="card flat">
  <div style="padding:18px 22px 0"><h2>Reservasi mendatang</h2><p class="muted">Pengajuan aktif Anda yang belum lewat.</p></div>
  <?php if (!$akan): ?><div class="empty">Belum ada reservasi mendatang. <a href="<?= url('pelanggan/reservasi_form.php') ?>">Buat reservasi sekarang</a>.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Kode</th><th>Lapangan</th><th>Tanggal</th><th>Waktu</th><th>Total</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($akan as $r): ?>
    <tr><td><b><?= e($r['kode_reservasi']) ?></b></td><td><?= e($r['nama_lapangan']) ?><small><?= e($r['nama_kategori']) ?></small></td>
    <td><?= e(tgl_pendek($r['tanggal'])) ?></td><td><?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?></td>
    <td><?= rupiah($r['total_biaya']) ?></td><td><?= badge_status($r['status']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
