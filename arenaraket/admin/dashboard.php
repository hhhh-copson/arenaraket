<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
$judul = 'Dashboard'; $aktif = 'dashboard';
$pdo = db();
$n = fn($sql) => (int) $pdo->query($sql)->fetchColumn();
$s_lap = $n("SELECT COUNT(*) FROM lapangan WHERE status_lapangan = 'Aktif'");
$s_periksa = $n("SELECT COUNT(*) FROM reservasi WHERE status = 'Menunggu' AND tahap_proses = 'Pemeriksaan Admin'");
$s_bayar = $n("SELECT COUNT(*) FROM pembayaran p JOIN reservasi r ON r.id_reservasi = p.id_reservasi WHERE p.status_bayar = 'Menunggu Verifikasi' AND r.status = 'Menunggu'");
$s_hari = $n("SELECT COUNT(*) FROM reservasi WHERE tanggal = CURDATE() AND status IN ('Menunggu','Disetujui')");
$pend = (float) $pdo->query("SELECT COALESCE(SUM(total_biaya),0) FROM reservasi WHERE status IN ('Disetujui','Selesai') AND DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn();
$antri = reservasi_ambil("r.status = 'Menunggu' AND r.tahap_proses = 'Pemeriksaan Admin'", [], 'r.created_at', 6);
$sub = tgl(date('Y-m-d'), true);
$aksi = '<a class="btn" href="' . url('admin/pengajuan.php') . '">Periksa pengajuan</a>';
include __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat"><small>Lapangan aktif</small><b><?= $s_lap ?></b><span>Terdaftar dan dapat dipesan</span></div>
  <div class="stat"><small>Perlu diperiksa</small><b><?= $s_periksa ?></b><span>Pengajuan menunggu admin</span></div>
  <div class="stat"><small>Pembayaran menunggu</small><b><?= $s_bayar ?></b><span>Perlu verifikasi bukti</span></div>
  <div class="stat"><small>Reservasi hari ini</small><b><?= $s_hari ?></b><span>Menunggu / disetujui</span></div>
  <div class="stat"><small>Pendapatan bulan ini</small><b><?= rupiah($pend) ?></b><span>Disetujui / selesai</span></div>
</div>
<div class="card flat"><div style="padding:18px 22px 0"><h2>Antrean pemeriksaan</h2><p class="muted">Pengajuan terbaru yang menunggu tindakan Anda.</p></div>
<?php if (!$antri): ?><div class="empty">Tidak ada pengajuan yang menunggu.</div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Kode</th><th>Pemesan</th><th>Lapangan</th><th>Jadwal</th><th>Total</th><th>Pembayaran</th></tr></thead><tbody>
<?php foreach ($antri as $r): ?><tr><td><a href="<?= url('admin/pengajuan.php') ?>"><b><?= e($r['kode_reservasi']) ?></b></a></td><td><?= e($r['nama_pemesan']) ?></td><td><?= e($r['nama_lapangan']) ?></td>
<td><?= e(tgl_pendek($r['tanggal'])) ?><small><?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?></small></td><td><?= rupiah($r['total_biaya']) ?></td><td><?= badge_status($r['status_bayar'] ?? 'Menunggu Verifikasi') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
