<?php
/** Laporan reservasi bersama (Admin & Manajer). Variabel dari pemanggil: $u, $aktif. */
$judul = 'Laporan'; $sub = 'Rekap reservasi dan pendapatan berdasarkan periode.';
$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d'); $st = $_GET['status'] ?? '';
$ok_tgl = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);
if (!$ok_tgl($dari)) $dari = date('Y-m-01'); if (!$ok_tgl($sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) { flash('err', 'Rentang tanggal tidak valid: tanggal awal tidak boleh lebih besar dari tanggal akhir.'); $dari = date('Y-m-01'); $sampai = date('Y-m-d'); }
$status_ok = ['Menunggu', 'Disetujui', 'Ditolak', 'Dibatalkan', 'Selesai'];
$where = 'r.tanggal BETWEEN ? AND ?'; $par = [$dari, $sampai];
if (in_array($st, $status_ok, true)) { $where .= ' AND r.status = ?'; $par[] = $st; }
$data = reservasi_ambil($where, $par, 'r.tanggal, r.jam_mulai');
$tot = ['n' => count($data), 'ok' => 0, 'pendapatan' => 0.0, 'tolak' => 0, 'batal' => 0]; $per = [];
foreach ($data as $r) {
    $aktifres = in_array($r['status'], ['Disetujui', 'Selesai']);
    if ($aktifres) { $tot['ok']++; $tot['pendapatan'] += (float) $r['total_biaya']; }
    if ($r['status'] === 'Ditolak') $tot['tolak']++; if ($r['status'] === 'Dibatalkan') $tot['batal']++;
    $k = $r['nama_lapangan']; $per[$k] ??= ['n' => 0, 'jam' => 0, 'rp' => 0.0];
    if ($aktifres) { $per[$k]['n']++; $per[$k]['jam'] += (int) $r['durasi_jam']; $per[$k]['rp'] += (float) $r['total_biaya']; }
}
if (isset($_GET['csv'])) {
    $b = [['Kode', 'Pemesan', 'Lapangan', 'Tanggal', 'Mulai', 'Selesai', 'Durasi', 'Total', 'Status', 'Pembayaran']];
    foreach ($data as $r) $b[] = [$r['kode_reservasi'], $r['nama_pemesan'], $r['nama_lapangan'], $r['tanggal'], jam($r['jam_mulai']), jam($r['jam_selesai']), $r['durasi_jam'], $r['total_biaya'], $r['status'], $r['status_bayar']];
    csv_unduh("laporan-reservasi-$dari-sd-$sampai.csv", $b);
}
$aksi = '<a class="btn ghost" href="?' . e(http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $st, 'csv' => 1])) . '">Unduh CSV ↓</a>';
include __DIR__ . '/header.php';
?>
<form class="filters card" method="get" style="padding:16px 18px">
  <div><label>Dari tanggal</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
  <div><label>Sampai tanggal</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
  <div><label>Status</label><select name="status"><option value="">Semua</option><?php foreach ($status_ok as $s): ?><option <?= $st === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <button class="btn">Terapkan</button>
</form>
<div class="stats">
  <div class="stat"><small>Total reservasi</small><b><?= $tot['n'] ?></b><span><?= e(tgl_pendek($dari)) ?> – <?= e(tgl_pendek($sampai)) ?></span></div>
  <div class="stat"><small>Disetujui / selesai</small><b><?= $tot['ok'] ?></b><span>Reservasi berhasil</span></div>
  <div class="stat"><small>Pendapatan</small><b><?= rupiah($tot['pendapatan']) ?></b><span>Dari reservasi disetujui/selesai</span></div>
  <div class="stat"><small>Ditolak / dibatalkan</small><b><?= $tot['tolak'] ?> / <?= $tot['batal'] ?></b><span>Tidak terlaksana</span></div>
</div>
<div class="card flat"><div style="padding:18px 22px 0"><h2>Rekap per lapangan</h2></div>
<?php if (!$per): ?><div class="empty">Tidak ada data pada periode ini.</div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Lapangan</th><th>Reservasi berhasil</th><th>Total jam</th><th>Pendapatan</th></tr></thead><tbody>
<?php foreach ($per as $nama => $x): ?><tr><td><b><?= e($nama) ?></b></td><td><?= $x['n'] ?></td><td><?= $x['jam'] ?> jam</td><td><?= rupiah($x['rp']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="card flat"><div style="padding:18px 22px 0"><h2>Detail reservasi</h2></div>
<?php if ($data): ?><div class="table-wrap"><table class="tbl"><thead><tr><th>Kode</th><th>Pemesan</th><th>Lapangan</th><th>Tanggal</th><th>Waktu</th><th>Total</th><th>Status</th></tr></thead><tbody>
<?php foreach ($data as $r): ?><tr><td><?= e($r['kode_reservasi']) ?></td><td><?= e($r['nama_pemesan']) ?></td><td><?= e($r['nama_lapangan']) ?></td><td><?= e(tgl_pendek($r['tanggal'])) ?></td>
<td><?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?></td><td><?= rupiah($r['total_biaya']) ?></td><td><?= badge_status($r['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty">Tidak ada data.</div><?php endif; ?></div>
<?php include __DIR__ . '/footer.php'; ?>
