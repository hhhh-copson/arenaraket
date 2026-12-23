<?php
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function user(): ?array { return $_SESSION['user'] ?? null; }

function login_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int) $u['id_user'], 'nama' => $u['nama_lengkap'], 'email' => $u['email'], 'role' => $u['role']];
}
function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Wajib login dengan salah satu peran yang diizinkan; selain itu diarahkan. */
function wajib_peran(array $peran): array {
    $u = user();
    if (!$u) { flash('err', 'Silakan masuk terlebih dahulu.'); redirect('login.php'); }
    if (!in_array($u['role'], $peran, true)) {
        flash('err', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(dashboard_url($u['role']));
    }
    // akun yang dinonaktifkan saat sesi berjalan langsung dikeluarkan
    $q = db()->prepare("SELECT status_akun FROM users WHERE id_user = ?");
    $q->execute([$u['id']]);
    if ($q->fetchColumn() !== 'Aktif') { logout_user(); session_start(); flash('err', 'Akun Anda tidak aktif.'); redirect('login.php'); }
    update_kedaluwarsa();
    update_selesai();
    return $u;
}
