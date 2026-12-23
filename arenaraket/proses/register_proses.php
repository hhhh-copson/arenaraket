<?php
require_once __DIR__ . '/../includes/auth.php';
csrf_check();
$nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $tel = trim($_POST['telepon'] ?? '');
$p1 = $_POST['password'] ?? ''; $p2 = $_POST['password2'] ?? '';
$_SESSION['reg_lama'] = ['nama' => $nama, 'email' => $email, 'telepon' => $tel];
$err = null;
if ($nama === '' || mb_strlen($nama) > 100) $err = 'Nama wajib diisi (maksimal 100 karakter).';
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
elseif (!preg_match('/^[0-9+ ]{9,20}$/', $tel)) $err = 'Nomor telepon tidak valid.';
elseif (strlen($p1) < 8) $err = 'Kata sandi minimal 8 karakter.';
elseif ($p1 !== $p2) $err = 'Konfirmasi kata sandi tidak sama.';
if (!$err) {
    $q = db()->prepare('SELECT 1 FROM users WHERE email = ?'); $q->execute([$email]);
    if ($q->fetchColumn()) $err = 'Email sudah terdaftar.';
}
if ($err) { flash('err', $err); redirect('register.php'); }
db()->prepare("INSERT INTO users (nama_lengkap, email, no_telepon, password_hash, role) VALUES (?,?,?,?, 'Pelanggan')")
    ->execute([$nama, $email, $tel, password_hash($p1, PASSWORD_DEFAULT)]);
unset($_SESSION['reg_lama']);
$_SESSION['email_lama'] = $email;
flash('ok', 'Akun berhasil dibuat. Silakan masuk.');
redirect('login.php');
