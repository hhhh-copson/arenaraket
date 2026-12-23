<?php
/**
 * Nilai operasional sistem (satu tempat untuk mengubah aturan bisnis).
 * Sesuai rancangan: Bab III bagian B (Asumsi Operasional).
 */
date_default_timezone_set('Asia/Jakarta');

// Kompatibilitas PHP 7.4 (XAMPP lama)
if (!function_exists('str_starts_with')) { function str_starts_with($h, $n) { return $n === '' || strncmp($h, $n, strlen($n)) === 0; } }
if (!function_exists('str_ends_with')) { function str_ends_with($h, $n) { return $n === '' || substr($h, -strlen($n)) === $n; } }

const APP_NAME        = 'ARENA RAKET';
const APP_SUBTITLE    = 'SPORTS CENTER';
const JAM_BUKA        = 8;    // jam operasional mulai (08.00)
const JAM_TUTUP       = 22;   // jam selesai reservasi tidak boleh melewati 22.00
const DURASI_MIN      = 1;    // jam
const DURASI_MAX      = 3;    // jam
const HARI_MAKS       = 14;   // pemesanan maksimal 14 hari ke depan
const BATAS_BATAL_JAM = 24;   // pembatalan paling lambat 24 jam sebelum mulai
const KEDALUWARSA_JAM = 48;   // pengajuan berstatus Menunggu otomatis dibatalkan bila tidak diputuskan dalam 48 jam
const MAKS_UPLOAD     = 2097152; // 2 MB
const UPLOAD_BUKTI    = __DIR__ . '/../assets/uploads/bukti_bayar/';
const UPLOAD_FOTO     = __DIR__ . '/../assets/uploads/foto_lapangan/';

// BASE_URL otomatis (kosong bila folder proyek = document root, mis. "/arenaraket" di XAMPP)
$__root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__rel = ($__doc !== '' && str_starts_with($__root, $__doc)) ? rtrim(substr($__root, strlen($__doc)), '/') : '';
define('BASE_URL', implode('/', array_map('rawurlencode', explode('/', $__rel))));  // spasi pada nama folder aman
unset($__rel);
unset($__root, $__doc);
