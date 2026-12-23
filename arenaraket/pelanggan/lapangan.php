<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$judul = 'Data Lapangan'; $aktif = 'lapangan';
$kat = (int) ($_GET['kategori'] ?? 0);
$daftar = lapangan_daftar("l.status_lapangan <> 'Nonaktif'" . ($kat ? ' AND l.id_kategori = ' . $kat : ''));
$sub = 'Informasi fasilitas dan tarif sewa per jam.';
$aksi = '<a class="btn ghost" href="' . url('pelanggan/jadwal.php') . '">Lihat jadwal →</a>';
include __DIR__ . '/../includes/header.php';
?>
<form class="filters" method="get">
  <div><label>Jenis olahraga</label><select name="kategori" onchange="this.form.submit()">
    <option value="0">Semua olahraga</option>
    <?php foreach (kategori_semua() as $k): ?><option value="<?= $k['id_kategori'] ?>" <?= $kat === (int) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
  </select></div>
</form>
<div class="card flat"><div class="table-wrap"><table class="tbl">
  <thead><tr><th>Nama lapangan</th><th>Jenis olahraga</th><th>Lokasi</th><th>Fasilitas</th><th>Tarif / jam</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($daftar as $l): ?>
    <tr><td><b><?= e($l['nama_lapangan']) ?></b><small><?= e($l['kode_lapangan']) ?></small></td><td><?= e($l['nama_kategori']) ?></td><td><?= e($l['lokasi'] ?? '-') ?></td>
    <td><?= e($l['fasilitas'] ?? '-') ?></td><td><b><?= rupiah($l['tarif_per_jam']) ?></b><small>/ jam</small></td><td><?= badge_status($l['status_lapangan'] === 'Aktif' ? 'Aktif' : $l['status_lapangan']) ?></td>
    <td class="actions"><a class="btn ghost sm" href="<?= url('pelanggan/detail_lapangan.php?id=' . $l['id_lapangan']) ?>">Detail</a>
      <?php if ($l['status_lapangan'] === 'Aktif'): ?><a class="btn sm" href="<?= url('pelanggan/reservasi_form.php?lapangan=' . $l['id_lapangan']) ?>">Pesan</a><?php endif; ?></td></tr>
  <?php endforeach; if (!$daftar): ?><tr><td colspan="7" class="empty">Tidak ada lapangan.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
