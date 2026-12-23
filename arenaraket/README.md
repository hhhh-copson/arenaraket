# ArenaRaket — Sistem Reservasi Lapangan (PHP + MySQL)

Aplikasi web reservasi lapangan olahraga raket (badminton, tenis, tenis meja, padel, pickleball)
yang mengikuti rancangan pada dokumen proyek: skema database 10 tabel, tiga peran, satu jalur persetujuan
(Pelanggan → Admin → Manajer), pembayaran dengan bukti, dan pencegahan jadwal bentrok.

## Cara menjalankan (XAMPP)
1. Salin folder `arenaraket` ke `C:\xampp\htdocs\` (boleh di dalam subfolder, mis. `htdocs\Pemrograman web 1\arenaraket`).
2. Buka **XAMPP Control Panel**, jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` → tab **Impor** → pilih `database/arenaraket.sql` → **Kirim**.
   (Berkas ini membuat database `arenaraket`, tabel, trigger, dan data contoh. Impor ulang akan mereset semua data.)
4. Buka `http://localhost/arenaraket/` (sesuaikan dengan lokasi folder Anda).

Jika login gagal atau halaman kosong, buka `http://localhost/arenaraket/cek.php` (diagnosa pemasangan; hapus berkas ini setelah selesai).
Bila MySQL Anda memakai kata sandi atau port lain, ubah `config/database.php`.
Aturan bisnis (jam operasional, durasi, batas hari, batas pembatalan) ada di `config/app.php`.

## Akun demo
| Peran      | Email                      | Kata sandi      |
|------------|----------------------------|-----------------|
| Admin      | admin@arenaraket.test      | `Admin123!`     |
| Manajer    | manajer@arenaraket.test    | `Manajer123!`   |
| Pelanggan  | pelanggan@arenaraket.test  | `Pelanggan123!` |

Pelanggan baru dapat mendaftar sendiri lewat halaman **Buat akun**. **Ganti kata sandi akun demo sebelum dipakai nyata.**

## Alur sistem
1. **Pelanggan** memilih lapangan, tanggal, jam, dan durasi, memilih metode bayar, mengunggah bukti
   (JPG/PNG/PDF maks. 2 MB; metode *Tunai* tidak wajib bukti), lalu mengajukan. Slot langsung terkunci.
2. **Admin** memeriksa bukti pembayaran (verifikasi/tolak bukti), lalu *meneruskan* ke Manajer atau *menolak* (catatan wajib).
3. **Manajer** *menyetujui* atau *menolak* (catatan wajib saat menolak).
4. Setiap langkah mengirim **notifikasi** dan tercatat di **riwayat status**.
5. Reservasi *Disetujui* otomatis menjadi **Selesai** setelah jam selesai terlewati.
6. **Pembatalan** oleh Pelanggan: status Menunggu/Disetujui, paling lambat 24 jam sebelum mulai, alasan wajib.
7. **Bukti ditolak**: Pelanggan dapat mengunggah ulang bukti dari menu *Reservasi Saya*; status pembayaran kembali ke "Menunggu Verifikasi".
8. **Kedaluwarsa otomatis**: pengajuan berstatus Menunggu dibatalkan sistem bila jadwalnya sudah lewat atau tidak diputuskan dalam 48 jam
   (`KEDALUWARSA_JAM` di `config/app.php`), sehingga slot terbuka kembali.
9. **Profil Saya** (semua peran): ubah nama/telepon dan ganti kata sandi.
10. **Lupa kata sandi**: permintaan dikirim sebagai notifikasi ke Admin, yang memberi kata sandi sementara lewat menu *Pengguna → Reset sandi*
    (tidak memakai email karena XAMPP lokal tidak mengirim surel).

## Aturan yang diterapkan
- Jam operasional 08.00–22.00; durasi 1–3 jam; pemesanan sampai 14 hari ke depan; tanggal lampau ditolak.
- Total biaya = tarif per jam × durasi.
- Jadwal bentrok dicegah di dua lapis: pemeriksaan di PHP (dalam transaksi + kunci baris) dan *trigger* database.
  Slot berurutan (selesai = mulai berikutnya) diperbolehkan; slot yang dibatalkan/ditolak dapat dipesan ulang.

## Struktur folder
```
index.php, login.php, register.php, logout.php
config/      database.php, app.php
includes/    auth.php, functions.php, header.php, footer.php, ... (kerangka dan fungsi bantu)
pelanggan/   dashboard, lapangan, jadwal, detail_lapangan, reservasi_form, status_reservasi, riwayat_reservasi, notifikasi
admin/       dashboard, lapangan, fasilitas, pengguna, pengajuan, laporan, notifikasi
manajer/     dashboard, persetujuan, laporan, notifikasi
proses/      pemroses form dan AJAX (tanpa tampilan)
assets/      css, js, uploads (foto_lapangan, bukti_bayar)
database/    arenaraket.sql
```

## Keamanan yang sudah ada
Kata sandi di-hash (`password_hash`), seluruh query memakai *prepared statement*, token CSRF pada setiap form,
output di-escape, pemeriksaan peran di setiap halaman, validasi tipe/ukuran unggahan (nama file diacak),
folder `uploads` dilindungi `.htaccess` agar berkas tidak dieksekusi.

## Pengujian
47 kasus uji black box (lihat dokumen proyek, Bab V) dan 107 pemeriksaan alur dijalankan otomatis pada PHP 8.3 + MariaDB 10.11, termasuk uji dua pengajuan serentak pada slot yang sama. Uji manual di XAMPP Anda tetap dianjurkan.

## Catatan
- Tabel `lapangan` memiliki kolom tambahan `lokasi` (mis. "Indoor · Gedung B") dibanding rancangan awal,
  karena tampilan membutuhkannya.
- Bukti pembayaran dapat dibuka lewat tautan langsung (nama file acak). Untuk produksi, sebaiknya disajikan lewat skrip yang memeriksa peran.
