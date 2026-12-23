<?php
/** Halaman diagnosa pemasangan. HAPUS berkas ini setelah aplikasi berjalan. */
error_reporting(E_ALL); ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');
$baris = [];
function r($nama, $ok, $info = '') { global $baris; $baris[] = [$nama, $ok, $info]; }
r('Versi PHP', version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION . ' (minimal 7.4)');
foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'session'] as $x) r("Ekstensi $x", extension_loaded($x), extension_loaded($x) ? 'aktif' : 'MATIKAN? aktifkan di php.ini');
$ok_cfg = true;
try { require __DIR__ . '/config/app.php'; require __DIR__ . '/config/database.php'; } catch (Throwable $e) { $ok_cfg = false; r('Memuat konfigurasi', false, $e->getMessage()); }
if ($ok_cfg) {
    r('Folder proyek terbaca', true, realpath(__DIR__));
    r('BASE_URL terdeteksi', true, BASE_URL === '' ? '(kosong: folder = document root)' : BASE_URL);
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        r('Koneksi MySQL (' . DB_HOST . ':' . DB_PORT . ', user ' . DB_USER . ')', true, 'berhasil');
        $ada = $pdo->query("SHOW DATABASES LIKE '" . DB_NAME . "'")->fetchColumn();
        r('Database ' . DB_NAME, (bool) $ada, $ada ? 'ada' : 'BELUM ADA: impor database/arenaraket.sql lewat phpMyAdmin');
        if ($ada) {
            $pdo->exec('USE `' . DB_NAME . '`');
            $n = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            r('Tabel users terisi', $n > 0, "$n akun");
            $h = $pdo->query("SELECT password_hash FROM users WHERE email = 'admin@arenaraket.test'")->fetchColumn();
            r('Akun admin demo ada', (bool) $h, $h ? 'ada' : 'tidak ada: impor ulang arenaraket.sql');
            if ($h) r('Kata sandi Admin123! cocok', password_verify('Admin123!', $h), password_verify('Admin123!', $h) ? 'cocok' : 'TIDAK cocok');
            $t = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = '" . DB_NAME . "'")->fetchColumn();
            r('Trigger anti-bentrok', $t >= 2, "$t trigger (seharusnya 2)");
        }
    } catch (Throwable $e) {
        r('Koneksi / query MySQL', false, $e->getMessage());
    }
    foreach (['assets/uploads/bukti_bayar', 'assets/uploads/foto_lapangan'] as $d) r("Folder $d dapat ditulis", is_writable(__DIR__ . '/' . $d), is_writable(__DIR__ . '/' . $d) ? 'ya' : 'tidak');
}
session_start(); $_SESSION['uji'] = 1;
r('Sesi PHP berjalan', isset($_SESSION['uji']), session_save_path() ?: '(bawaan)');
?><!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>Diagnosa ArenaRaket</title>
<body style="font-family:Segoe UI,Arial,sans-serif;max-width:860px;margin:30px auto;padding:0 16px">
<h2>Diagnosa pemasangan ArenaRaket</h2>
<table cellpadding="8" style="border-collapse:collapse;width:100%">
<?php foreach ($baris as [$n, $ok, $i]): ?>
<tr style="border-bottom:1px solid #ddd"><td style="width:30px"><?= $ok ? '✅' : '❌' ?></td><td><b><?= htmlspecialchars($n) ?></b></td><td style="color:#555"><?= htmlspecialchars((string) $i) ?></td></tr>
<?php endforeach; ?></table>
<p>Jika semua ✅, buka <a href="login.php">halaman login</a>. <b>Hapus berkas cek.php</b> setelah selesai.</p></body></html>
