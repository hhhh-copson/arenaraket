<?php
require_once __DIR__ . '/../includes/auth.php';
$u = wajib_peran(['Admin']);
csrf_check();
$aksi = $_POST['aksi'] ?? '';
$pdo = db();
$kembali = 'admin/lapangan.php';

if ($aksi === 'simpan') {
    $id = (int) ($_POST['id_lapangan'] ?? 0);
    $kode = strtoupper(trim($_POST['kode'] ?? '')); $nama = trim($_POST['nama'] ?? ''); $kat = (int) ($_POST['id_kategori'] ?? 0);
    $lokasi = trim($_POST['lokasi'] ?? ''); $tarif = $_POST['tarif'] ?? ''; $kap = (int) ($_POST['kapasitas'] ?? 4);
    $perm = trim($_POST['permukaan'] ?? ''); $status = $_POST['status'] ?? 'Aktif'; $desk = trim($_POST['deskripsi'] ?? '');
    $balik = $kembali . ($id ? '?edit=' . $id : '');
    $q = $pdo->prepare('SELECT 1 FROM kategori_lapangan WHERE id_kategori = ?'); $q->execute([$kat]);
    $err = null;
    if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) $err = 'Kode hanya huruf/angka/tanda hubung (2–20 karakter).';
    elseif ($nama === '' || mb_strlen($nama) > 100) $err = 'Nama lapangan wajib diisi (maks. 100 karakter).';
    elseif (!$q->fetchColumn()) $err = 'Jenis olahraga tidak valid.';
    elseif (!is_numeric($tarif) || $tarif < 0 || $tarif > 99999999) $err = 'Tarif tidak valid.';
    elseif ($kap < 1 || $kap > 50) $err = 'Kapasitas pemain 1–50.';
    elseif (!in_array($status, ['Aktif', 'Perawatan', 'Nonaktif'], true)) $err = 'Status tidak valid.';
    if ($err) { flash('err', $err); redirect($balik); }
    $foto = null;
    if (($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$ok, $hasil] = simpan_upload($_FILES['foto'], UPLOAD_FOTO, MIME_FOTO, 'lap');
        if (!$ok) { flash('err', 'Foto: ' . $hasil); redirect($balik); }
        $foto = $hasil;
    }
    try {
        if ($id) {
            $pdo->prepare('UPDATE lapangan SET id_kategori=?, kode_lapangan=?, nama_lapangan=?, kapasitas_pemain=?, jenis_permukaan=?, lokasi=?, tarif_per_jam=?, deskripsi=?, status_lapangan=? WHERE id_lapangan=?')
                ->execute([$kat, $kode, $nama, $kap, $perm ?: null, $lokasi ?: null, $tarif, $desk ?: null, $status, $id]);
            if ($foto) { $pdo->prepare('UPDATE lapangan SET foto = ? WHERE id_lapangan = ?')->execute([$foto, $id]); }
            flash('ok', 'Data lapangan diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO lapangan (id_kategori, kode_lapangan, nama_lapangan, kapasitas_pemain, jenis_permukaan, lokasi, tarif_per_jam, deskripsi, foto, status_lapangan) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$kat, $kode, $nama, $kap, $perm ?: null, $lokasi ?: null, $tarif, $desk ?: null, $foto, $status]);
            flash('ok', 'Lapangan ditambahkan.');
        }
    } catch (PDOException $ex) {
        if ($foto && is_file(UPLOAD_FOTO . $foto)) unlink(UPLOAD_FOTO . $foto);
        flash('err', ($ex->errorInfo[1] ?? 0) == 1062 ? 'Kode lapangan sudah dipakai.' : 'Gagal menyimpan data lapangan.');
        redirect($balik);
    }
} elseif ($aksi === 'hapus') {
    $id = (int) ($_POST['id_lapangan'] ?? 0);
    try {
        $pdo->prepare('DELETE FROM lapangan WHERE id_lapangan = ?')->execute([$id]);
        flash('ok', 'Lapangan dihapus.');
    } catch (PDOException $ex) {
        flash('err', 'Lapangan tidak dapat dihapus karena sudah memiliki reservasi. Ubah statusnya menjadi Nonaktif.');
    }
} elseif ($aksi === 'kategori_tambah') {
    $n = trim($_POST['nama_kategori'] ?? '');
    if ($n === '' || mb_strlen($n) > 50) flash('err', 'Nama kategori wajib diisi (maks. 50 karakter).');
    else try {
        $pdo->prepare('INSERT INTO kategori_lapangan (nama_kategori, deskripsi) VALUES (?,?)')->execute([$n, trim($_POST['deskripsi_kategori'] ?? '') ?: null]);
        flash('ok', 'Kategori ditambahkan.');
    } catch (PDOException $ex) { flash('err', 'Nama kategori sudah ada.'); }
} elseif ($aksi === 'kategori_hapus') {
    try {
        $pdo->prepare('DELETE FROM kategori_lapangan WHERE id_kategori = ?')->execute([(int) ($_POST['id_kategori'] ?? 0)]);
        flash('ok', 'Kategori dihapus.');
    } catch (PDOException $ex) { flash('err', 'Kategori masih dipakai lapangan dan tidak dapat dihapus.'); }
}
redirect($kembali);
