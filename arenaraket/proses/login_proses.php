<?php
require_once __DIR__ . '/../includes/auth.php';
csrf_check();
$email = trim($_POST['email'] ?? '');
$pass  = $_POST['password'] ?? '';
$_SESSION['email_lama'] = $email;

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
    flash('err', 'Format email tidak valid atau kata sandi kosong.'); redirect('login.php');
}
$q = db()->prepare('SELECT * FROM users WHERE email = ?');
$q->execute([$email]);
$u = $q->fetch();
if (!$u || !password_verify($pass, $u['password_hash'])) {
    usleep(300000); // memperlambat tebakan kata sandi
    flash('err', 'Email atau kata sandi salah.'); redirect('login.php');
}
if ($u['status_akun'] !== 'Aktif') {
    flash('err', 'Akun Anda tidak aktif. Hubungi admin.'); redirect('login.php');
}
if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
    db()->prepare('UPDATE users SET password_hash = ? WHERE id_user = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id_user']]);
}
unset($_SESSION['email_lama']);
login_user($u);
redirect(dashboard_url($u['role']));
