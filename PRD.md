# Product Requirements Document (PRD) — SIGAP Kampus (Final v1.4)

## 1. Ringkasan Proyek

**SIGAP Kampus** (*Sistem Informasi Gangguan Fasilitas, Aduan, dan Penemuan Barang*) adalah aplikasi web operasional terpadu untuk perguruan tinggi yang menggabungkan layanan pelaporan kerusakan fasilitas kampus dan layanan barang hilang/temuan (*Lost & Found*) dalam satu sistem yang menerapkan keamanan basis data berlapis (*secure by design*).

* **Tech Stack Terkunci:** PHP 8.5, Laravel 13 (MVC + *Service Layer*), MySQL 9.7.1 (InnoDB), Blade SSR, Tailwind CSS v4, dan **Preline UI Free (Open Source)**.
* **Lingkungan Lokal:** Laravel Herd, DBngin, phpMyAdmin, VS Code, Git, dan Google Chrome.

---

## 2. Aktor & Matriks Hak Akses (RBAC, *Separation of Duties*, Anti-IDOR)

Seluruh 4 peran masuk melalui **Unified Login** (`/login`) dengan *Role-Based Redirect* otomatis. **Tidak ada pendaftaran mandiri (`/register`)**; seluruh akun dikelola oleh Superadmin.

| Peran (`users.role`) | Ruang Lingkup Akses | Batasan Anti-IDOR & *Separation of Duties* | Penghapusan |
| :--- | :--- | :--- | :--- |
| **Pelapor** (`pelapor`, dengan `reporter_type`: `mahasiswa` / `dosen`) | Membuat & memantau laporan fasilitas, memberi *rating* 1–5 (saat `selesai`), memposting barang hilang/temuan, mengajukan & memantau klaim, menerima notifikasi, dan menyunting profil terbatas. | Hanya dapat mengakses tiket (`reporter_id`) dan klaim (`claimant_id`) miliknya sendiri. Edit laporan fasilitas hanya diizinkan saat `status = 'menunggu_verifikasi'`. **Tidak memilih `priority`.** | **Zero-DELETE** |
| **Petugas/Teknisi** (`petugas`) | Melihat daftar tugas perbaikan, mengubah status ke `sedang_dikerjakan`, mengunggah foto bukti perbaikan (*after*) + `technician_note` ke `menunggu_konfirmasi_admin`, dan menyunting profil terbatas. | Hanya dapat mengakses tiket dengan `assigned_to = Auth::id()`. Tidak memiliki akses ke klaim barang, master data, manajemen akun, maupun `audit_logs`. | **Zero-DELETE** |
| **Admin Sarpras** (`admin`) | Mengelola master `locations` & `categories`, memverifikasi laporan fasilitas, menetapkan `priority` & menugaskan teknisi, menolak/mengonfirmasi selesai/*reopen* revisi, mengelola katalog *Lost & Found*, memverifikasi klaim terenkripsi, dan mengekspor rekap CSV. | Satu-satunya peran yang berwenang mendekripsi `item_claims.secret_proof_description`. **Dilarang** mengakses manajemen akun `/superadmin/users` dan `audit_logs`. | **Zero-DELETE** (*Soft Deactivation* `is_active = false`) |
| **Superadmin** (`superadmin`) | Melihat dashboard ringkasan, menambah/mengedit akun pengguna (`role`, `reporter_type`, `is_active`), dan memantau `audit_logs` secara *read-only* beserta deteksi anomali. | **Dilarang** mengintervensi transaksi operasional dan **dilarang** membaca `secret_proof_description` terdekripsi. Tidak dapat menonaktifkan atau menurunkan peran akunnya sendiri. | **Zero-DELETE** (*Soft Deactivation* `is_active = false`; `audit_logs` *append-only*) |

---

## 3. Arsitektur Basis Data (`db_sigap_kampus`)

### 3.1 Delapan Tabel 3NF (InnoDB)
1. **`users`**: `id`, `identity_number` (UNIQUE — NIM/NIDN/NIP), `name`, `email` (UNIQUE), `password` (Bcrypt `$2y$`), `role` (`pelapor`, `petugas`, `admin`, `superadmin`), `reporter_type` (nullable: `mahasiswa`, `dosen`), `phone_number` (**`TEXT`**, AES-256-CBC), `avatar_path`, `is_active` (boolean), timestamps.
2. **`locations`**: `id`, `building_name`, `floor`, `room_name`, `is_active` (boolean), timestamps.
3. **`categories`**: `id`, `name`, `type` (`fasilitas`, `barang`), `description`, `is_active` (boolean), timestamps.
4. **`facility_reports`**: `id`, `ticket_code` (UNIQUE, `FAC-YYYYMM-XXX`), `reporter_id` (FK `users`), `location_id` (FK `locations`), `category_id` (FK `categories`), `assigned_to` (nullable FK `users`), `title`, `description`, `damage_photo_path`, `repair_proof_path`, `priority` (`rendah`, `sedang` [default], `tinggi`, `darurat`), `status` (`menunggu_verifikasi`, `ditugaskan`, `sedang_dikerjakan`, `menunggu_konfirmasi_admin`, `selesai`, `ditolak`), `admin_note`, `technician_note`, `rating` (nullable 1–5), `rating_comment`, `completed_at`, timestamps.
5. **`lost_found_items`**: `id`, `item_code` (UNIQUE, `LNF-YYYYMM-XXX`), `reporter_id` (FK `users`), `location_id` (FK `locations`), `category_id` (FK `categories`), `type` (`lost`, `found`), `item_name`, `public_description`, `incident_date`, `storage_location` (wajib jika `type = 'found'`), `item_photo_path`, `status` (`dicari`, `diamankan_di_sarpras`, `proses_klaim`, `sudah_dikembalikan`), timestamps.
6. **`item_claims`**: `id`, `item_id` (FK `lost_found_items`), `claimant_id` (FK `users`), `verified_by` (nullable FK `users`), `secret_proof_description` (**`TEXT`**, AES-256-CBC), `ownership_proof_photo`, `status` (`menunggu_verifikasi`, `disetujui`, `ditolak`), `admin_verification_note`, `handed_over_at`, timestamps.
7. **`notifications`**: `id`, `user_id` (FK `users`), `type` (`fasilitas`, `lost_found`, `keamanan`), `title`, `message`, `reference_code`, `target_url`, `is_read` (boolean), timestamps.
8. **`audit_logs`** (*append-only*): `id`, `source` (`LARAVEL_APP`, `MYSQL_TRIGGER`), `action`, `user_id` (nullable), `db_user` (diisi fungsi `USER()` pada trigger), `table_name`, `record_id`, `old_values` (`JSON`), `new_values` (`JSON`), `ip_address`, `created_at`.

### 3.2 Satu *View* & Empat *MySQL Triggers*
* **View `v_rekap_statistik_sigap`** (`SQL SECURITY DEFINER`): Menyajikan agregasi jumlah laporan per status, prioritas `darurat`/`tinggi` aktif, rata-rata *rating* perbaikan, jumlah barang dikembalikan, dan klaim menunggu verifikasi tanpa mengekspos data pribadi.
* **4 *MySQL Triggers*** (dibuat `sigap_admin` via Migration dengan `SET PERSIST log_bin_trust_function_creators = 1;`, wajib memakai **`USER()`**, dan mengecualikan kolom `password`, `phone_number`, `secret_proof_description`):
  1. `AFTER UPDATE` pada `facility_reports` (perubahan status).
  2. `BEFORE DELETE` pada `facility_reports` (upaya hapus langsung).
  3. `AFTER UPDATE` pada `item_claims` (keputusan verifikasi klaim).
  4. `AFTER UPDATE` pada `users` (perubahan `role` atau `is_active`).

### 3.3 Pemisahan Tiga Akun MySQL (*Least Privilege*)
* **`sigap_admin@localhost`** (`mysql_migration`): DDL/DML penuh untuk migrasi, *View*, *Triggers*, pengujian `db_sigap_kampus_test`, dan `mysqldump --triggers --routines`.
* **`sigap_app@localhost`** (`mysql` default): **Zero-DELETE** (`SELECT`, `INSERT`, `UPDATE` pada 7 tabel operasional; `SELECT`, `INSERT` saja pada `audit_logs`; `SELECT` pada `v_rekap_statistik_sigap`). Wajib dipasangkan dengan `SESSION_DRIVER=file` dan `CACHE_STORE=file`.
* **`sigap_readonly@localhost`**: Hanya `SELECT` pada `v_rekap_statistik_sigap` (ditolak `ERROR 1142` untuk seluruh tabel fisik).

---

## 4. Alur Bisnis & Validasi Kunci

1. **Pengaduan Fasilitas:**
   * `menunggu_verifikasi` $\rightarrow$ Admin verifikasi + tetapkan `priority` + pilih `assigned_to` (`ditugaskan`) atau tolak (`ditolak`, wajib `admin_note`).
   * Teknisi klik mulai (`sedang_dikerjakan`) $\rightarrow$ unggah `repair_proof` (*after*) + `technician_note` (`menunggu_konfirmasi_admin`).
   * Admin konfirmasi selesai (`selesai`, isi `completed_at`) atau kembalikan revisi (`reopen` $\rightarrow$ `sedang_dikerjakan`).
   * Pelapor mengisi `rating` (1–5) + `rating_comment` saat `status = 'selesai'` dan `rating IS NULL`.
2. ***Lost & Found* & Klaim Terenkripsi:**
   * Katalog publik & terautentikasi menyatu pada `/lost-found` dan `/lost-found/{id}` (tanpa identitas pelapor).
   * Form posting (`/pelapor/lost-found/create` & `/admin/lost-found/create`): `incident_date <= today`; kolom `storage_location` tampil & wajib secara kondisional hanya jika `type = 'found'`.
   * Pengajuan klaim: `secret_proof_description` dienkripsi otomatis AES-256-CBC + HMAC-SHA256 melalui *Encrypted Casting* Laravel 13 sebelum masuk MySQL.
   * Verifikasi Admin: jika `disetujui`, status barang otomatis menjadi `sudah_dikembalikan` dan `handed_over_at` terisi; jika `ditolak`, wajib mengisi `admin_verification_note`.
3. **Profil Akun (`/profil`):**
   * `name`, `identity_number`, `email`, `role`, dan `reporter_type` bersifat **read-only (paten)**.
   * Pengguna hanya dapat mengubah `phone_number` (AES-256), `avatar`, dan kata sandi (`current_password`, min 8 karakter huruf+angka).
4. **Export CSV (`/admin/export/csv`):**
   * Native PHP dengan sanitasi anti-*CSV Formula Injection* (menetralkan awalan `=`, `+`, `-`, `@`).
5. **Deteksi Anomali *Audit Log* (`/superadmin/audit-logs`):**
   * Menampilkan *banner* peringatan otomatis jika terdeteksi $\ge 5$ `LOGIN_FAILED` dari satu IP dalam 24 jam, lonjakan `ACCESS_DENIED` (`403`), atau baris `MYSQL_TRIGGER` dengan `db_user` selain `sigap_app@localhost`.

---

## 5. Daftar Lengkap 25 Halaman & Rute

### A. Publik, Auth, & Bersama (7 Halaman — Desktop & Mobile)
1. `/` — Landing Page Publik
2. `/lost-found` — Katalog *Lost & Found* Terpadu
3. `/lost-found/{id}` — Detail Barang & Form Klaim Rahasia
4. `/login` — Unified Login (tanpa `/register`)
5. `403 Forbidden` — Halaman Penolakan Akses (RBAC / Anti-IDOR)
6. `/profil` — Profil Akun (*read-only* identitas, edit HP AES-256, avatar, password)
7. `/notifikasi` — Pusat Notifikasi Lengkap

### B. Portal Pelapor (6 Halaman — Desktop & Mobile)
8. `/pelapor/dashboard` — Dashboard Pelapor
9. `/pelapor/fasilitas` — Riwayat Laporan Fasilitas Saya
10. `/pelapor/fasilitas/create` & `/{id}/edit` — Form Buat/Edit Laporan Fasilitas (tanpa `priority`)
11. `/pelapor/fasilitas/{id}` — Detail Laporan, *Vertical Stepper*, *Before-After*, & *Rating*
12. `/pelapor/lost-found/create` & `/{id}/edit` — Form Posting/Edit Barang (`storage_location` kondisional)
13. `/pelapor/klaim-saya` — Daftar Klaim Saya

### C. Portal Petugas/Teknisi (2 Halaman — Desktop & Mobile)
14. `/petugas/tasks` — Daftar Tugas Perbaikan (`assigned_to = Auth::id()`)
15. `/petugas/tasks/{id}` — Detail Tugas, Mulai Kerjakan, & Upload Bukti Selesai (*After*)

### D. Portal Admin Sarpras (7 Halaman — *Desktop-First*)
16. `/admin/dashboard` & `/admin/export/csv` — Dashboard Statistik (`v_rekap_statistik_sigap`) & Export CSV
17. `/admin/fasilitas` — Daftar Laporan Fasilitas
18. `/admin/fasilitas/{id}` — Detail & Panel Kelola Laporan (Verifikasi, `priority`, Tugaskan, Selesai, *Reopen*, Tolak)
19. `/admin/lost-found` (`/create`, `/{id}/edit`) — Kelola Katalog *Lost & Found*
20. `/admin/claims` & `/{id}` — Antrean & Verifikasi Klaim Terenkripsi (Dekripsi AES-256 khusus `admin`)
21. `/admin/locations` — Master Data Lokasi (*Soft Deactivation*)
22. `/admin/categories` — Master Data Kategori (*Soft Deactivation*)

### E. Portal Superadmin (3 Halaman — *Desktop-First*)
23. `/superadmin/dashboard` — Dashboard Superadmin
24. `/superadmin/users` (`/create`, `/{id}/edit`) — Manajemen Pengguna (`reporter_type` kondisional, *Soft Deactivation*, proteksi akun sendiri)
25. `/superadmin/audit-logs` & `/{id}` — Monitoring *Security Audit Log* (*Read-Only*, Deteksi Anomali, *JSON Diff Viewer*)