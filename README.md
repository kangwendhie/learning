# EduNusa LMS

CMS e-learning untuk sekolah dan kampus (Siswa/Mahasiswa, Guru/Dosen, Administrator).
Dibuat dengan PHP native + MySQL tanpa dependensi tambahan, sehingga cukup diunggah ke hosting
atau aaPanel (Apache + MySQL) lalu dipasang lewat installer berbasis web.

## Fitur

**Siswa/Mahasiswa**
- Daftar mandiri dengan NIS/NIM dan kelas, lalu akun aktif setelah diverifikasi admin
- Dashboard: sapaan, statistik, kelas dengan progres, tenggat terdekat, pengumuman terbaru
- Gabung kelas dengan kode atau lewat katalog kelas terbuka
- Materi berupa teks (editor kaya), video (YouTube/Vimeo/tautan), file (PDF dan lain-lain), dan tautan
- Progres belajar per materi, tombol "Lanjutkan belajar"
- Kumpulkan tugas (file dan/atau teks), lihat nilai dan umpan balik
- Kuis pilihan ganda: timer, navigasi soal, kirim otomatis saat waktu habis, pembahasan
- Diskusi kelas, notifikasi, agenda dan tenggat, rekap nilai

**Guru/Dosen**
- Kelola kelas: sampul warna atau gambar, kode kelas, kelas terbuka atau dengan kode
- Pertemuan/modul dan materi (urutkan, draf atau terbit)
- Tugas dengan tenggat, batas nilai, izin terlambat, penilaian dan umpan balik
- Kuis: acak soal, batas percobaan, KKM, tampilkan pembahasan, impor soal format Aiken
- Pengumuman (dengan notifikasi), forum diskusi (sematkan, hapus)
- Buku nilai per kelas plus ekspor CSV (bisa dibuka di Excel)
- Tambah peserta manual dengan email atau NIS/NIM

**Administrator**
- Dashboard statistik dan grafik aktivitas 7 hari
- **Verifikasi pendaftaran**: siswa yang mendaftar sendiri baru bisa masuk setelah disetujui admin
  (setujui/tolak dengan alasan, aksi massal, notifikasi ke admin dan siswa)
- Kelola pengguna (tambah, ubah, nonaktifkan, hapus) dan impor massal dari CSV
- Kategori kelas
- Pengaturan: nama institusi, logo, warna tema, zona waktu, istilah peran
  (Siswa/Mahasiswa, Guru/Dosen), pendaftaran mandiri, batas unggahan

**Tampilan dan keamanan**
- Desain modern dan responsif (desktop/tablet/HP) dengan mode gelap
- CSRF token, password hash (bcrypt), batas percobaan login dan pendaftaran, sanitasi HTML editor
- File materi dan tugas disimpan privat (tidak bisa diakses langsung lewat URL), unduhan dicek hak aksesnya
- Validasi tipe file unggahan; folder unggahan publik tidak dapat menjalankan PHP

## Persyaratan

- Apache 2.4 dengan `mod_rewrite` (disarankan; tanpa mod_rewrite tetap berjalan dengan URL `/index.php/...`)
- PHP 7.4 – 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `dom`
- MySQL 5.7+ atau MariaDB 10.3+

## Instalasi singkat

1. Unggah dan ekstrak `edunusa-lms-vX.Y.Z.zip` ke folder situs (mis. `/www/wwwroot/domain-anda`).
2. Buat database MySQL kosong.
3. Buka `https://domain-anda/install/` lalu ikuti 4 langkah wizard.
4. Hapus folder `install/` setelah selesai.

Panduan lengkap untuk aaPanel ada di **[PANDUAN-INSTALASI.md](PANDUAN-INSTALASI.md)**.

## Akun demo (jika data demo dipasang)

| Peran | Email | Password |
|---|---|---|
| Guru/Dosen | guru@demo.test | guru12345 |
| Siswa/Mahasiswa | siswa@demo.test | siswa12345 |

Akun administrator dibuat sendiri saat instalasi. Siswa juga bisa login memakai NIS/NIM.

## Pembaruan dari versi lama

Timpa semua file kecuali `config/config.php`, `storage/`, dan `uploads/`. Struktur database
diperbarui otomatis saat halaman pertama dibuka (lihat `app/migrations.php`).

## Riwayat versi

- **1.1.0** – Pendaftaran siswa baru wajib diverifikasi administrator (menu *Pendaftaran Baru*),
  NIS/NIM dan kelas/prodi wajib saat mendaftar, batas 5 pendaftaran per jam per IP, migrasi database otomatis.
- **1.0.0** – Rilis pertama.

## Struktur folder

```
app/            Kode aplikasi (controller, view, helper) – tidak dapat diakses publik
assets/         CSS, JS, gambar
config/         config.php (dibuat installer) – tidak dapat diakses publik
install/        Installer web – HAPUS setelah instalasi
storage/        File privat, log, sesi – tidak dapat diakses publik
uploads/        Gambar publik (avatar, sampul kelas, logo)
index.php       Front controller
.htaccess       Aturan rewrite & keamanan Apache
```

## Membuat paket instalasi (developer)

```bash
./build.sh
```

Hasilnya: `dist/edunusa-lms-v<versi>.zip`.

## Pengembangan lokal

```bash
php -S 127.0.0.1:8000 index.php
```

Lalu buka `http://127.0.0.1:8000/install/`.
