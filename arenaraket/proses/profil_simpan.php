<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan', 'Admin', 'Manajer']);
csrf_check();
$balik = $u['role'] === 'Admin' ? 'admin/profil.php' : ($u['role'] === 'Manajer' ? 'manajer/profil.php' : 'pelanggan/profil.php');
$aksi = $_POST['aksi'] ?? '';
$pdo = db();
if ($aksi === 'data') {
    $nama = trim($_POST['nama'] ?? ''); $tel = trim($_POST['telepon'] ?? '');
    if ($nama === '' || mb_strlen($nama) > 100) flash('err', 'Nama wajib diisi (maks. 100 karakter).');
    elseif ($tel !== '' && !preg_match('/^[0-9+ ]{9,20}$/', $tel)) flash('err', 'Nomor telepon tidak valid.');
    else {
        $pdo->prepare('UPDATE users SET nama_lengkap = ?, no_telepon = ? WHERE id_user = ?')->execute([$nama, $tel ?: null, $u['id']]);
        $_SESSION['user']['nama'] = $nama;
        flash('ok', 'Profil diperbarui.');
    }
} elseif ($aksi === 'sandi') {
    $q = $pdo->prepare('SELECT password_hash FROM users WHERE id_user = ?'); $q->execute([$u['id']]);
    $lama = $_POST['lama'] ?? ''; $baru = $_POST['baru'] ?? ''; $baru2 = $_POST['baru2'] ?? '';
    if (!password_verify($lama, (string) $q->fetchColumn())) flash('err', 'Kata sandi saat ini salah.');
    elseif (strlen($baru) < 8) flash('err', 'Kata sandi baru minimal 8 karakter.');
    elseif ($baru !== $baru2) flash('err', 'Konfirmasi kata sandi baru tidak sama.');
    elseif ($baru === $lama) flash('err', 'Kata sandi baru harus berbeda dari yang lama.');
    else {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id_user = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('ok', 'Kata sandi berhasil diganti.');
    }
}
redirect($balik);
