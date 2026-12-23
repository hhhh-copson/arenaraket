<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan']);
csrf_check();
$id = (int) ($_POST['id_reservasi'] ?? 0);
$alasan = trim($_POST['alasan'] ?? '');
$r = reservasi_satu($id);
if (!$r || (int) $r['id_user'] !== $u['id']) { flash('err', 'Reservasi tidak ditemukan.'); redirect('pelanggan/status_reservasi.php'); }
[$boleh, $pesan] = bisa_batal($r);
if (!$boleh) { flash('err', $pesan ?: 'Reservasi ini tidak dapat dibatalkan.'); redirect('pelanggan/status_reservasi.php'); }
if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 255) { flash('err', 'Alasan pembatalan wajib diisi (5–255 karakter).'); redirect('pelanggan/status_reservasi.php'); }

$pdo = db();
$pdo->beginTransaction();
$pdo->prepare("UPDATE reservasi SET status = 'Dibatalkan', tahap_proses = 'Selesai Diproses', alasan_pembatalan = ? WHERE id_reservasi = ? AND status IN ('Menunggu','Disetujui')")->execute([$alasan, $id]);
log_riwayat($id, $u['id'], $r['status'], 'Dibatalkan', $alasan);
notify($u['id'], $id, 'Reservasi dibatalkan', "Reservasi {$r['kode_reservasi']} dibatalkan. Slot kembali tersedia.");
notify_role('Admin', $id, 'Reservasi dibatalkan', "{$r['kode_reservasi']} dibatalkan oleh {$u['nama']}. Alasan: $alasan");
if ($r['status'] === 'Disetujui' || $r['tahap_proses'] === 'Keputusan Manajer') notify_role('Manajer', $id, 'Reservasi dibatalkan', "{$r['kode_reservasi']} dibatalkan oleh {$u['nama']}.");
$pdo->commit();
flash('ok', "Reservasi {$r['kode_reservasi']} berhasil dibatalkan.");
redirect('pelanggan/status_reservasi.php');
