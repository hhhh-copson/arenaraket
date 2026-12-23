<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Manajer']);
$judul = 'Dashboard'; $aktif = 'dashboard';
$pdo = db();
$n = fn($sql) => (int) $pdo->query($sql)->fetchColumn();
$tunggu = $n("SELECT COUNT(*) FROM reservasi WHERE status = 'Menunggu' AND tahap_proses = 'Keputusan Manajer'");
$ok_bln = $n("SELECT COUNT(*) FROM reservasi WHERE status IN ('Disetujui','Selesai') AND DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')");
$tolak_bln = $n("SELECT COUNT(*) FROM reservasi WHERE status = 'Ditolak' AND DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')");
$pend = (float) $pdo->query("SELECT COALESCE(SUM(total_biaya),0) FROM reservasi WHERE status IN ('Disetujui','Selesai') AND DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn();
$antri = reservasi_ambil("r.status = 'Menunggu' AND r.tahap_proses = 'Keputusan Manajer'", [], 'r.tanggal, r.jam_mulai', 6);
$sub = tgl(date('Y-m-d'), true);
$aksi = '<a class="btn" href="' . url('manajer/persetujuan.php') . '">Buka persetujuan</a>';
include __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat"><small>Menunggu keputusan</small><b><?= $tunggu ?></b><span>Telah diperiksa admin</span></div>
  <div class="stat"><small>Disetujui bulan ini</small><b><?= $ok_bln ?></b><span>Disetujui / selesai</span></div>
  <div class="stat"><small>Ditolak bulan ini</small><b><?= $tolak_bln ?></b><span>Pengajuan ditolak</span></div>
  <div class="stat"><small>Pendapatan bulan ini</small><b><?= rupiah($pend) ?></b><span>Dari reservasi berhasil</span></div>
</div>
<div class="card flat"><div style="padding:18px 22px 0"><h2>Menunggu persetujuan Anda</h2></div>
<?php if (!$antri): ?><div class="empty">Tidak ada pengajuan yang menunggu.</div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Kode</th><th>Pemesan</th><th>Lapangan</th><th>Jadwal</th><th>Total</th></tr></thead><tbody>
<?php foreach ($antri as $r): ?><tr><td><b><?= e($r['kode_reservasi']) ?></b></td><td><?= e($r['nama_pemesan']) ?></td><td><?= e($r['nama_lapangan']) ?></td><td><?= e(tgl_pendek($r['tanggal'])) ?><small><?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?></small></td><td><?= rupiah($r['total_biaya']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
