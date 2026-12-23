<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Manajer']);
csrf_check();
$id = (int) ($_POST['id_reservasi'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$catatan = trim($_POST['catatan'] ?? '');
$r = reservasi_satu($id);
if (!$r || !in_array($aksi, ['setujui', 'tolak'], true)) { flash('err', 'Data tidak valid.'); redirect('manajer/persetujuan.php'); }
if ($r['status'] !== 'Menunggu' || $r['tahap_proses'] !== 'Keputusan Manajer') { flash('err', 'Pengajuan ini tidak berada pada tahap keputusan manajer.'); redirect('manajer/persetujuan.php'); }
if ($aksi === 'tolak' && mb_strlen($catatan) < 3) { flash('err', 'Catatan wajib diisi saat menolak.'); redirect('manajer/persetujuan.php'); }
$baru = $aksi === 'setujui' ? 'Disetujui' : 'Ditolak';
$pdo = db();
$pdo->beginTransaction();
$pdo->prepare("UPDATE reservasi SET status = ?, tahap_proses = 'Selesai Diproses' WHERE id_reservasi = ?")->execute([$baru, $id]);
$pdo->prepare("INSERT INTO persetujuan (id_reservasi, id_user, tahap, keputusan, catatan) VALUES (?,?, 'Manajer', ?, ?)")->execute([$id, $u['id'], $baru, $catatan ?: null]);
log_riwayat($id, $u['id'], 'Menunggu', $baru, $catatan ?: ($baru === 'Disetujui' ? 'Disetujui manajer' : null));
notify((int) $r['id_user'], $id, "Reservasi $baru", $baru === 'Disetujui'
    ? "Reservasi {$r['kode_reservasi']} disetujui. Sampai jumpa di {$r['nama_lapangan']}, " . tgl_pendek($r['tanggal']) . ' ' . jam($r['jam_mulai']) . '.'
    : "Reservasi {$r['kode_reservasi']} ditolak manajer. Catatan: $catatan");
notify_role('Admin', $id, "Reservasi $baru", "{$r['kode_reservasi']} telah $baru oleh manajer.");
$pdo->commit();
flash('ok', "{$r['kode_reservasi']} berhasil $baru.");
redirect('manajer/persetujuan.php');
