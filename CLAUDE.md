<laravel-boost-guidelines>
=== .ai/database-security copy rules ===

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

=== .ai/database-security rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
