<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$id = (int) ($_GET['id'] ?? 0);
$res = lapangan_daftar('l.id_lapangan = ?', [$id]);
if (!$res) { flash('err', 'Lapangan tidak ditemukan.'); redirect('pelanggan/lapangan.php'); }
$l = $res[0];
$min = date('Y-m-d'); $max = date('Y-m-d', strtotime('+' . HARI_MAKS . ' days'));
$tanggal = $_GET['tanggal'] ?? $min;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !strtotime($tanggal) || $tanggal < $min || $tanggal > $max) $tanggal = $min;
$f = db()->prepare('SELECT f.nama_fasilitas, d.jumlah FROM detail_fasilitas d JOIN fasilitas f ON f.id_fasilitas = d.id_fasilitas WHERE d.id_lapangan = ? ORDER BY f.nama_fasilitas');
$f->execute([$id]); $fasilitas = $f->fetchAll();
$judul = $l['nama_lapangan']; $aktif = 'lapangan';
$sub = $l['nama_kategori'] . ' · ' . ($l['lokasi'] ?? '');
$aksi = $l['status_lapangan'] === 'Aktif' ? '<a class="btn" href="' . url('pelanggan/reservasi_form.php?lapangan=' . $id) . '">Reservasi lapangan ini</a>' : '';
include __DIR__ . '/../includes/header.php';
?>
<div class="layout2">
  <div>
    <div class="card">
      <?php if ($l['foto']): ?><img src="<?= url('assets/uploads/foto_lapangan/' . rawurlencode($l['foto'])) ?>" alt="" style="width:100%;max-height:300px;object-fit:cover;border-radius:12px;margin-bottom:14px"><?php endif; ?>
      <p><?= e($l['deskripsi'] ?: 'Belum ada deskripsi.') ?></p>
      <div class="kv"><div><small>Kode</small><b><?= e($l['kode_lapangan']) ?></b></div><div><small>Kapasitas pemain</small><b><?= (int) $l['kapasitas_pemain'] ?> orang</b></div>
      <div><small>Permukaan</small><b><?= e($l['jenis_permukaan'] ?: '-') ?></b></div><div><small>Status</small><b><?= badge_status($l['status_lapangan']) ?></b></div></div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Jadwal</h2>
        <form class="filters" method="get" style="margin:0"><input type="hidden" name="id" value="<?= $id ?>"><input type="date" name="tanggal" value="<?= e($tanggal) ?>" min="<?= $min ?>" max="<?= $max ?>" onchange="this.form.submit()"></form></div>
      <p class="muted small"><?= e(tgl($tanggal, true)) ?></p><?php include __DIR__ . '/../includes/slot_view.php'; ?>
    </div>
  </div>
  <div class="card summary"><h2>Tarif & fasilitas</h2><div class="total"><?= rupiah($l['tarif_per_jam']) ?><small class="muted" style="font-size:13px;font-weight:400"> / jam</small></div>
    <h3>Fasilitas</h3>
    <?php if (!$fasilitas): ?><p class="muted">Belum ada data fasilitas.</p><?php else: ?><dl><?php foreach ($fasilitas as $x): ?><div><dt><?= e($x['nama_fasilitas']) ?></dt><dd>× <?= (int) $x['jumlah'] ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
