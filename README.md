# IMPLEMENTASI LOST & FOUND UNINDRA PGRI

Aplikasi web Lost & Found Universitas Indraprasta PGRI yang digunakan untuk membantu mahasiswa melaporkan barang hilang, menemukan barang, dan mengajukan klaim terhadap barang temuan.

## 🛠️ Teknologi yang Digunakan

- PHP
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- Bootstrap (jika digunakan pada halaman aplikasi)
- XAMPP
- phpMyAdmin

## 📋 PERSIAPAN

Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:

1. XAMPP
2. Web browser
3. File proyek Lost & Found

## 🚀 CARA MENJALANKAN APLIKASI

### 1. Persiapan Folder Proyek

1. Ekstrak folder proyek `projek_rpl_implementasi`.
2. Pindahkan folder tersebut ke direktori:

   `C:\xampp\htdocs\`

3. Pastikan struktur folder proyek sudah benar.

### 2. Menjalankan XAMPP

1. Buka XAMPP Control Panel.
2. Klik **Start** pada Apache.
3. Klik **Start** pada MySQL.
4. Pastikan keduanya sudah berjalan.

### 3. Import Database

1. Buka browser dan akses `http://localhost/phpmyadmin`.
2. Buat database baru dengan nama `lost_found`.
3. Klik database `lost_found`.
4. Pilih menu **Import**.
5. Klik **Choose File**, lalu pilih file `database.sql` dari folder proyek.
6. Klik **Import** atau **Go**.
7. Pastikan tabel berikut berhasil dibuat:
   - `login`
   - `profil`
   - `barang`
   - `klaim`

**Catatan:** File `database.sql` sudah berisi struktur tabel beserta data awal untuk keperluan demonstrasi.

### 4. Konfigurasi Database

Secara default, koneksi database menggunakan konfigurasi XAMPP:

- Host: `localhost`
- Username: `root`
- Password: kosong
- Database: `lost_found`

Jika konfigurasi MySQL berbeda, sesuaikan file `koneksi.php`.

### 5. Membuat Akun Admin

1. Buka alamat berikut melalui browser:

   `http://localhost/projek_rpl_implementasi/buat_admin.php`

2. Jika muncul pesan akun admin berhasil dibuat, proses pembuatan akun selesai.
3. Setelah berhasil, hapus file `buat_admin.php` dari folder proyek.

Jika akun admin sudah tersedia di database, file tersebut tidak perlu dijalankan kembali.

### 6. Membuka Aplikasi

Buka alamat berikut melalui browser:

`http://localhost/projek_rpl_implementasi/login.php`

Aplikasi siap digunakan.

## 🔐 AKUN ADMIN

Akun admin dibuat melalui file `buat_admin.php`.

- Email: `admin@gmail.com`
- Password default: `admin123`

**Penting:** Ganti password default setelah login pertama untuk menjaga keamanan akun.

## ✨ FITUR APLIKASI

### Pengguna (Mahasiswa)

- Login menggunakan NPM atau email.
- Melihat dashboard pengguna.
- Melihat daftar barang hilang dan ditemukan.
- Melakukan pencarian barang.
- Membuat laporan barang hilang.
- Membuat laporan barang ditemukan.
- Mengunggah foto barang.
- Mengajukan klaim barang temuan.
- Melihat status pengajuan klaim.
- Melihat dan mengubah profil pribadi.

### Admin

- Login sebagai admin.
- Melihat dashboard admin.
- Mengelola data barang.
- Melihat laporan barang dari pengguna.
- Mengedit dan menghapus data barang sesuai ketentuan sistem.
- Melihat daftar akun mahasiswa.
- Membuat akun mahasiswa.
- Memverifikasi pengajuan klaim.
- Menyetujui atau menolak pengajuan klaim.

## 🗄️ STRUKTUR DATABASE

Database yang digunakan bernama `lost_found`, dengan empat tabel utama:

| Nama Tabel | Fungsi |
|---|---|
| `login` | Menyimpan data akun dan hak akses pengguna. |
| `profil` | Menyimpan informasi profil mahasiswa. |
| `barang` | Menyimpan data laporan barang hilang dan ditemukan. |
| `klaim` | Menyimpan data pengajuan dan hasil verifikasi klaim. |

## 📁 FOLDER UPLOADS

Folder `uploads` digunakan untuk menyimpan foto barang yang diunggah oleh pengguna.

Pastikan folder `uploads` tersedia di dalam direktori proyek dan dapat ditulisi oleh Apache/PHP.

Ketentuan upload foto:

- Format: JPG, JPEG, PNG, dan WEBP.
- Ukuran maksimal: 4 MB.

**Catatan:** Foto barang tidak tersimpan di dalam file SQL. Oleh karena itu, folder `uploads` perlu disertakan saat membagikan proyek.

## ⚠️ CATATAN PENTING

- Akun mahasiswa hanya dapat dibuat oleh admin melalui menu **Tambah Mahasiswa**.
- Pengguna dan admin menggunakan halaman login yang sama.
- Hak akses halaman dibedakan berdasarkan role akun.
- Jangan menjalankan file `set_pass.php` lama karena sudah tidak digunakan.
- Pastikan Apache dan MySQL aktif sebelum membuka aplikasi.
- File `buat_admin.php` harus dihapus setelah akun admin berhasil dibuat.
- Jika repository bersifat publik, gunakan data demonstrasi dan hindari mengunggah informasi pribadi pengguna.

## 👩‍💻 PENGEMBANG

Proyek ini dibuat untuk memenuhi tugas mata kuliah Rekayasa Perangkat Lunak (RPL) di Universitas Indraprasta PGRI.
