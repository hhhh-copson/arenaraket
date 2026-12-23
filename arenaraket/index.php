<?php
require_once __DIR__ . '/includes/auth.php';
$u = user();
redirect($u ? dashboard_url($u['role']) : 'login.php');
