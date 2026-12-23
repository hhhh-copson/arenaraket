<?php
/** AJAX: jam terisi dan jam lewat pada suatu lapangan & tanggal. Mengembalikan JSON. */
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
if (!user()) { http_response_code(401); echo json_encode(['error' => 'Belum masuk']); exit; }
$id = (int) ($_GET['id_lapangan'] ?? 0);
$tgl = $_GET['tanggal'] ?? '';
if (!$id || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || !strtotime($tgl)) { http_response_code(422); echo json_encode(['error' => 'Parameter tidak valid']); exit; }
$terisi = array_keys(jam_terisi_set(jadwal_terisi($id, $tgl)));
$lewat = [];
for ($h = JAM_BUKA; $h < JAM_TUTUP; $h++) if (slot_lewat($tgl, $h)) $lewat[] = $h;
echo json_encode(['terisi' => $terisi, 'lewat' => $lewat, 'buka' => JAM_BUKA, 'tutup' => JAM_TUTUP]);
