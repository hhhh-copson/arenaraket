-- ArenaRaket Sport Center: skema database sistem reservasi lapangan
-- Jalankan melalui phpMyAdmin (tab SQL) atau: mysql -u root < arenaraket.sql
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS arenaraket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE arenaraket;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifikasi, riwayat_reservasi, pembayaran, persetujuan, reservasi,
detail_fasilitas, fasilitas, lapangan, kategori_lapangan, users;
SET FOREIGN_KEY_CHECKS = 1;
CREATE TABLE users (
id_user INT UNSIGNED NOT NULL AUTO_INCREMENT,
nama_lengkap VARCHAR(100) NOT NULL,
email VARCHAR(100) NOT NULL,
no_telepon VARCHAR(20) NULL,
password_hash VARCHAR(255) NOT NULL,
role ENUM('Pelanggan','Admin','Manajer') NOT NULL DEFAULT 'Pelanggan',
status_akun ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id_user),
UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;
CREATE TABLE kategori_lapangan (
id_kategori INT UNSIGNED NOT NULL AUTO_INCREMENT,
nama_kategori VARCHAR(50) NOT NULL,
deskripsi VARCHAR(255) NULL,
PRIMARY KEY (id_kategori),
UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;
CREATE TABLE lapangan (
id_lapangan INT UNSIGNED NOT NULL AUTO_INCREMENT,
id_kategori INT UNSIGNED NOT NULL,
kode_lapangan VARCHAR(20) NOT NULL,
nama_lapangan VARCHAR(100) NOT NULL,
kapasitas_pemain TINYINT UNSIGNED NOT NULL DEFAULT 4,
jenis_permukaan VARCHAR(50) NULL,
lokasi VARCHAR(100) NULL,
tarif_per_jam DECIMAL(10,2) NOT NULL,
deskripsi TEXT NULL,
foto VARCHAR(255) NULL,
status_lapangan ENUM('Aktif','Perawatan','Nonaktif') NOT NULL DEFAULT 'Aktif',
PRIMARY KEY (id_lapangan),
UNIQUE KEY uq_lapangan_kode (kode_lapangan),
CONSTRAINT fk_lapangan_kategori FOREIGN KEY (id_kategori) REFERENCES kategori_lapangan (id_kategori)
ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT chk_lapangan_tarif CHECK (tarif_per_jam >= 0)
) ENGINE=InnoDB;
CREATE TABLE fasilitas (
id_fasilitas INT UNSIGNED NOT NULL AUTO_INCREMENT,
nama_fasilitas VARCHAR(100) NOT NULL,
deskripsi VARCHAR(255) NULL,
PRIMARY KEY (id_fasilitas),
UNIQUE KEY uq_fasilitas_nama (nama_fasilitas)
) ENGINE=InnoDB;
-- Tabel penghubung: memecah relasi many-to-many lapangan dan fasilitas
CREATE TABLE detail_fasilitas (
id_detail INT UNSIGNED NOT NULL AUTO_INCREMENT,
id_lapangan INT UNSIGNED NOT NULL,
id_fasilitas INT UNSIGNED NOT NULL,
jumlah SMALLINT UNSIGNED NOT NULL DEFAULT 1,
PRIMARY KEY (id_detail),
UNIQUE KEY uq_detail (id_lapangan, id_fasilitas),
CONSTRAINT fk_detail_lapangan FOREIGN KEY (id_lapangan) REFERENCES lapangan (id_lapangan) ON UPDATE CASCADE ON DELETE CASCADE,
CONSTRAINT fk_detail_fasilitas FOREIGN KEY (id_fasilitas) REFERENCES fasilitas (id_fasilitas) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE reservasi (
id_reservasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
kode_reservasi VARCHAR(20) NOT NULL,
id_user INT UNSIGNED NOT NULL,
id_lapangan INT UNSIGNED NOT NULL,
tanggal DATE NOT NULL,
jam_mulai TIME NOT NULL,
jam_selesai TIME NOT NULL,
durasi_jam TINYINT UNSIGNED NOT NULL,
keperluan VARCHAR(255) NULL,
total_biaya DECIMAL(12,2) NOT NULL,
status ENUM('Menunggu','Disetujui','Ditolak','Dibatalkan','Selesai') NOT NULL DEFAULT 'Menunggu',
tahap_proses ENUM('Pemeriksaan Admin','Keputusan Manajer','Selesai Diproses') NOT NULL DEFAULT 'Pemeriksaan Admin',
alasan_pembatalan VARCHAR(255) NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
PRIMARY KEY (id_reservasi),
UNIQUE KEY uq_reservasi_kode (kode_reservasi),
KEY idx_reservasi_jadwal (id_lapangan, tanggal, status, jam_mulai, jam_selesai),
KEY idx_reservasi_user (id_user),
CONSTRAINT fk_reservasi_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT fk_reservasi_lapangan FOREIGN KEY (id_lapangan) REFERENCES lapangan (id_lapangan) ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT chk_reservasi_jam CHECK (jam_selesai > jam_mulai)
) ENGINE=InnoDB;
CREATE TABLE persetujuan (
id_persetujuan INT UNSIGNED NOT NULL AUTO_INCREMENT,
id_reservasi INT UNSIGNED NOT NULL,
id_user INT UNSIGNED NOT NULL,
tahap ENUM('Admin','Manajer') NOT NULL,
keputusan ENUM('Diteruskan','Disetujui','Ditolak') NOT NULL,
catatan VARCHAR(255) NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id_persetujuan),
CONSTRAINT fk_persetujuan_reservasi FOREIGN KEY (id_reservasi) REFERENCES reservasi (id_reservasi) ON UPDATE CASCADE ON DELETE CASCADE,
CONSTRAINT fk_persetujuan_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE pembayaran (
id_pembayaran INT UNSIGNED NOT NULL AUTO_INCREMENT,
id_reservasi INT UNSIGNED NOT NULL,
metode ENUM('Transfer Bank','QRIS','Tunai') NOT NULL,
jumlah_bayar DECIMAL(12,2) NOT NULL,
bukti_bayar VARCHAR(255) NULL,
status_bayar ENUM('Menunggu Verifikasi','Terverifikasi','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
id_verifikator INT UNSIGNED NULL,
waktu_verifikasi DATETIME NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id_pembayaran),
KEY idx_pembayaran_reservasi (id_reservasi),
CONSTRAINT fk_pembayaran_reservasi FOREIGN KEY (id_reservasi) REFERENCES reservasi (id_reservasi) ON UPDATE CASCADE ON DELETE CASCADE,
CONSTRAINT fk_pembayaran_verifikator FOREIGN KEY (id_verifikator) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE riwayat_reservasi (
id_riwayat INT UNSIGNED NOT NULL AUTO_INCREMENT,
id_reservasi INT UNSIGNED NOT NULL,
id_user INT UNSIGNED NULL,
status_lama ENUM('Menunggu','Disetujui','Ditolak','Dibatalkan','Selesai') NULL,
status_baru ENUM('Menunggu','Disetujui','Ditolak','Dibatalkan','Selesai') NOT NULL,
keterangan VARCHAR(255) NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id_riwayat),
KEY idx_riwayat_reservasi (id_reservasi),
CONSTRAINT fk_riwayat_reservasi FOREIGN KEY (id_reservasi) REFERENCES reservasi (id_reservasi) ON UPDATE CASCADE ON DELETE CASCADE,
CONSTRAINT fk_riwayat_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE notifikasi (
id_notifikasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
id_user INT UNSIGNED NOT NULL,
id_reservasi INT UNSIGNED NULL,
judul VARCHAR(100) NOT NULL,
pesan VARCHAR(255) NOT NULL,
sudah_dibaca TINYINT(1) NOT NULL DEFAULT 0,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id_notifikasi),
KEY idx_notifikasi_user (id_user, sudah_dibaca),
CONSTRAINT fk_notifikasi_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE CASCADE,
CONSTRAINT fk_notifikasi_reservasi FOREIGN KEY (id_reservasi) REFERENCES reservasi (id_reservasi) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
-- Pengaman konflik jadwal di tingkat database.
-- Rentang baru bentrok bila jam_mulai baru < jam_selesai lama DAN jam_selesai baru > jam_mulai lama.
DELIMITER $$
CREATE TRIGGER trg_reservasi_bi BEFORE INSERT ON reservasi FOR EACH ROW
BEGIN
IF NEW.status IN ('Menunggu','Disetujui') AND EXISTS (
SELECT 1 FROM reservasi r
WHERE r.id_lapangan = NEW.id_lapangan AND r.tanggal = NEW.tanggal
AND r.status IN ('Menunggu','Disetujui')
AND NEW.jam_mulai < r.jam_selesai AND NEW.jam_selesai > r.jam_mulai) THEN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jadwal bentrok dengan reservasi aktif lain';
END IF;
END$$
CREATE TRIGGER trg_reservasi_bu BEFORE UPDATE ON reservasi FOR EACH ROW
BEGIN
IF NEW.status IN ('Menunggu','Disetujui') AND EXISTS (
SELECT 1 FROM reservasi r
WHERE r.id_lapangan = NEW.id_lapangan AND r.tanggal = NEW.tanggal
AND r.id_reservasi <> NEW.id_reservasi
AND r.status IN ('Menunggu','Disetujui')
AND NEW.jam_mulai < r.jam_selesai AND NEW.jam_selesai > r.jam_mulai) THEN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jadwal bentrok dengan reservasi aktif lain';
END IF;
END$$
DELIMITER ;


-- ------------------------------------------------------------
-- DATA AWAL (contoh). Kata sandi akun demo ada di README.md
-- ------------------------------------------------------------
INSERT INTO users (nama_lengkap, email, no_telepon, password_hash, role) VALUES
('Admin ArenaRaket', 'admin@arenaraket.test', '081200000001', '$2y$10$U12aY/5/KillGauRS8eyheuMITzoQeSfjjRAeyaCgAV3.gf9SaUXG', 'Admin'),
('Manajer ArenaRaket', 'manajer@arenaraket.test', '081200000002', '$2y$10$8h9h5Ah4BZvJcNnGNrE.Ke0BkVDLgMjYUXbGakJR8XK/KXk3kGYYu', 'Manajer'),
('Pelanggan Demo', 'pelanggan@arenaraket.test', '081200000003', '$2y$10$5nFUuaw019uvwT7HkLIUM.m6mXL1kjwGoYiPEhFPCyASyynML8PVG', 'Pelanggan');

INSERT INTO kategori_lapangan (nama_kategori, deskripsi) VALUES
('Badminton', 'Lapangan bulu tangkis'),
('Tenis Lapangan', 'Lapangan tenis'),
('Tenis Meja', 'Meja tenis meja'),
('Padel', 'Lapangan padel'),
('Pickleball', 'Lapangan pickleball');

INSERT INTO lapangan (id_kategori, kode_lapangan, nama_lapangan, kapasitas_pemain, jenis_permukaan, lokasi, tarif_per_jam, deskripsi, status_lapangan) VALUES
(1, 'BD-01', 'Lapangan Badminton 01', 4, 'Lantai vinyl', 'Indoor · Gedung B', 50000, 'Lapangan badminton indoor dengan tribun.', 'Aktif'),
(2, 'TN-01', 'Lapangan Tenis 01', 4, 'Hard court', 'Outdoor · Area Utara', 100000, 'Lapangan tenis hard court dengan lampu.', 'Aktif'),
(3, 'TM-01', 'Lapangan Tenis Meja 01', 4, 'Meja profesional', 'Indoor · Gedung B', 35000, 'Meja tenis meja standar turnamen.', 'Aktif'),
(4, 'PD-01', 'Lapangan Padel 01', 4, 'Rumput sintetis', 'Outdoor · Area Selatan', 200000, 'Lapangan padel berdinding kaca panoramik.', 'Aktif'),
(5, 'PB-01', 'Lapangan Pickleball 01', 4, 'Lantai vinyl', 'Indoor · Gedung C', 75000, 'Lapangan pickleball indoor.', 'Aktif');

INSERT INTO fasilitas (nama_fasilitas, deskripsi) VALUES
('Lantai vinyl', NULL), ('Tribun', NULL), ('Ruang ganti', NULL), ('Hard court', NULL), ('Net standar', NULL),
('Lampu', NULL), ('Meja profesional', NULL), ('Net', NULL), ('Paddle', NULL), ('Kaca panoramik', NULL),
('Rumput sintetis', NULL), ('Net portabel', NULL);

INSERT INTO detail_fasilitas (id_lapangan, id_fasilitas, jumlah) VALUES
(1,1,1),(1,2,1),(1,3,1),
(2,4,1),(2,5,1),(2,6,1),
(3,7,1),(3,8,1),(3,9,2),
(4,10,1),(4,11,1),
(5,1,1),(5,12,1),(5,9,4);
