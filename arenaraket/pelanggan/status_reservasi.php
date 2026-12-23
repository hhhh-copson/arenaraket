<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$judul = 'Reservasi Saya'; $aktif = 'reservasi';
$daftar = reservasi_ambil("r.id_user = ? AND r.status IN ('Menunggu','Disetujui')", [$u['id']], 'r.tanggal, r.jam_mulai');
$sub = 'Pantau status pengajuan dan batalkan bila perlu. Pengajuan yang tidak diputuskan dalam ' . KEDALUWARSA_JAM . ' jam dibatalkan otomatis.';
$aksi = '<a class="btn" href="' . url('pelanggan/reservasi_form.php') . '">+ Buat reservasi</a>';
include __DIR__ . '/../includes/header.php';
?>
<?php if (!$daftar): ?><div class="card empty">Tidak ada reservasi aktif. <a href="<?= url('pelanggan/reservasi_form.php') ?>">Buat reservasi</a> atau lihat <a href="<?= url('pelanggan/riwayat_reservasi.php') ?>">riwayat penyewaan</a>.</div><?php endif; ?>
<?php foreach ($daftar as $r): [$boleh, $alasan_tidak] = bisa_batal($r); ?>
  <div class="res-card">
    <div class="res-top"><div><b style="font-size:16px"><?= e($r['nama_lapangan']) ?></b> <span class="muted">· <?= e($r['kode_reservasi']) ?></span></div><div><?= badge_status($r['status']) ?></div></div>
    <div class="kv">
      <div><small>Tanggal</small><b><?= e(tgl($r['tanggal'], true)) ?></b></div>
      <div><small>Waktu</small><b><?= e(jam($r['jam_mulai'])) ?>–<?= e(jam($r['jam_selesai'])) ?> (<?= (int) $r['durasi_jam'] ?> jam)</b></div>
      <div><small>Total biaya</small><b><?= rupiah($r['total_biaya']) ?></b></div>
      <div><small>Pembayaran (<?= e($r['metode'] ?? '-') ?>)</small><b><?= badge_status($r['status_bayar'] ?? 'Menunggu Verifikasi') ?></b></div>
    </div>
    <?= render_langkah($r) ?>
    <?php if ($r['status'] === 'Menunggu' && $r['tahap_proses'] === 'Pemeriksaan Admin' && ($r['status_bayar'] ?? '') === 'Ditolak'): ?>
      <form method="post" action="<?= url('proses/bukti_ulang.php') ?>" enctype="multipart/form-data" class="note" style="margin:10px 0">
        <?= csrf_field() ?><input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
        <b>Bukti pembayaran ditolak admin.</b> Unggah bukti yang benar (JPG, PNG, atau PDF, maks. 2 MB):
        <div class="actions" style="margin-top:8px"><input type="file" name="bukti" required accept=".jpg,.jpeg,.png,.pdf" style="max-width:340px"><button class="btn sm">Unggah ulang</button></div>
      </form>
    <?php endif; ?>
    <details><summary>Riwayat status</summary><?= render_timeline((int) $r['id_reservasi']) ?></details>
    <?php if ($boleh): ?>
      <form method="post" action="<?= url('proses/reservasi_batal.php') ?>" style="margin-top:12px" onsubmit="return confirm('Batalkan reservasi ini?')">
        <?= csrf_field() ?><input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
        <div class="actions"><input type="text" name="alasan" placeholder="Alasan pembatalan (wajib)" required minlength="5" maxlength="255" style="max-width:380px"><button class="btn danger sm">Batalkan reservasi</button></div>
      </form>
    <?php elseif ($alasan_tidak): ?><p class="muted small" style="margin-top:10px"><?= e($alasan_tidak) ?></p><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
