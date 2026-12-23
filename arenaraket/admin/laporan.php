<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']); $aktif = 'laporan';
require __DIR__ . '/../includes/laporan_view.php';
