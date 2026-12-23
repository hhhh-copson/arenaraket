<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
csrf_check();
$pdo = db(); $aksi = $_POST['aksi'] ?? '';
if ($aksi === 'tambah') {
    $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $tel = trim($_POST['telepon'] ?? ''); $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
    $err = null;
    if ($nama === '' || mb_strlen($nama) > 100) $err = 'Nama wajib diisi (maks. 100 karakter).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif ($tel !== '' && !preg_match('/^[0-9+ ]{9,20}$/', $tel)) $err = 'Nomor telepon tidak valid.';
    elseif (!in_array($role, ['Pelanggan', 'Admin', 'Manajer'], true)) $err = 'Peran tidak valid.';
    elseif (strlen($pw) < 8) $err = 'Kata sandi minimal 8 karakter.';
    if (!$err) {
        try {
            $pdo->prepare('INSERT INTO users (nama_lengkap, email, no_telepon, password_hash, role) VALUES (?,?,?,?,?)')->execute([$nama, $email, $tel ?: null, password_hash($pw, PASSWORD_DEFAULT), $role]);
            flash('ok', 'Pengguna ditambahkan.');
        } catch (PDOException $ex) { $err = 'Email sudah terdaftar.'; }
    }
    if ($err) flash('err', $err);
} elseif ($aksi === 'status' || $aksi === 'reset') {
    $id = (int) ($_POST['id_user'] ?? 0);
    $q = $pdo->prepare('SELECT * FROM users WHERE id_user = ?'); $q->execute([$id]); $t = $q->fetch();
    if (!$t) flash('err', 'Pengguna tidak ditemukan.');
    elseif ($id === $u['id']) flash('err', 'Tidak dapat mengubah akun Anda sendiri dari sini.');
    elseif ($aksi === 'status') {
        $baru = $t['status_akun'] === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $pdo->prepare('UPDATE users SET status_akun = ? WHERE id_user = ?')->execute([$baru, $id]);
        flash('ok', "Akun {$t['nama_lengkap']} sekarang $baru.");
    } else {
        $pw = substr(strtr(base64_encode(random_bytes(9)), '+/=', 'xyz'), 0, 10);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id_user = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
        $_SESSION['sandi_baru'] = [$t['email'], $pw];
        flash('ok', 'Kata sandi direset.');
    }
}
redirect('admin/pengguna.php');
