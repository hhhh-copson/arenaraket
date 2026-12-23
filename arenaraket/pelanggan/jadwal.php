<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$judul = 'Jadwal Lapangan'; $aktif = 'jadwal';
$min = date('Y-m-d'); $max = date('Y-m-d', strtotime('+' . HARI_MAKS . ' days'));
$tanggal = $_GET['tanggal'] ?? $min;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !strtotime($tanggal) || $tanggal < $min || $tanggal > $max) $tanggal = $min;
$kat = (int) ($_GET['kategori'] ?? 0);
$daftar = lapangan_daftar("l.status_lapangan = 'Aktif'" . ($kat ? ' AND l.id_kategori = ' . $kat : ''));
$sub = 'Pilih tanggal dan jenis olahraga untuk melihat ketersediaan secara langsung.';
$aksi = '<a class="btn" href="' . url('pelanggan/reservasi_form.php') . '">+ Buat reservasi</a>';
include __DIR__ . '/../includes/header.php';
?>
<div class="layout2">
  <div class="card">
    <div class="card-head"><div><h2>Jadwal penyewaan</h2><p class="muted">Pilih slot hijau untuk mulai memesan.</p></div>
      <form class="filters" method="get" style="margin:0">
        <div><select name="kategori" onchange="this.form.submit()"><option value="0">Semua olahraga</option>
          <?php foreach (kategori_semua() as $k): ?><option value="<?= $k['id_kategori'] ?>" <?= $kat === (int) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
        <div><input type="date" name="tanggal" value="<?= e($tanggal) ?>" min="<?= $min ?>" max="<?= $max ?>" onchange="this.form.submit()"></div>
      </form></div>
    <div class="muted" style="margin-bottom:6px"><b style="color:var(--tx)"><?= e(tgl($tanggal, true)) ?></b> · Slot per jam · WIB</div>
    <?php foreach ($daftar as $l): ?>
      <div class="sched-row"><div><b><?= e($l['nama_lapangan']) ?></b><div class="muted small"><?= e($l['nama_kategori']) ?> · <?= rupiah($l['tarif_per_jam']) ?>/jam</div></div>
      <div><?php include __DIR__ . '/../includes/slot_view.php'; ?></div></div>
    <?php endforeach; if (!$daftar): ?><div class="empty">Tidak ada lapangan aktif.</div><?php endif; ?>
  </div>
  <div class="card summary">
    <h2>Informasi jadwal</h2>
    <p class="muted">Reservasi menunggu pemeriksaan admin dan persetujuan manajer. Slot terkunci sejak pengajuan dikirim.</p>
    <dl style="margin:14px 0"><div><dt>Tanggal</dt><dd><?= e(tgl($tanggal)) ?></dd></div><div><dt>Waktu tersedia</dt><dd><?= sprintf('%02d.00–%02d.00', JAM_BUKA, JAM_TUTUP) ?> WIB</dd></div>
    <div><dt>Durasi</dt><dd><?= DURASI_MIN ?>–<?= DURASI_MAX ?> jam</dd></div></dl>
    <div class="legend"><span><i style="background:var(--g50)"></i>Tersedia</span><span><i style="background:#fdeceb;border-color:#f6d1ce"></i>Dipesan</span><span><i style="background:#f1f3f2"></i>Lewat / tidak tersedia</span></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
