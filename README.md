# SITAS - Sistem Informasi Tugas Akhir dan Skripsi

SITAS adalah aplikasi web berbasis PHP untuk mengelola alur tugas akhir dan skripsi.

**Stack:** PHP 8+, PDO, MySQL/MariaDB, HTML, CSS, dan JavaScript
**Lingkungan:** XAMPP

## Menjalankan proyek

### 1. Persiapan

1. Pasang XAMPP dengan PHP 8.0 atau lebih baru.
2. Clone atau pindahkan proyek ke folder `C:\xampp\htdocs\sitas`.
3. Jalankan Apache dan MySQL melalui XAMPP Control Panel.

### 2. Konfigurasi

Salin templat konfigurasi:

```powershell
Copy-Item config\config.example.php config\config.php
```

Sesuaikan `BASE_URL`, nama database, dan kredensial database di `config/config.php` bila perlu.
File `config/config.php` sengaja tidak dilacak Git karena bersifat lokal.

### 3. Instalasi database

1. Buka `http://localhost/phpmyadmin`, lalu buat database baru bernama `sitas_db` (atau sesuai `DB_NAME` di `config/config.php`).
2. Pilih database tersebut, lalu buka tab **Import**.
3. Pilih `database/schema.sql`, lalu jalankan.
4. Jalankan seeder satu kali untuk mengisi data demo:
   - lewat browser: buka `http://localhost/sitas/database/seed.php`
   - atau lewat terminal: `php database/seed.php`

Setelah seeder selesai, buka `http://localhost/sitas/login.php`.

## Akun demo

Semua kata sandi demo adalah `sitas123`.

| Peran | Email |
|---|---|
| Mahasiswa | `aisyah@sitas.test` |
| Dosen Pembimbing | `siti@sitas.test` |
| Admin | `admin@sitas.test` |
| Dosen dan Admin | `kaprodi@sitas.test` |

## Struktur proyek

```text
sitas/
├── admin/       halaman dan fungsi peran Admin
├── assets/      CSS dan JavaScript
├── config/      konfigurasi aplikasi
├── database/    skema SQL dan seeder
├── dosen/       halaman dan fungsi peran Dosen
├── includes/    autentikasi dan komponen bersama
├── mahasiswa/   halaman dan fungsi peran Mahasiswa
└── storage/     berkas unggahan yang tidak dilayani langsung
```

## Status pengembangan

Tahap yang sudah selesai dilacak melalui `TAHAP_SELESAI` di konfigurasi.

| Tahap | Cakupan |
|---|---|
| 1 | Fondasi, database, login, peran, dan dashboard |
| 2 | Pengajuan judul, kemiripan, verifikasi, dan kuota pembimbing |
| 3 | Bimbingan, logbook, dokumen bab, dan review dosen |
| 4 | Persetujuan sidang, pendaftaran, dan berkas |
| 5 | Penguji, jadwal, dan penilaian |
| 6 | Revisi, naskah final, dan arsip |
| 7 | Surat dan QR |
| 8 | Pengguna, master data, dan audit log |
| 9 | Rekap dan peringatan |

## Kontribusi

1. Buat branch baru untuk perubahan.
2. Pastikan aplikasi dan data demo dapat dijalankan tanpa kredensial rahasia.
3. Jangan commit file `config/config.php`, berkas di `storage/`, atau file hasil lokal.
4. Buat commit dengan pesan ringkas dan deskriptif.

## Masalah umum

- **Halaman putih atau error 500:** aktifkan `display_errors=On` di `C:\xampp\php\php.ini`, lalu restart Apache.
- **Database tidak dapat dihubungi:** pastikan MySQL aktif, database `sitas_db` sudah dibuat, `database/schema.sql` sudah diimport, dan `config/config.php` sudah disalin dari `config/config.example.php`.
- **Halaman 404:** pastikan nama folder dan nilai `BASE_URL` sesuai.
