# SIGAP Kampus

**Sistem Informasi Gangguan Fasilitas, Aduan, dan Penemuan Barang (*Lost & Found*)** berbasis web untuk lingkungan perguruan tinggi. Proyek ini dibangun menggunakan **Laravel 13** dan **MySQL 9.7.1** dengan penerapan keamanan basis data berlapis (*secure by design*).

---

## Fitur & Pilar Keamanan Utama

1. **Kontrol Akses Berlapis (RBAC, *Separation of Duties*, Anti-IDOR, & *Least Privilege*):**
   * Empat peran terpadu melalui satu pintu masuk (`/login`): **Pelapor (Mahasiswa/Dosen)**, **Petugas/Teknisi Sarpras**, **Admin Sarpras**, dan **Superadmin**.
   * Pemisahan tiga akun MySQL (`sigap_admin`, `sigap_app` dengan kebijakan **Zero-DELETE**, dan `sigap_readonly` khusus pembacaan *View* `v_rekap_statistik_sigap`).
2. **Kriptografi *Data at Rest*:**
   * *Hashing* satu arah **Bcrypt** pada kata sandi pengguna.
   * Enkripsi pra-penyimpanan **AES-256-CBC + HMAC-SHA256** (*Laravel Encrypted Casting*) pada nomor telepon pelapor dan bukti rahasia klaim barang dengan kunci `APP_KEY` terpisah di `.env`.
3. **Pencegahan *SQL Injection*:**
   * Penggunaan *Eloquent ORM*, *PDO Prepared Statements* (*parameter binding*), validasi `FormRequest`, dan mode ketat `STRICT_TRANS_TABLES`.
4. **Pencatatan Jejak Audit (*Audit Logging*) & 4 *MySQL Triggers*:**
   * Tabel `audit_logs` bersifat *append-only* yang menangkap log aplikasi (`LOGIN_FAILED`, `ACCESS_DENIED`) serta 4 *MySQL Triggers* sisi server menggunakan fungsi forensik `USER()`.

---

## *Tech Stack*

* **Backend:** PHP 8.5, Laravel 13
* **Database:** MySQL 9.7.1 (InnoDB, 8 Tabel 3NF, 1 *View*, 4 *Triggers*)
* **Frontend:** Blade, Tailwind CSS v4, Preline UI Free, Vite
* **Lingkungan Lokal:** Laravel Herd, DBngin, phpMyAdmin, VS Code, Git

---

## Panduan Instalasi Lokal (Untuk Anggota Tim)

### 1. Prasyarat
Pastikan perangkat sudah terpasang **Laravel Herd** (PHP 8.5 & Node.js LTS), **DBngin** (layanan MySQL 9.7.1 aktif di *port* `3306`), dan **Git**.

### 2. Clone Repositori & Pasang Dependensi
```bash
git clone <URL_REPOSITORI_GITHUB_SIGAP_KAMPUS>
cd sigap-kampus
composer install
npm install
```

### 3. Konfigurasi Lingkungan (`.env`)
Salin berkas contoh dan buat kunci aplikasi baru:
```bash
copy .env.example .env
php artisan key:generate
```
Pastikan pada berkas `.env` lokal Anda:
* `SESSION_DRIVER=file` dan `CACHE_STORE=file` aktif.
* `DB_USERNAME=sigap_app` dan `DB_MIGRATION_USERNAME=sigap_admin` diisi sesuai kata sandi lokal yang Anda buat pada langkah berikutnya.

> **Peringatan Keamanan:** Jangan pernah melakukan *commit* berkas `.env` atau kata sandi asli ke repositori Git. Pastikan `.env` selalu tercantum pada `.gitignore`.

### 4. Penyiapan Basis Data & 3 Akun MySQL 9.7.1
1. Masuk ke konsol MySQL 9.7.1 (`mysql -u root -p`).
2. Aktifkan izin pembuatan *trigger*:
   ```sql
   SET PERSIST log_bin_trust_function_creators = 1;
   ```
3. Jalankan skrip *template* pembuatan skema `db_sigap_kampus` dan 3 akun (`sigap_admin`, `sigap_app`, `sigap_readonly`) dari berkas `database/sql/setup_mysql_roles.example.sql` dengan mengganti kata sandi *placeholder* memakai kata sandi lokal Anda.

### 5. Migrasi Skema, *Seeder*, & Jalankan Aset
```bash
php artisan migrate --database=mysql_migration --seed
npm run dev
```
Akses aplikasi melalui peramban pada `http://sigap-kampus.test`.

---

## Alur Kolaborasi Git Tim

1. Selalu tarik pembaruan terbaru sebelum mulai bekerja: `git pull origin main`.
2. Buat cabang baru untuk setiap fitur/modul (jangan *push* langsung ke `main`):
   ```bash
   git checkout -b fitur/nama-modul
   ```
3. Setelah selesai dan lolos pengujian lokal (`php artisan test`), lakukan *push* dan buat **Pull Request** ke cabang `main` untuk ditinjau.