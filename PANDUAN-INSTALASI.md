# Panduan Instalasi EduNusa LMS di aaPanel (Apache + MySQL)

Panduan ini untuk server yang dikelola dengan **aaPanel**, memakai web server **Apache**
dan database **MySQL/MariaDB**. Waktu yang dibutuhkan sekitar 10–15 menit.

---

## 0. Persiapan di aaPanel

Buka menu **App Store** dan pastikan sudah terpasang:

| Aplikasi | Versi yang disarankan |
|---|---|
| Apache | 2.4 |
| MySQL | 5.7 / 8.0 (atau MariaDB 10.3+) |
| PHP | 8.1 atau 8.2 (minimal 7.4, maksimal 8.3) |
| phpMyAdmin | opsional |

Ekstensi PHP yang dibutuhkan (`pdo_mysql`, `mbstring`, `json`, `fileinfo`, `dom`) biasanya
sudah aktif bawaan. Cek di **App Store → PHP x.x → Setting → Install extensions** bila installer
melaporkan ada yang kurang. Jika `fileinfo` belum ada, pasang dari daftar tersebut.

---

## 1. Buat situs (website)

1. Buka menu **Website → Add site**.
2. Isi:
   - **Domain**: mis. `elearning.sekolahanda.sch.id`
   - **Database**: pilih **MySQL**, isi nama database, username, dan password
     (aaPanel akan membuat database sekaligus). **Catat ketiganya.**
   - **PHP version**: pilih PHP 8.1/8.2
3. Klik **Submit**. Folder situs biasanya: `/www/wwwroot/elearning.sekolahanda.sch.id`

> Jika database belum dibuat di langkah ini, buat lewat menu **Databases → Add database**
> dengan charset **utf8mb4**.

---

## 2. Unggah paket aplikasi

1. Buka menu **Files**, masuk ke folder situs (`/www/wwwroot/domain-anda`).
2. **Hapus** file bawaan aaPanel di folder itu (`index.html`, `404.html`), tetapi jangan hapus
   `.user.ini` jika ada.
3. Klik **Upload**, pilih `edunusa-lms-v1.1.0.zip`.
4. Klik kanan file zip → **Unzip**, dan ekstrak ke folder yang sama.
   Pastikan `index.php`, `.htaccess`, `app/`, `install/`, dll. berada **langsung** di folder
   situs, bukan di dalam subfolder.
5. Hapus file zip setelah diekstrak.

### Izin folder

Pilih semua isi folder situs → **Permission** → owner **www**, izin **755**, centang
*apply to subdirectories*. Folder berikut harus bisa ditulis oleh web server:

```
config/   storage/   uploads/
```

Lewat terminal (aaPanel → **Terminal**):

```bash
cd /www/wwwroot/domain-anda
chown -R www:www .
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

---

## 3. Jalankan installer

1. Buka browser: `http://domain-anda/install/`
2. **Langkah 1 – Persyaratan**: semua item wajib harus berwarna hijau.
3. **Langkah 2 – Database**: isi host `localhost`, port `3306`, nama database, username,
   dan password dari langkah 1.
4. **Langkah 3 – Situs & Admin**: isi nama institusi, nama dan email admin, serta password admin.
   Centang **Isi data contoh** jika ingin mencoba dengan contoh kelas, materi, tugas, dan kuis.
5. Klik **Pasang Sekarang**. Installer akan:
   - membuat tabel database,
   - membuat `config/config.php`,
   - mendeteksi otomatis apakah `mod_rewrite` aktif.
6. **Langkah 4 – Selesai**: klik **Masuk ke Aplikasi**.

### WAJIB: hapus folder installer

Setelah berhasil, hapus folder `install/` melalui **Files** atau terminal:

```bash
rm -rf /www/wwwroot/domain-anda/install
```

---

## 4. Aktifkan HTTPS (sangat disarankan)

1. **Website → (situs Anda) → SSL → Let's Encrypt**, centang domain, klik **Apply**.
2. Aktifkan **Force HTTPS**.

Cookie sesi otomatis memakai flag *secure* saat diakses lewat HTTPS.

---

## 5. Atur batas ukuran unggahan

Agar guru dapat mengunggah materi (PDF, PPT, video kecil) dan siswa dapat mengumpulkan tugas:

1. **App Store → PHP x.x → Setting → Configuration file** atau **Upload limit**.
2. Ubah:
   ```
   upload_max_filesize = 64M
   post_max_size = 64M
   max_execution_time = 120
   memory_limit = 256M
   ```
3. Simpan, lalu **Restart PHP**.
4. Di aplikasi: **Pengaturan → Batas unggah (MB)**, isi angka yang **tidak lebih besar** dari
   `upload_max_filesize`.

---

## 6. Pengaturan awal setelah login admin

1. **Pengaturan**: nama institusi, logo, warna tema, zona waktu (WIB/WITA/WIT),
   sebutan peran (mis. "Siswa" dan "Guru" untuk sekolah, atau "Mahasiswa" dan "Dosen" untuk kampus),
   serta izin pendaftaran mandiri.
2. **Kategori**: buat kategori, mis. mata pelajaran atau program studi.
3. **Pengguna → Impor CSV**: unggah daftar siswa/mahasiswa sekaligus. Template CSV tersedia di halaman
   impor dan bisa dibuka di Excel. Kolom: `nama;email;peran;password;nis_nim` (pemisah titik koma atau koma).
4. Buat akun guru/dosen, lalu guru membuat kelas dan membagikan **kode kelas** ke siswa.

### Verifikasi pendaftaran siswa baru

Siswa/mahasiswa yang mendaftar sendiri dari halaman login **tidak bisa langsung masuk**.
Pendaftarannya harus disetujui administrator terlebih dahulu:

1. Siswa mengisi formulir daftar: nama, **NIS/NIM**, **kelas/program studi**, email, dan no. HP (opsional).
2. Admin mendapat notifikasi, dan angka pada menu **Pendaftaran Baru** bertambah.
   Dashboard admin juga menampilkan pengingat.
3. Admin mencocokkan data dengan data resmi sekolah/kampus, lalu klik **Setujui** atau **Tolak**
   (dengan alasan). Bisa juga mencentang beberapa pendaftar sekaligus untuk aksi massal.
4. Siswa yang disetujui bisa langsung masuk dan mendapat notifikasi selamat datang. Siswa yang ditolak
   melihat alasan penolakan saat mencoba masuk dan boleh mendaftar ulang dengan data yang benar.

Akun yang dibuat admin secara manual atau lewat impor CSV langsung aktif tanpa verifikasi.
Untuk menutup pendaftaran mandiri sepenuhnya, matikan **Izinkan pendaftaran mandiri** di Pengaturan.

---

## 7. Pemecahan masalah

| Gejala | Solusi |
|---|---|
| Semua halaman selain beranda **404 Not Found** | `mod_rewrite` tidak aktif atau `.htaccess` tidak terunggah. Pastikan file `.htaccess` ada (aktifkan *show hidden files* di Files). Alternatif: ubah `'index_php' => true` di `config/config.php`. |
| **500 Internal Server Error** | Lihat log di **Website → (situs) → Logs** dan `storage/logs/`. Untuk sementara, set `'debug' => true` di `config/config.php` untuk melihat detail error, lalu kembalikan ke `false`. |
| Installer: "Folder ... tidak dapat ditulis" | Jalankan perintah `chown`/`chmod` di langkah 2. |
| Gagal koneksi database | Cek nama database, username, dan password di **Databases**. Host gunakan `localhost` (atau `127.0.0.1`). |
| Unggah file gagal / "melebihi batas server (post_max_size)" | Ukuran file melebihi `post_max_size`. Naikkan batas di langkah 5. |
| Login gagal terus | Setelah 10 percobaan gagal, login dikunci 15 menit per IP. Tunggu, lalu coba lagi. |
| **open_basedir restriction** | Di **Website → (situs) → Site directory**, pastikan *Anti-XSS (open_basedir)* mengizinkan folder situs. Biasanya sudah benar secara bawaan. |

### Jika memakai Nginx (bukan Apache)

`.htaccess` tidak dibaca Nginx. Tambahkan di **Website → (situs) → URL rewrite**:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location ~ ^/(app|config|storage)/ { deny all; return 404; }
location ~ /\.(?!well-known) { deny all; }
location ~* \.(sql|md|lock|log)$ { deny all; }
location ^~ /uploads/ {
    location ~ \.php$ { deny all; }
}
```

---

## 8. Backup & pembaruan

- **Backup**: aaPanel → **Cron** → tambahkan *Backup Site* dan *Backup Database* (harian).
  Data penting ada di database serta folder `storage/uploads/` dan `uploads/`.
- **Pembaruan**: timpa semua file **kecuali** `config/config.php`, `storage/`, dan `uploads/`.
  Struktur database diperbarui otomatis saat halaman pertama dibuka setelah pembaruan
  (tidak perlu menjalankan installer lagi). Backup database terlebih dahulu.

---

## Akun demo

Jika memilih memasang data demo:

| Peran | Login | Password |
|---|---|---|
| Guru/Dosen | guru@demo.test | guru12345 |
| Siswa/Mahasiswa | siswa@demo.test (NIS 2024001) | siswa12345 |
| Siswa/Mahasiswa | siswa2@demo.test, siswa3@demo.test | siswa12345 |
| Pendaftar (menunggu verifikasi) | putri@demo.test, fajar@demo.test | siswa12345 |

Kode kelas demo: **MTK10X** (Matematika) dan **WEB101** (Pemrograman Web, kelas terbuka).
Hapus atau nonaktifkan akun demo sebelum dipakai sungguhan.
