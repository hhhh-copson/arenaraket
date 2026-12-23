<?php
require_once __DIR__ . '/../includes/auth.php';
csrf_check();
$email = trim($_POST['email'] ?? '');
if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $q = db()->prepare("SELECT id_user, nama_lengkap FROM users WHERE email = ? AND status_akun = 'Aktif'");
    $q->execute([$email]);
    if ($x = $q->fetch()) {
        $judul = 'Permintaan reset kata sandi';
        $d = db()->prepare("SELECT 1 FROM notifikasi WHERE judul = ? AND pesan LIKE ? AND created_at > (NOW() - INTERVAL 1 HOUR) LIMIT 1");
        $d->execute([$judul, '%' . $email . '%']);
        if (!$d->fetchColumn()) {
            // peminta tidak diberi tahu admin mana pun; admin lain (bukan peminta) yang menerima
            $a = db()->prepare("SELECT id_user FROM users WHERE role = 'Admin' AND status_akun = 'Aktif' AND id_user <> ?");
            $a->execute([$x['id_user']]);
            foreach ($a->fetchAll() as $adm) notify((int) $adm['id_user'], null, $judul, "{$x['nama_lengkap']} ($email) meminta reset kata sandi. Reset lewat menu Pengguna.");
        }
    }
}
// pesan sama untuk email terdaftar maupun tidak (tidak membocorkan keberadaan akun)
flash('ok', 'Jika email terdaftar, permintaan reset telah dikirim ke admin. Hubungi admin untuk kata sandi sementara.');
redirect('login.php');
