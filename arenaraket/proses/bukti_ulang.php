<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
csrf_check();
$id = (int) ($_POST['id_reservasi'] ?? 0);
$r = reservasi_satu($id);
$balik = 'pelanggan/status_reservasi.php';
if (!$r || (int) $r['id_user'] !== $u['id'] || !$r['id_pembayaran']) { flash('err', 'Reservasi tidak ditemukan.'); redirect($balik); }
if ($r['status'] !== 'Menunggu' || $r['tahap_proses'] !== 'Pemeriksaan Admin' || $r['status_bayar'] === 'Terverifikasi') {
    flash('err', 'Bukti pembayaran tidak dapat diganti pada tahap ini.'); redirect($balik);
}
[$ok, $hasil] = simpan_upload($_FILES['bukti'] ?? ['error' => UPLOAD_ERR_NO_FILE], UPLOAD_BUKTI, MIME_BUKTI, 'bukti');
if (!$ok) { flash('err', 'Bukti pembayaran: ' . $hasil); redirect($balik); }
$pdo = db();
$pdo->prepare("UPDATE pembayaran SET bukti_bayar = ?, status_bayar = 'Menunggu Verifikasi', id_verifikator = NULL, waktu_verifikasi = NULL WHERE id_pembayaran = ?")->execute([$hasil, $r['id_pembayaran']]);
if ($r['bukti_bayar'] && is_file(UPLOAD_BUKTI . $r['bukti_bayar'])) unlink(UPLOAD_BUKTI . $r['bukti_bayar']);
log_riwayat($id, $u['id'], 'Menunggu', 'Menunggu', 'Bukti pembayaran diunggah ulang oleh pelanggan');
notify_role('Admin', $id, 'Bukti pembayaran diunggah ulang', "{$r['kode_reservasi']} dari {$u['nama']}: mohon verifikasi bukti pembayaran yang baru.");
flash('ok', 'Bukti pembayaran baru terkirim dan menunggu verifikasi admin.');
redirect($balik);
