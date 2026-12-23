<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
csrf_check();
$id = (int) ($_POST['id_reservasi'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$catatan = trim($_POST['catatan'] ?? '');
$r = reservasi_satu($id);
if (!$r || !in_array($aksi, ['teruskan', 'tolak'], true)) { flash('err', 'Data tidak valid.'); redirect('admin/pengajuan.php'); }
if ($r['status'] !== 'Menunggu' || $r['tahap_proses'] !== 'Pemeriksaan Admin') { flash('err', 'Pengajuan ini tidak lagi berada pada tahap pemeriksaan admin.'); redirect('admin/pengajuan.php'); }
$pdo = db();
if ($aksi === 'teruskan') {
    if (($r['status_bayar'] ?? '') !== 'Terverifikasi') { flash('err', 'Verifikasi pembayaran terlebih dahulu sebelum meneruskan.'); redirect('admin/pengajuan.php'); }
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE reservasi SET tahap_proses = 'Keputusan Manajer' WHERE id_reservasi = ?")->execute([$id]);
    $pdo->prepare("INSERT INTO persetujuan (id_reservasi, id_user, tahap, keputusan, catatan) VALUES (?,?, 'Admin', 'Diteruskan', ?)")->execute([$id, $u['id'], $catatan ?: null]);
    log_riwayat($id, $u['id'], 'Menunggu', 'Menunggu', 'Diperiksa admin dan diteruskan ke Manajer' . ($catatan ? ': ' . $catatan : ''));
    notify_role('Manajer', $id, 'Menunggu persetujuan', "{$r['kode_reservasi']} ({$r['nama_pemesan']}, {$r['nama_lapangan']}, " . tgl_pendek($r['tanggal']) . ' ' . jam($r['jam_mulai']) . '–' . jam($r['jam_selesai']) . ') menunggu keputusan Anda.');
    notify((int) $r['id_user'], $id, 'Pengajuan diteruskan', "Reservasi {$r['kode_reservasi']} lolos pemeriksaan admin dan menunggu keputusan manajer.");
    $pdo->commit();
    flash('ok', "{$r['kode_reservasi']} diteruskan ke Manajer.");
} else {
    if (mb_strlen($catatan) < 3) { flash('err', 'Catatan wajib diisi saat menolak pengajuan.'); redirect('admin/pengajuan.php'); }
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE reservasi SET status = 'Ditolak', tahap_proses = 'Selesai Diproses' WHERE id_reservasi = ?")->execute([$id]);
    $pdo->prepare("INSERT INTO persetujuan (id_reservasi, id_user, tahap, keputusan, catatan) VALUES (?,?, 'Admin', 'Ditolak', ?)")->execute([$id, $u['id'], $catatan]);
    log_riwayat($id, $u['id'], 'Menunggu', 'Ditolak', 'Ditolak admin: ' . $catatan);
    notify((int) $r['id_user'], $id, 'Pengajuan ditolak', "Reservasi {$r['kode_reservasi']} ditolak admin. Catatan: $catatan");
    $pdo->commit();
    flash('ok', "{$r['kode_reservasi']} ditolak.");
}
redirect('admin/pengajuan.php');
