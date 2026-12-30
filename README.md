# Omah Laundry — Native PHP & MySQL

Aplikasi manajemen operasional laundry dan pelacakan status pesanan pelanggan untuk **Omah Laundry**, dibangun menggunakan **Native PHP (PDO)**, **MySQL**, **HTML**, **CSS (Tailwind CSS compiled)**, dan **JavaScript**.

## Fitur Utama

- **Pelanggan (Tanpa Login):**
  - Cek status pesanan berdasarkan kode pesanan (`OMH-YYYYMM-NNN`) di halaman utama (`/`) atau langsung di `/track/{kode}`.
  - Timeline progres laundry 7 tahap (`Pakaian Diterima` hingga `Selesai`) beserta timestamp.
  - Informasi estimasi selesai, catatan kendala operasional (jika ada), dan tombol chat WhatsApp Admin dengan pesan kode pesanan otomatis.
- **Pemilik / Admin (`/admin`):**
  - Dashboard ringkasan operasional & pesanan terbaru.
  - Manajemen data pelanggan (tambah, cari, ubah).
  - Manajemen pesanan (daftar, cari, filter status/kendala, tambah pesanan baru dengan kode unik otomatis, detail pesanan, update tahap progres, estimasi tanggal selesai, dan catatan kendala).
  - Manajemen akun karyawan & admin (role-based access control, status aktif/nonaktif).
  - Laporan operasional dengan filter rentang tanggal masuk & distribusi jenis layanan.
  - Pengaturan akun & profil outlet/WhatsApp resmi.
- **Karyawan Setrika (`/karyawan`):**
  - Dashboard antrean setrika (`Dikeringkan`, `Disetrika`, `Dikemas`) dan daftar cucian aktif.
  - Halaman detail tugas setrika untuk memperbarui progres tahap setrika secara aman (dibatasi pada tahap `dikeringkan` – `dikemas`).
  - Pengaturan akun pribadi.

## Struktur Direktori

```
├── api/
│   └── track.php              # Endpoint JSON pelacakan pesanan
├── assets/
│   ├── css/app.css            # Stylesheet hasil kompilasi Tailwind CSS
│   └── js/app.js              # Interaksi UI (modal, filter, kalkulasi biaya, copy, dll.)
├── config/
│   └── database.php           # Konfigurasi koneksi MySQL PDO & loader .env
├── database/
│   └── omah_laundry.sql       # Skema database, relasi, dan data awal (seed)
├── includes/                  # Helper, autentikasi session/CSRF, repository PDO, komponen UI
├── pages/                     # Halaman publik, admin, dan karyawan
├── .env                       # Konfigurasi environment (DB & ADMIN_PASSCODE opsional)
├── .env.example               # Contoh konfigurasi environment
├── .htaccess                  # Routing clean URL untuk Apache / XAMPP
├── index.php                  # Front controller utama
└── router.php                 # Router untuk PHP built-in server
```

## Cara Menjalankan Project

### 1. Persiapan Database MySQL

1. Jalankan layanan **MySQL** (via XAMPP Control Panel / Manager atau MySQL Server).
2. Import file SQL `database/omah_laundry.sql` ke MySQL:
   - **Via phpMyAdmin (XAMPP):** Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu pilih file `database/omah_laundry.sql` dan klik **Go**.
   - **Via Terminal / CLI:**
     ```bash
     mysql -u root < database/omah_laundry.sql
     ```
   File tersebut akan otomatis membuat database `omah_laundry`, seluruh tabel (`users`, `customers`, `orders`, `settings`), relasi foreign key, dan data contoh (`OMH-202612-101` s/d `OMH-202612-105`).

3. Sesuaikan konfigurasi database jika diperlukan di `config/database.php` atau `.env`:
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=omah_laundry
   DB_USER=root
   DB_PASS=
   ```

### 2. Menjalankan Aplikasi

#### Opsi A — Menggunakan XAMPP (Apache + MySQL)
1. Salin atau letakkan folder `Omah-Laundry` ke dalam direktori `htdocs` XAMPP (misalnya `/Applications/XAMPP/htdocs/Omah-Laundry` di macOS atau `C:\xampp\htdocs\Omah-Laundry` di Windows).
2. Pastikan **Apache** dan **MySQL** sudah berjalan di XAMPP.
3. Buka browser dan akses:
   ```
   http://localhost/Omah-Laundry/
   ```

#### Opsi B — Menggunakan PHP Built-in Server
1. Pastikan MySQL sudah berjalan dan `database/omah_laundry.sql` sudah di-import.
2. Jalankan perintah berikut dari root folder project:
   ```bash
   php -S 127.0.0.1:8000 router.php
   ```
3. Buka browser dan akses:
   ```
   http://127.0.0.1:8000/
   ```

## Akses Login Staff

- Jika `ADMIN_PASSCODE` diisi di `.env` (default `.env` saat ini memiliki `ADMIN_PASSCODE=GANTI_PASSCODE`), Anda dapat masuk melalui `/login` menggunakan username `admin` atau `owner` dan passcode tersebut.
- Jika `ADMIN_PASSCODE` dikosongkan dan belum ada admin aktif di tabel `users`, halaman `/login` akan otomatis menampilkan form **Aktivasi Akun Pemilik** untuk membuat akun Admin pertama Anda.
- Setelah masuk sebagai Admin, Anda dapat menambahkan akun **Karyawan** maupun **Admin** lainnya di menu **Karyawan** (`/admin/employees`).
