<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
csrf_check();
$id = (int) ($_POST['id_reservasi'] ?? 0);
$kep = $_POST['keputusan'] ?? '';
$r = reservasi_satu($id);
if (!$r || !in_array($kep, ['Terverifikasi', 'Ditolak'], true) || !$r['id_pembayaran']) { flash('err', 'Data tidak valid.'); redirect('admin/pengajuan.php'); }
if ($r['status'] !== 'Menunggu' || $r['tahap_proses'] !== 'Pemeriksaan Admin') { flash('err', 'Pengajuan ini tidak lagi berada pada tahap pemeriksaan admin.'); redirect('admin/pengajuan.php'); }
db()->prepare('UPDATE pembayaran SET status_bayar = ?, id_verifikator = ?, waktu_verifikasi = NOW() WHERE id_pembayaran = ?')->execute([$kep, $u['id'], $r['id_pembayaran']]);
notify((int) $r['id_user'], $id, $kep === 'Terverifikasi' ? 'Pembayaran terverifikasi' : 'Bukti pembayaran ditolak',
    $kep === 'Terverifikasi' ? "Pembayaran reservasi {$r['kode_reservasi']} telah diverifikasi admin." : "Bukti pembayaran reservasi {$r['kode_reservasi']} ditolak. Unggah ulang bukti yang benar di menu Reservasi Saya.");
flash('ok', "Pembayaran {$r['kode_reservasi']}: $kep.");
redirect('admin/pengajuan.php');
