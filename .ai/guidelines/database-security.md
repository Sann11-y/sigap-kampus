# Aturan Keras Keamanan Basis Data — SIGAP Kampus (`db_sigap_kampus`)

Dokumen ini adalah pedoman wajib bagi agen AI dan pengembang saat menulis kode migrasi, model, kontroler, *middleware*, *policy*, maupun skrip SQL pada proyek **SIGAP Kampus** (Laravel 13, PHP 8.5, MySQL 9.7.1).

---

## 1. Pilar 1: RBAC, *Separation of Duties*, Anti-IDOR, & *Least Privilege* MySQL

### A. 4 Peran Aplikasi (`users.role`)
1. `pelapor` (dengan kolom `reporter_type`: `mahasiswa` atau `dosen`): hanya boleh membaca/mengubah laporan fasilitas dan klaim miliknya sendiri (`reporter_id` / `claimant_id = Auth::id()`). Edit laporan fasilitas hanya diizinkan saat `status = 'menunggu_verifikasi'`.
2. `petugas` (Petugas/Teknisi Sarpras): hanya boleh melihat dan memperbarui tiket perbaikan yang ditugaskan kepadanya (`assigned_to = Auth::id()`).
3. `admin` (Admin Sarpras): mengelola master data (`locations`, `categories`), memverifikasi & menugaskan tiket fasilitas, menetapkan `priority`, mengonfirmasi selesai atau `reopen`, mengelola katalog *lost and found*, dan satu-satunya peran yang berwenang mendekripsi `item_claims.secret_proof_description`. **Dilarang** mengakses `/superadmin/*` dan `audit_logs`.
4. `superadmin`: mengelola akun pengguna (`users.role`, `users.is_active`) dan memantau `audit_logs` secara **read-only**. **Dilarang** mengintervensi transaksi operasional dan **dilarang** membaca `secret_proof_description` terdekripsi. Superadmin tidak boleh menonaktifkan atau menurunkan peran akunnya sendiri.

### B. Autentikasi Terpadu & Anti-IDOR
* Gunakan **Unified Login** (`/login`) untuk 4 peran dengan *Role-Based Redirect*. **Dilarang** membuat rute `/register` (akun dibuat oleh Superadmin).
* Terapkan *Laravel Policy* dan *Middleware* pada setiap rute berparameter ID. Setiap pelanggaran otorisasi atau IDOR wajib mengembalikan `HTTP 403 Forbidden` dan mencatat peristiwa `ACCESS_DENIED` ke `audit_logs`.

### C. Pemisahan 3 Akun MySQL & Kebijakan *Zero-DELETE*
* **Dilarang** memakai akun `root` pada aplikasi Laravel.
* **`sigap_admin@localhost`** (koneksi `mysql_migration`): khusus `php artisan migrate`, `CREATE VIEW`, `SHOW VIEW`, `TRIGGER`, pengujian pada `db_sigap_kampus_test`, dan `mysqldump --triggers --routines`.
* **`sigap_app@localhost`** (koneksi baku `mysql`): **Zero-DELETE total**. Hanya memiliki izin `SELECT`, `INSERT`, `UPDATE` pada 7 tabel operasional (`users`, `locations`, `categories`, `facility_reports`, `lost_found_items`, `item_claims`, `notifications`), hanya `SELECT` dan `INSERT` pada `audit_logs` (*append-only*), serta `SELECT` pada `v_rekap_statistik_sigap`. Tanpa `DELETE`, `DROP`, `ALTER`, `TRUNCATE`, maupun `GRANT`.
* **`sigap_readonly@localhost`**: hanya `SELECT` pada `v_rekap_statistik_sigap` (dibuat dengan `SQL SECURITY DEFINER`). Akses langsung ke tabel fisik harus ditolak (`ERROR 1142`).
* **Konfigurasi Sesi Wajib:** `SESSION_DRIVER=file` dan `CACHE_STORE=file` di `.env` agar proses *logout* tidak memicu perintah `DELETE` ke MySQL.
* **Soft Deactivation:** Gunakan kolom boolean `is_active = false` untuk menonaktifkan pengguna, lokasi, dan kategori. Gunakan `ON DELETE RESTRICT` atau `ON DELETE SET NULL` pada *Foreign Key*.

---

## 2. Pilar 2: Kriptografi *Data at Rest* (Bcrypt & AES-256)

* **Kata Sandi (`users.password`):** Wajib menggunakan *hashing* satu arah Bcrypt (`'password' => 'hashed'` atau `Hash::make()`), menghasilkan awalan `$2y$`.
* **Enkripsi Pra-Penyimpanan (`Pre-Storage Encryption`):**
  * Kolom `users.phone_number` dan `item_claims.secret_proof_description` wajib bertipe `TEXT` (bukan `VARCHAR` pendek).
  * Gunakan Laravel *Encrypted Casting* (`'encrypted'`) yang menerapkan **AES-256-CBC + HMAC-SHA256** (*Encrypt-then-MAC*) dengan kunci `APP_KEY` terpisah di `.env`.
  * **Dilarang** memakai fungsi SQL `AES_ENCRYPT()`/`AES_DECRYPT()` di dalam kueri MySQL agar kunci tidak tercatat di *General Query Log*.
  * **Dilarang** mencetak nilai mentah `password`, `phone_number`, atau `secret_proof_description` ke dalam log Laravel maupun `audit_logs`.

---

## 3. Pilar 3: Pencegahan *SQL Injection*

* Seluruh kueri wajib menggunakan **Eloquent ORM** atau **Query Builder** dengan *PDO Prepared Statements* (*parameter binding*).
* **Dilarang** menggabungkan input pengguna secara langsung ke dalam `DB::raw()`, `whereRaw()`, atau `orderByRaw()` tanpa *binding* parameter (`?`).
* Seluruh formulir wajib divalidasi menggunakan kelas `FormRequest` yang ketat, dan server MySQL 9.7.1 wajib mengaktifkan `STRICT_TRANS_TABLES`.

---

## 4. Pilar 4: *Audit Logging* Dua Lapis & 4 *MySQL Triggers*

* Tabel `audit_logs` bersifat **append-only** (tanpa `UPDATE` dan tanpa `DELETE` bagi `sigap_app`).
* **Lapisan Aplikasi (`LARAVEL_APP`):** Mencatat `LOGIN_FAILED` (beserta `ip_address`) dan `ACCESS_DENIED` (`403 Forbidden`).
* **Lapisan Basis Data (`MYSQL_TRIGGER`):** Pasang 4 *MySQL Triggers* melalui Laravel Migration (koneksi `mysql_migration`, dengan prasyarat `SET PERSIST log_bin_trust_function_creators = 1;` pada MySQL 9.7.1):
  1. `AFTER UPDATE` pada `facility_reports` (perubahan status laporan).
  2. `BEFORE DELETE` pada `facility_reports` (merekam upaya penghapusan langsung).
  3. `AFTER UPDATE` pada `item_claims` (keputusan verifikasi klaim).
  4. `AFTER UPDATE` pada `users` (perubahan `role` atau `is_active`).
* **Akurasi Forensik Wajib:** Setiap *trigger* wajib memakai fungsi **`USER()`** (bukan `CURRENT_USER()`) untuk mengisi kolom `db_user`, sehingga transaksi sah via `sigap_app@localhost` dapat dibedakan dari akses *bypass* `root@localhost`.
* Simpan *snapshot* kolom non-sensitif pada `old_values` dan `new_values` bertipe `JSON`.