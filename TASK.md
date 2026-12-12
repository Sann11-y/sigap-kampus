# Daftar Tugas & *Milestone Gate* — SIGAP Kampus

Gunakan daftar ini untuk memantau progres pembangunan aplikasi di Antigravity IDE sekaligus menandai pengambilan tangkapan layar (*screenshot*) untuk Bab III Makalah Web Pro II dan Bab IV Buku KBD.

---

## Fase 0: Fondasi Lingkungan & Repositori (Bahan Bab 4.1 KBD)
- [ ] Instalasi Laravel Herd (PHP 8.5 + Node.js LTS), DBngin (MySQL 9.7.1), phpMyAdmin, VS Code, dan Git.
- [ ] Jalankan `SET PERSIST log_bin_trust_function_creators = 1;` dan cek `STRICT_TRANS_TABLES`.
- [ ] Inisialisasi Laravel 13 di folder *Herd Path* + pasang `preline` (`npm install preline`).
- [ ] Atur `.env` (`SESSION_DRIVER=file`, `CACHE_STORE=file`, koneksi `mysql` & `mysql_migration`) dan cek `git check-ignore -v .env`.
- [ ] Simpan file `.md` (`.ai/guidelines/*`, `PRD.md`, `DESIGN.md`, `README.md`) lalu jalankan `php artisan boost:update`.
- [ ] Salin aset `kit/web-icons/*` ke `public/` dan `kit/masters/*.svg` ke `public/images/brand/`.
- [ ] *Screenshot:* `Gambar 4.1` – `Gambar 4.6` (arsipkan di `docs/bukti-screenshot/4.1-instalasi/`).

## Fase 1: Skema Basis Data, 3 Akun MySQL, & *Triggers* (Bahan Bab 4.3 & 4.4 KBD)
- [ ] Buat `database/sql/setup_mysql_roles.example.sql` dan jalankan pembuatan `sigap_admin`, `sigap_app` (*Zero-DELETE*), dan `sigap_readonly`.
- [ ] Buat *Migration* 8 tabel 3NF (`users`, `locations`, `categories`, `facility_reports`, `lost_found_items`, `item_claims`, `notifications`, `audit_logs`).
- [ ] Buat *Migration* `v_rekap_statistik_sigap` (`SQL SECURITY DEFINER`) dan 4 *MySQL Triggers* (menggunakan `USER()`).
- [ ] Buat *Database Seeder* untuk 4 akun peran, data lokasi, kategori, dan contoh data realistis kampus.
- [ ] Jalankan `php artisan migrate --database=mysql_migration --seed`.

## Fase 2: *Layout Master Lock*, Publik, & *Unified Auth* (Gate 1)
- [ ] Kunci `layouts/app.blade.php`, *Topbar* Publik/Pelapor, *Sidebar* Petugas/Admin/Superadmin, *Bottom Nav* Mobile (`pb-24`), serta komponen Blade Preline UI Free.
- [ ] Bangun Landing Page (`/`), Unified Login (`/login` tanpa `/register`), `403 Forbidden`, `/profil` (`name` *read-only*, `phone_number` AES-256), dan `/notifikasi`.
- [ ] Terapkan pencatatan `LOGIN_FAILED` dan `ACCESS_DENIED` ke `audit_logs`.
- [ ] Jalankan `/ponytail-review` + *Feature Test* Auth & RBAC.

## Fase 3: Modul Pengaduan Fasilitas (Gate 2)
- [ ] Pelapor: Dashboard, Riwayat, Form Buat/Edit (tanpa `priority`, edit khusus `menunggu_verifikasi`), Detail (*Stepper*, *Before-After*, Rating 1–5).
- [ ] Petugas/Teknisi: Daftar Tugas (`assigned_to`), Detail Tugas, Mulai Kerjakan, dan Upload Bukti Selesai (*After*).
- [ ] Admin Sarpras: Daftar & Panel Kelola (Verifikasi, set `priority` & tugaskan teknisi, Tolak, Konfirmasi Selesai, atau *Reopen* revisi).
- [ ] Jalankan `/ponytail-review` + *Feature Test* Anti-IDOR Fasilitas.

## Fase 4: Modul *Lost & Found* & Klaim Terenkripsi (Gate 3)
- [ ] Katalog Terpadu (`/lost-found` & `/{id}`) dengan filter *URL-as-State*.
- [ ] Form Posting/Edit barang (`storage_location` kondisional untuk `found`) dan halaman `/pelapor/klaim-saya`.
- [ ] Form Ajukan Klaim (`secret_proof_description` terenkripsi AES-256-CBC + HMAC-SHA256).
- [ ] Admin Sarpras: Kelola Katalog & Verifikasi Klaim (dekripsi khusus `admin`, setujui $\rightarrow$ `sudah_dikembalikan` + `handed_over_at`, atau tolak).
- [ ] Jalankan `/ponytail-review` + *Feature Test* Enkripsi & Dekripsi Klaim.

## Fase 5: Admin Master Data, Export CSV, & Superadmin (Gate 4 & 5)
- [ ] Admin: Dashboard Statistik (`v_rekap_statistik_sigap`), Export CSV anti-*formula injection*, Master Lokasi & Kategori (*Soft Deactivation* `is_active`).
- [ ] Superadmin: Dashboard, Manajemen Pengguna (`reporter_type` kondisional, *Soft Deactivation*, proteksi akun sendiri).
- [ ] Superadmin: Monitoring `audit_logs` (*read-only*, *banner* deteksi anomali, *JSON Diff Viewer*).
- [ ] Jalankan `/ponytail-review` + *Feature Test* *Separation of Duties*.

## Fase 6: Pengujian Keamanan, *Benchmark*, & Pemeliharaan (Bahan Bab 4.5 & 4.7 KBD + 3.1 E Web Pro 2)
- [ ] Uji `403 Forbidden` (Chrome DevTools) dan `ERROR 1142` di MySQL CLI (`sigap_app` & `sigap_readonly`).
- [ ] Uji inspeksi *ciphertext* Bcrypt & AES-256 di phpMyAdmin.
- [ ] Uji payload *SQL Injection* pada `/login` dan pencarian `/lost-found`.
- [ ] Uji deteksi anomali login berulang dan *bypass* `root@localhost` vs `sigap_app@localhost` pada `audit_logs`.
- [ ] Jalankan skrip *benchmark* perbandingan *response time* (ms) sebelum vs sesudah enkripsi + *trigger*.
- [ ] Uji pencadangan `mysqldump --triggers --routines` oleh `sigap_admin` dan uji pemulihan (*restore*).