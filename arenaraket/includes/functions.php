<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/* ---------- output & format ---------- */
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }

function bulan_id(int $m): string {
    return ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$m];
}
function hari_id(int $w): string { return ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$w]; }
function tgl(string $d, bool $dengan_hari = false): string {
    $t = strtotime($d);
    $s = (int) date('j', $t) . ' ' . bulan_id((int) date('n', $t)) . ' ' . date('Y', $t);
    return $dengan_hari ? hari_id((int) date('w', $t)) . ', ' . $s : $s;
}
function tgl_pendek(string $d): string { $t = strtotime($d); return (int) date('j', $t) . ' ' . substr(bulan_id((int) date('n', $t)), 0, 3) . ' ' . date('Y', $t); }
function jam(string $t): string { return substr($t, 0, 5); }
function waktu(string $dt): string { return tgl_pendek($dt) . ', ' . date('H:i', strtotime($dt)); }
function pad_jam(int $h): string { return sprintf('%02d:00:00', $h); }

/* ---------- flash & redirect ---------- */
function flash(string $tipe, string $pesan): void { $_SESSION['flash'][] = [$tipe, $pesan]; }
function ambil_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function redirect(string $path) { header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path))); exit; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Permintaan tidak valid (token keamanan salah). Kembali dan muat ulang halaman.');
    }
}

/* ---------- status & badge ---------- */
function badge_status(string $s): string {
    $kelas = ['Menunggu' => 'warn', 'Disetujui' => 'ok', 'Ditolak' => 'bad', 'Dibatalkan' => 'mute', 'Selesai' => 'info',
              'Menunggu Verifikasi' => 'warn', 'Terverifikasi' => 'ok', 'Aktif' => 'ok', 'Perawatan' => 'warn', 'Nonaktif' => 'mute'][$s] ?? 'mute';
    return '<span class="badge ' . $kelas . '">' . e($s) . '</span>';
}

/* ---------- notifikasi & riwayat ---------- */
function notify(int $id_user, ?int $id_reservasi, string $judul, string $pesan): void {
    db()->prepare('INSERT INTO notifikasi (id_user, id_reservasi, judul, pesan) VALUES (?,?,?,?)')
        ->execute([$id_user, $id_reservasi, $judul, mb_substr($pesan, 0, 255)]);
}
function notify_role(string $role, ?int $id_reservasi, string $judul, string $pesan): void {
    $q = db()->prepare("SELECT id_user FROM users WHERE role = ? AND status_akun = 'Aktif'");
    $q->execute([$role]);
    foreach ($q->fetchAll() as $u) notify((int) $u['id_user'], $id_reservasi, $judul, $pesan);
}
function log_riwayat(int $id_reservasi, ?int $id_user, ?string $lama, string $baru, ?string $ket = null): void {
    db()->prepare('INSERT INTO riwayat_reservasi (id_reservasi, id_user, status_lama, status_baru, keterangan) VALUES (?,?,?,?,?)')
        ->execute([$id_reservasi, $id_user, $lama, $baru, $ket]);
}
function jumlah_notif_belum(int $id_user): int {
    $q = db()->prepare('SELECT COUNT(*) FROM notifikasi WHERE id_user = ? AND sudah_dibaca = 0');
    $q->execute([$id_user]);
    return (int) $q->fetchColumn();
}

/* ---------- reservasi ---------- */
/** Status Selesai diberikan otomatis setelah jam selesai terlewati pada reservasi Disetujui. */
function update_selesai(): void {
    $pdo = db();
    $q = $pdo->query("SELECT id_reservasi FROM reservasi WHERE status = 'Disetujui' AND TIMESTAMP(tanggal, jam_selesai) < NOW()");
    foreach ($q->fetchAll() as $r) {
        $pdo->prepare("UPDATE reservasi SET status = 'Selesai', tahap_proses = 'Selesai Diproses' WHERE id_reservasi = ? AND status = 'Disetujui'")
            ->execute([$r['id_reservasi']]);
        log_riwayat((int) $r['id_reservasi'], null, 'Disetujui', 'Selesai', 'Otomatis oleh sistem setelah jam selesai terlewati');
    }
}
/** Pengajuan Menunggu dibatalkan otomatis bila jadwalnya sudah lewat atau melebihi batas waktu proses. */
function update_kedaluwarsa(): void {
    $pdo = db();
    $q = $pdo->prepare("SELECT r.id_reservasi, r.id_user, r.kode_reservasi,
            (TIMESTAMP(r.tanggal, r.jam_mulai) <= NOW()) AS lewat
        FROM reservasi r
        WHERE r.status = 'Menunggu'
          AND (TIMESTAMP(r.tanggal, r.jam_mulai) <= NOW() OR r.created_at < (NOW() - INTERVAL " . (int) KEDALUWARSA_JAM . " HOUR))");
    $q->execute();
    foreach ($q->fetchAll() as $r) {
        $alasan = $r['lewat'] ? 'Kedaluwarsa: jadwal terlewati sebelum diputuskan' : 'Kedaluwarsa: tidak diputuskan dalam ' . KEDALUWARSA_JAM . ' jam';
        $u = $pdo->prepare("UPDATE reservasi SET status = 'Dibatalkan', tahap_proses = 'Selesai Diproses', alasan_pembatalan = ? WHERE id_reservasi = ? AND status = 'Menunggu'");
        $u->execute([$alasan, $r['id_reservasi']]);
        if ($u->rowCount()) {
            log_riwayat((int) $r['id_reservasi'], null, 'Menunggu', 'Dibatalkan', $alasan);
            notify((int) $r['id_user'], (int) $r['id_reservasi'], 'Pengajuan kedaluwarsa', "Reservasi {$r['kode_reservasi']} dibatalkan otomatis. $alasan. Silakan ajukan kembali.");
        }
    }
}
function kode_reservasi(): string { return 'RSV-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)); }

/** Rentang jadwal aktif (Menunggu/Disetujui) suatu lapangan pada tanggal tertentu. */
function jadwal_terisi(int $id_lapangan, string $tanggal): array {
    $q = db()->prepare("SELECT jam_mulai, jam_selesai FROM reservasi WHERE id_lapangan = ? AND tanggal = ? AND status IN ('Menunggu','Disetujui') ORDER BY jam_mulai");
    $q->execute([$id_lapangan, $tanggal]);
    return $q->fetchAll();
}
function bentrok(int $id_lapangan, string $tanggal, string $mulai, string $selesai, ?int $kecuali = null): bool {
    $sql = "SELECT COUNT(*) FROM reservasi WHERE id_lapangan = ? AND tanggal = ? AND status IN ('Menunggu','Disetujui')
            AND ? < jam_selesai AND ? > jam_mulai";
    $par = [$id_lapangan, $tanggal, $mulai, $selesai];
    if ($kecuali) { $sql .= ' AND id_reservasi <> ?'; $par[] = $kecuali; }
    $q = db()->prepare($sql);
    $q->execute($par);
    return (int) $q->fetchColumn() > 0;
}
function jam_terisi_set(array $rentang): array {
    $set = [];
    foreach ($rentang as $r) {
        for ($h = (int) substr($r['jam_mulai'], 0, 2); $h < (int) substr($r['jam_selesai'], 0, 2); $h++) $set[$h] = true;
    }
    return $set;
}
function slot_lewat(string $tanggal, int $h): bool {
    return strtotime($tanggal . ' ' . sprintf('%02d:00:00', $h)) <= time();
}

/* ---------- upload ---------- */
/** @return array [ok(bool), nama_file|pesan] */
function simpan_upload(array $f, string $folder, array $mime_ok, string $prefix): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'File belum dipilih.'];
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return [false, 'Ukuran file maksimum 2 MB.'];
    if ($f['error'] !== UPLOAD_ERR_OK) return [false, 'Unggah file gagal (kode ' . $f['error'] . ').'];
    if ($f['size'] > MAKS_UPLOAD) return [false, 'Ukuran file maksimum 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($mime_ok[$mime])) return [false, 'Format file tidak diizinkan.'];
    $nama = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $mime_ok[$mime];
    if (!is_dir($folder)) mkdir($folder, 0775, true);
    if (!move_uploaded_file($f['tmp_name'], $folder . $nama)) return [false, 'File tidak dapat disimpan.'];
    return [true, $nama];
}
const MIME_BUKTI = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
const MIME_FOTO  = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

/* ---------- peran & tujuan ---------- */
function dashboard_url(string $role): string {
    return ['Pelanggan' => 'pelanggan/dashboard.php', 'Admin' => 'admin/dashboard.php', 'Manajer' => 'manajer/dashboard.php'][$role] ?? 'login.php';
}
function kapital_awal(string $nama): string { return mb_strtoupper(mb_substr(trim($nama), 0, 1)); }
function kategori_semua(): array { return db()->query('SELECT * FROM kategori_lapangan ORDER BY nama_kategori')->fetchAll(); }

/* ---------- query bersama ---------- */
function lapangan_daftar(string $where = '1=1', array $params = []): array {
    $sql = "SELECT l.*, k.nama_kategori,
              (SELECT GROUP_CONCAT(f.nama_fasilitas ORDER BY f.nama_fasilitas SEPARATOR ', ')
                 FROM detail_fasilitas d JOIN fasilitas f ON f.id_fasilitas = d.id_fasilitas
                WHERE d.id_lapangan = l.id_lapangan) AS fasilitas
            FROM lapangan l JOIN kategori_lapangan k ON k.id_kategori = l.id_kategori
            WHERE $where ORDER BY k.nama_kategori, l.nama_lapangan";
    $q = db()->prepare($sql);
    $q->execute($params);
    return $q->fetchAll();
}
const SQL_RESERVASI = "SELECT r.*, l.nama_lapangan, l.kode_lapangan, k.nama_kategori, u.nama_lengkap AS nama_pemesan, u.email AS email_pemesan, u.no_telepon,
        p.id_pembayaran, p.metode, p.jumlah_bayar, p.bukti_bayar, p.status_bayar,
        (SELECT x.tahap FROM persetujuan x WHERE x.id_reservasi = r.id_reservasi AND x.keputusan = 'Ditolak' ORDER BY x.id_persetujuan DESC LIMIT 1) AS ditolak_tahap,
        (SELECT x.catatan FROM persetujuan x WHERE x.id_reservasi = r.id_reservasi ORDER BY x.id_persetujuan DESC LIMIT 1) AS catatan_terakhir
    FROM reservasi r
    JOIN lapangan l ON l.id_lapangan = r.id_lapangan
    JOIN kategori_lapangan k ON k.id_kategori = l.id_kategori
    JOIN users u ON u.id_user = r.id_user
    LEFT JOIN pembayaran p ON p.id_pembayaran = (SELECT MAX(p2.id_pembayaran) FROM pembayaran p2 WHERE p2.id_reservasi = r.id_reservasi)";
function reservasi_ambil(string $where = '1=1', array $params = [], string $urut = 'r.tanggal DESC, r.jam_mulai DESC', int $batas = 500): array {
    $q = db()->prepare(SQL_RESERVASI . " WHERE $where ORDER BY $urut LIMIT $batas");
    $q->execute($params);
    return $q->fetchAll();
}
function reservasi_satu(int $id): ?array {
    $r = reservasi_ambil('r.id_reservasi = ?', [$id], 'r.id_reservasi', 1);
    return $r[0] ?? null;
}
/** Langkah progres pengajuan: [label, status(done|now|bad|todo)] */
function langkah_status(array $r): array {
    $lab = ['Diajukan', 'Pemeriksaan Admin', 'Keputusan Manajer', 'Selesai'];
    $st = $r['status'];
    $s = ['todo', 'todo', 'todo', 'todo'];
    if ($st === 'Menunggu') { $i = $r['tahap_proses'] === 'Pemeriksaan Admin' ? 1 : 2; for ($k = 0; $k < $i; $k++) $s[$k] = 'done'; $s[$i] = 'now'; }
    elseif ($st === 'Disetujui' || $st === 'Selesai') { $s = ['done', 'done', 'done', 'done']; }
    elseif ($st === 'Ditolak') { $i = ($r['ditolak_tahap'] ?? 'Admin') === 'Admin' ? 1 : 2; for ($k = 0; $k < $i; $k++) $s[$k] = 'done'; $s[$i] = 'bad'; }
    return array_map(fn($l, $x) => [$l, $x], $lab, $s);
}
function render_langkah(array $r): string {
    if ($r['status'] === 'Dibatalkan') return '';
    $h = '<div class="steps">';
    foreach (langkah_status($r) as $i => [$l, $x]) {
        if ($i) $h .= '<span class="step-sep"></span>';
        $h .= '<div class="step ' . ($x === 'done' ? 'done' : ($x === 'bad' ? 'bad' : ($x === 'now' ? 'done' : ''))) . '"><b>' . ($x === 'bad' ? '✕' : ($x === 'done' ? '✓' : $i + 1)) . '</b>' . e($l) . ($x === 'now' ? ' <small class="muted">(sedang diproses)</small>' : '') . '</div>';
    }
    return $h . '</div>';
}
function bisa_batal(array $r): array {
    if (!in_array($r['status'], ['Menunggu', 'Disetujui'], true)) return [false, ''];
    $mulai = strtotime($r['tanggal'] . ' ' . $r['jam_mulai']);
    if ($mulai - time() < BATAS_BATAL_JAM * 3600) return [false, 'Pembatalan paling lambat ' . BATAS_BATAL_JAM . ' jam sebelum jam mulai.'];
    return [true, ''];
}
function riwayat_reservasi_log(int $id): array {
    $q = db()->prepare('SELECT h.*, u.nama_lengkap FROM riwayat_reservasi h LEFT JOIN users u ON u.id_user = h.id_user WHERE h.id_reservasi = ? ORDER BY h.id_riwayat');
    $q->execute([$id]);
    return $q->fetchAll();
}
function render_timeline(int $id): string {
    $h = '<ul class="timeline">';
    foreach (riwayat_reservasi_log($id) as $x) {
        $h .= '<li><b>' . e($x['status_lama'] ? $x['status_lama'] . ' → ' . $x['status_baru'] : $x['status_baru']) . '</b> <small class="muted">· ' . e(waktu($x['created_at'])) . ' · ' . e($x['nama_lengkap'] ?? 'Sistem') . '</small>'
            . ($x['keterangan'] ? '<br><span class="muted">' . e($x['keterangan']) . '</span>' : '') . '</li>';
    }
    return $h . '</ul>';
}
function csv_unduh(string $nama, array $baris) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nama . '"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    foreach ($baris as $b) fputcsv($o, $b, ';');
    exit;
}
