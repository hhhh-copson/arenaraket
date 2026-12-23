<?php
require_once __DIR__ . '/includes/auth.php';
logout_user();
session_start();
flash('ok', 'Anda telah keluar.');
redirect('login.php');
