<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Pelanggan', 'Admin', 'Manajer']);
csrf_check();
db()->prepare('UPDATE notifikasi SET sudah_dibaca = 1 WHERE id_user = ?')->execute([$u['id']]);
redirect(str_replace('dashboard.php', 'notifikasi.php', dashboard_url($u['role'])));
