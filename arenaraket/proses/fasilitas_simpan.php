<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
csrf_check();
$pdo = db(); $aksi = $_POST['aksi'] ?? '';
try {
    if ($aksi === 'tambah') {
        $n = trim($_POST['nama'] ?? '');
        if ($n === '' || mb_strlen($n) > 100) throw new RuntimeException('Nama fasilitas wajib diisi (maks. 100 karakter).');
        $pdo->prepare('INSERT INTO fasilitas (nama_fasilitas, deskripsi) VALUES (?,?)')->execute([$n, trim($_POST['deskripsi'] ?? '') ?: null]);
        flash('ok', 'Fasilitas ditambahkan.');
    } elseif ($aksi === 'hapus') {
        $pdo->prepare('DELETE FROM fasilitas WHERE id_fasilitas = ?')->execute([(int) ($_POST['id_fasilitas'] ?? 0)]);
        flash('ok', 'Fasilitas dihapus.');
    } elseif ($aksi === 'atur') {
        $j = max(1, min(999, (int) ($_POST['jumlah'] ?? 1)));
        $pdo->prepare('INSERT INTO detail_fasilitas (id_lapangan, id_fasilitas, jumlah) VALUES (?,?,?) ON DUPLICATE KEY UPDATE jumlah = VALUES(jumlah)')
            ->execute([(int) ($_POST['id_lapangan'] ?? 0), (int) ($_POST['id_fasilitas'] ?? 0), $j]);
        flash('ok', 'Fasilitas lapangan disimpan.');
    } elseif ($aksi === 'lepas') {
        $pdo->prepare('DELETE FROM detail_fasilitas WHERE id_detail = ?')->execute([(int) ($_POST['id_detail'] ?? 0)]);
        flash('ok', 'Fasilitas dilepas dari lapangan.');
    }
} catch (RuntimeException $ex) { flash('err', $ex->getMessage());
} catch (PDOException $ex) { flash('err', ($ex->errorInfo[1] ?? 0) == 1062 ? 'Nama fasilitas sudah ada.' : 'Data tidak dapat diproses.'); }
redirect('admin/fasilitas.php');
