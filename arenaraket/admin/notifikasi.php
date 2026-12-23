<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
$judul = 'Notifikasi'; $aktif = 'notifikasi';
require __DIR__ . '/../includes/notifikasi_view.php';
