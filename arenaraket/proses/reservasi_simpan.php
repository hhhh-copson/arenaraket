<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
csrf_check();

$id_lap  = (int) ($_POST['id_lapangan'] ?? 0);
$tanggal = $_POST['tanggal'] ?? '';
$jam_in  = $_POST['jam_mulai'] ?? '';
$durasi  = (int) ($_POST['durasi'] ?? 0);
$perlu   = trim($_POST['keperluan'] ?? '');
$metode  = $_POST['metode'] ?? '';
$h_mulai = (int) substr($jam_in, 0, 2);
$balik   = 'pelanggan/reservasi_form.php?lapangan=' . $id_lap . '&tanggal=' . urlencode($tanggal) . '&jam=' . $h_mulai;

function gagal(string $pesan, string $balik) { flash('err', $pesan); redirect($balik); }

$q = db()->prepare("SELECT * FROM lapangan WHERE id_lapangan = ? AND status_lapangan = 'Aktif'");
$q->execute([$id_lap]);
$lap = $q->fetch();
if (!$lap) gagal('Lapangan tidak tersedia untuk dipesan.', 'pelanggan/reservasi_form.php');

$min = date('Y-m-d'); $max = date('Y-m-d', strtotime('+' . HARI_MAKS . ' days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !strtotime($tanggal)) gagal('Tanggal tidak valid.', $balik);
if ($tanggal < $min) gagal('Tanggal lampau tidak diterima.', $balik);
if ($tanggal > $max) gagal('Pemesanan maksimal ' . HARI_MAKS . ' hari ke depan.', $balik);
if (!preg_match('/^\d{2}:\d{2}/', $jam_in) || $h_mulai < JAM_BUKA || $h_mulai >= JAM_TUTUP) gagal('Jam mulai di luar jam operasional.', $balik);
if ($durasi < DURASI_MIN || $durasi > DURASI_MAX) gagal('Durasi harus ' . DURASI_MIN . ' sampai ' . DURASI_MAX . ' jam.', $balik);
if ($h_mulai + $durasi > JAM_TUTUP) gagal('Jam selesai tidak boleh melewati ' . sprintf('%02d.00', JAM_TUTUP) . '.', $balik);
if (strtotime($tanggal . ' ' . pad_jam($h_mulai)) <= time()) gagal('Jam mulai sudah lewat.', $balik);
if (!in_array($metode, ['Transfer Bank', 'QRIS', 'Tunai'], true)) gagal('Metode pembayaran tidak valid.', $balik);
if (mb_strlen($perlu) > 255) gagal('Keperluan maksimal 255 karakter.', $balik);

$mulai = pad_jam($h_mulai); $selesai = pad_jam($h_mulai + $durasi);
$total = (float) $lap['tarif_per_jam'] * $durasi;

// bukti pembayaran
$bukti = null;
if ($metode !== 'Tunai') {
    [$ok, $hasil] = simpan_upload($_FILES['bukti'] ?? ['error' => UPLOAD_ERR_NO_FILE], UPLOAD_BUKTI, MIME_BUKTI, 'bukti');
    if (!$ok) gagal('Bukti pembayaran: ' . $hasil, $balik);
    $bukti = $hasil;
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $pdo->prepare('SELECT id_lapangan FROM lapangan WHERE id_lapangan = ? FOR UPDATE')->execute([$id_lap]);
    if (bentrok($id_lap, $tanggal, $mulai, $selesai)) throw new RuntimeException('bentrok');
    $kode = kode_reservasi();
    $pdo->prepare("INSERT INTO reservasi (kode_reservasi, id_user, id_lapangan, tanggal, jam_mulai, jam_selesai, durasi_jam, keperluan, total_biaya)
                   VALUES (?,?,?,?,?,?,?,?,?)")->execute([$kode, $u['id'], $id_lap, $tanggal, $mulai, $selesai, $durasi, $perlu ?: null, $total]);
    $id_res = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO pembayaran (id_reservasi, metode, jumlah_bayar, bukti_bayar) VALUES (?,?,?,?)")->execute([$id_res, $metode, $total, $bukti]);
    log_riwayat($id_res, $u['id'], null, 'Menunggu', 'Pengajuan reservasi dikirim pelanggan');
    notify($u['id'], $id_res, 'Pengajuan terkirim', "Reservasi $kode untuk {$lap['nama_lapangan']} pada " . tgl_pendek($tanggal) . ' ' . jam($mulai) . '–' . jam($selesai) . ' menunggu pemeriksaan admin.');
    notify_role('Admin', $id_res, 'Pengajuan baru', "$kode dari {$u['nama']}: {$lap['nama_lapangan']}, " . tgl_pendek($tanggal) . ' ' . jam($mulai) . '–' . jam($selesai) . '. Mohon periksa pembayaran.');
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($bukti && is_file(UPLOAD_BUKTI . $bukti)) unlink(UPLOAD_BUKTI . $bukti);
    $konflik = $ex instanceof RuntimeException || ($ex instanceof PDOException && ($ex->errorInfo[0] ?? '') === '45000');
    gagal($konflik ? 'Jadwal bentrok dengan reservasi lain. Silakan pilih jam lain.' : 'Terjadi kesalahan saat menyimpan reservasi.', $balik);
}
flash('ok', "Pengajuan $kode berhasil dikirim dan menunggu persetujuan.");
redirect('pelanggan/status_reservasi.php');
