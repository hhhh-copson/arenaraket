<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$semua = reservasi_ambil('r.id_user = ?', [$u['id']]);
if (isset($_GET['csv'])) {
    $b = [['Kode', 'Lapangan', 'Tanggal', 'Mulai', 'Selesai', 'Durasi (jam)', 'Total', 'Status', 'Pembayaran']];
    foreach ($semua as $r) $b[] = [$r['kode_reservasi'], $r['nama_lapangan'], $r['tanggal'], jam($r['jam_mulai']), jam($r['jam_selesai']), $r['durasi_jam'], $r['total_biaya'], $r['status'], $r['status_bayar']];
    csv_unduh('riwayat-reservasi-' . date('Ymd') . '.csv', $b);
}
$judul = 'Riwayat Penyewaan'; $aktif = 'riwayat';
$hit = ['total' => count($semua), 'ok' => 0, 'tunggu' => 0, 'tolak' => 0];
foreach ($semua as $r) { if (in_array($r['status'], ['Disetujui', 'Selesai'])) $hit['ok']++; elseif ($r['status'] === 'Menunggu') $hit['tunggu']++; elseif ($r['status'] === 'Ditolak') $hit['tolak']++; }
$sub = 'Lihat semua aktivitas dan status reservasi yang pernah dibuat.';
$aksi = '<a class="btn ghost" href="?csv=1">Unduh laporan CSV ↓</a>';
include __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat"><small>Total reservasi</small><b><?= $hit['total'] ?></b><span>Semua permintaan</span></div>
  <div class="stat"><small>Disetujui / selesai</small><b><?= $hit['ok'] ?></b><span>Reservasi aktif dan selesai</span></div>
  <div class="stat"><small>Menunggu</small><b><?= $hit['tunggu'] ?></b><span>Perlu persetujuan</span></div>
  <div class="stat"><small>Ditolak</small><b><?= $hit['tolak'] ?></b><span>Permintaan tidak disetujui</span></div>
</div>
<div class="card flat"><div style="padding:18px 22px 0"><h2>Semua riwayat</h2><p class="muted">Informasi tanggal, lapangan, durasi, biaya, dan status reservasi.</p></div>
<?php if (!$semua): ?><div class="empty">Belum ada riwayat.</div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Penyewa</th><th>Lapangan</th><th>Tanggal</th><th>Waktu</th><th>Total</th><th>Status</th></tr></thead><tbody>
<?php foreach ($semua as $r): ?>
  <tr><td><b><?= e($u['nama']) ?></b><small><?= e($r['kode_reservasi']) ?></small></td><td><b><?= e($r['nama_lapangan']) ?></b><small><?= e($r['nama_kategori']) ?></small></td>
  <td><?= e(tgl_pendek($r['tanggal'])) ?></td><td><?= e(jam($r['jam_mulai'])) ?> · <?= (int) $r['durasi_jam'] ?> jam</td><td><?= rupiah($r['total_biaya']) ?></td>
  <td><?= badge_status($r['status']) ?>
    <?php if ($r['status'] === 'Ditolak' && $r['catatan_terakhir']): ?><small>Catatan: <?= e($r['catatan_terakhir']) ?></small><?php endif; ?>
    <?php if ($r['status'] === 'Dibatalkan' && $r['alasan_pembatalan']): ?><small>Alasan: <?= e($r['alasan_pembatalan']) ?></small><?php endif; ?>
    <details><summary>Rincian</summary><?= render_timeline((int) $r['id_reservasi']) ?></details></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
