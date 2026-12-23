<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
$judul = 'Buat Reservasi'; $aktif = 'reservasi';
$min = date('Y-m-d'); $max = date('Y-m-d', strtotime('+' . HARI_MAKS . ' days'));
$lapangan = lapangan_daftar("l.status_lapangan = 'Aktif'");
$pilih = (int) ($_GET['lapangan'] ?? ($lapangan[0]['id_lapangan'] ?? 0));
$tanggal = $_GET['tanggal'] ?? $min;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !strtotime($tanggal) || $tanggal < $min || $tanggal > $max) $tanggal = $min;
$jam_awal = (int) ($_GET['jam'] ?? 0);
$sub = 'Lengkapi detail penyewaan dan jadwal bermain Anda. Reservasi membutuhkan persetujuan pengelola.';
$aksi = '<a class="btn ghost" href="' . url('pelanggan/jadwal.php') . '">Lihat jadwal</a>';
include __DIR__ . '/../includes/header.php';
if (!$lapangan) { echo '<div class="card empty">Belum ada lapangan aktif.</div>'; include __DIR__ . '/../includes/footer.php'; exit; }
?>
<form method="post" action="<?= url('proses/reservasi_simpan.php') ?>" enctype="multipart/form-data" id="form-reservasi"
      data-buka="<?= JAM_BUKA ?>" data-tutup="<?= JAM_TUTUP ?>" data-cek="<?= url('proses/cek_ketersediaan.php') ?>" data-jam-awal="<?= $jam_awal ?>">
  <?= csrf_field() ?>
  <div class="layout2">
    <div class="card">
      <h2>Detail reservasi</h2><p class="muted" style="margin-bottom:18px">Pastikan jadwal dan lapangan sudah sesuai.</p>
      <div class="grid2">
        <div class="field"><label>Pemesan</label><input type="text" value="<?= e($u['nama']) ?>" disabled></div>
        <div class="field"><label for="id_lapangan">Pilihan lapangan *</label>
          <select name="id_lapangan" id="id_lapangan" required>
            <?php foreach ($lapangan as $l): ?><option value="<?= $l['id_lapangan'] ?>" data-tarif="<?= (float) $l['tarif_per_jam'] ?>" data-nama="<?= e($l['nama_lapangan']) ?>" <?= $pilih === (int) $l['id_lapangan'] ? 'selected' : '' ?>>
              <?= e($l['nama_lapangan']) ?> — <?= e($l['lokasi'] ?? $l['nama_kategori']) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field"><label for="tanggal">Tanggal penyewaan *</label><input type="date" name="tanggal" id="tanggal" value="<?= e($tanggal) ?>" min="<?= $min ?>" max="<?= $max ?>" required>
          <div class="hint">Dapat dipesan sampai <?= HARI_MAKS ?> hari ke depan.</div></div>
        <div class="field"><label for="jam_mulai">Jam mulai *</label><select name="jam_mulai" id="jam_mulai" required></select><div class="hint" id="info-slot"></div></div>
        <div class="field"><label for="durasi">Durasi sewa *</label><select name="durasi" id="durasi" required>
          <?php for ($d = DURASI_MIN; $d <= DURASI_MAX; $d++): ?><option value="<?= $d ?>"><?= $d ?> jam</option><?php endfor; ?></select></div>
        <div class="field"><label for="keperluan">Keperluan / catatan</label><input type="text" name="keperluan" id="keperluan" maxlength="255" placeholder="Contoh: latihan rutin, 4 pemain"></div>
      </div>
      <h2 style="margin-top:10px">Pembayaran</h2><p class="muted" style="margin-bottom:14px">Admin akan memverifikasi bukti pembayaran sebelum pengajuan diteruskan.</p>
      <div class="grid2">
        <div class="field"><label for="metode">Metode pembayaran *</label><select name="metode" id="metode" required>
          <option>Transfer Bank</option><option>QRIS</option><option>Tunai</option></select></div>
        <div class="field" id="box-bukti"><label for="bukti">Bukti pembayaran *</label><input type="file" name="bukti" id="bukti" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
          <div class="hint">JPG, PNG, atau PDF, maksimum 2 MB. Untuk metode Tunai, bukti tidak wajib.</div></div>
      </div>
    </div>
    <div class="card summary">
      <h2>Ringkasan pemesanan</h2><p class="muted">Pastikan detail reservasi sudah sesuai.</p>
      <dl style="margin:12px 0"><div><dt>Lapangan</dt><dd id="s-lap">-</dd></div><div><dt>Tarif</dt><dd id="s-tarif">-</dd></div>
        <div><dt>Tanggal</dt><dd id="s-tgl">-</dd></div><div><dt>Waktu</dt><dd id="s-waktu">-</dd></div></dl>
      <div class="muted small">Total biaya</div><div class="total" id="s-total">Rp 0</div>
      <div class="note">Slot akan diperiksa kembali saat Anda mengonfirmasi. Reservasi membutuhkan persetujuan pengelola.</div>
      <button class="btn" style="width:100%;justify-content:center;margin-top:14px;padding:13px" id="btn-kirim">Ajukan reservasi</button>
    </div>
  </div>
</form>
<?php $js_tambahan = '<script src="' . url('assets/js/reservasi.js') . '"></script>'; include __DIR__ . '/../includes/footer.php'; ?>
