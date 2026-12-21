<div align="center">
  <img src="public/images/brand/sigap-kampus-horizontal-color.svg" alt="SIGAP Kampus Logo" width="320" />

  <h1>SIGAP Kampus</h1>
  <p><strong>Campus Facility Issue Reporting &amp; Lost-and-Found Management System</strong></p>
  <p>
    A security-first Laravel 13 web platform unifying campus facility maintenance tracking,
    Lost &amp; Found item claims with encrypted proof verification, 4-role RBAC, and dual-layer audit logging.
  </p>

  <p>
    <img src="https://img.shields.io/badge/PHP-8.3%2B%20(8.5)-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
    <img src="https://img.shields.io/badge/MySQL-8.0%2B%20%2F%209.x-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL 8+" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" />
    <img src="https://img.shields.io/badge/Preline_UI-v5-2563EB?style=flat-square" alt="Preline UI v5" />
    <img src="https://img.shields.io/badge/PHPUnit-90%20Tests%20Passing-16A34A?style=flat-square&logo=phpunit&logoColor=white" alt="PHPUnit 90 Tests Passing" />
    <img src="https://img.shields.io/badge/License-All%20Rights%20Reserved-1E293B?style=flat-square" alt="License: All Rights Reserved" />
  </p>
</div>

---

## Overview

**SIGAP Kampus** (*Sistem Informasi Gangguan Fasilitas, Aduan, dan Penemuan Barang*) replaces fragmented WhatsApp chats, manual spreadsheets, and unverified claim desks with a single, transparent web application tailored for higher-education campuses.

Built with **Laravel 13**, **MySQL (InnoDB, 3NF)**, **Blade SSR**, **Tailwind CSS v4**, and **Preline UI v5**, the platform enforces **defense-in-depth security** from the HTTP layer down to the database engine—including strict Role-Based Access Control (RBAC), Anti-IDOR Policies, AES-256-CBC field encryption, Zero-DELETE runtime architecture, and server-side MySQL forensic audit triggers.

---

## Screenshots

| Public Landing Page & Live Campus Statistics | Reporter Ticket Detail (Timeline, Before–After & Rating) |
| :---: | :---: |
| ![Public Landing Page](docs/screenshots/01-landing-page.png) | ![Reporter Detail and Before-After](docs/screenshots/02-reporter-timeline-before-after.png) |
| **Admin Sarpras Ticket Verification & Assignment** | **Superadmin Read-Only Security Audit Log** |
| ![Admin Verification Panel](docs/screenshots/03-admin-ticket-verification.png) | ![Superadmin Audit Log](docs/screenshots/04-superadmin-audit-log.png) |

---

## Core Modules & Role-Based Access Control (4-Role RBAC)

SIGAP Kampus uses a **Unified Login (`/login`)** supporting either **Email** or **Identity Number (NIM/NIDN/NIP)** with automatic role-based routing. Self-registration (`/register`) is intentionally disabled; user accounts are provisioned by Superadmin.

| Role | Primary Responsibilities | Strict Access Boundaries (Separation of Duties) |
| :--- | :--- | :--- |
| **Public Visitor** | View real-time aggregate campus statistics (`v_rekap_statistik_sigap`) and browse the anonymized Lost & Found catalog (`/lost-found`). | Reporter identities, emails, phone numbers, and claim proofs are never exposed publicly. |
| **Pelapor** *(Student / Lecturer)* | Submit facility damage reports with mandatory *Before* photos, edit pending reports, track visual status timelines, rate completed repairs (1–5 stars), post Lost & Found items, and submit encrypted ownership claims. | Scoped strictly to own records (`reporter_id` / `claimant_id = Auth::id()`). Cannot set ticket priority, cannot edit after verification, and cannot claim own posted found items. |
| **Petugas Sarpras** *(Technician)* | View assigned repair queue (`/petugas/tasks`), start work (`sedang_dikerjakan`), and upload *After* completion photo + technician notes. | Scoped strictly to tickets where `assigned_to = Auth::id()`. Cannot access unassigned tickets or admin master data. |
| **Admin Sarpras** *(Operations Admin)* | Triage & assign facility tickets (`priority` + technician), confirm completion or reopen tickets, manage Locations & Categories (Soft Deactivation), verify Lost & Found claims (decrypting `secret_proof_description`), and export formula-safe CSV reports. | Strictly blocked (`403 Forbidden`) from `/superadmin/*` user management and `audit_logs`. |
| **Superadmin** *(Security & IAM)* | Provision accounts, change roles, reset passwords, deactivate accounts (`is_active = false`), and monitor the read-only Security Audit Log with automated anomaly banners & JSON Diff Viewer. | Cannot intervene in operational repair/claim workflows, cannot decrypt `secret_proof_description`, and cannot deactivate or demote their own account. |

---

## Security & Architecture Highlights

- **Clean Layered Architecture:** Organized across **20 Controllers**, **22 FormRequest validators**, **10 Service classes**, **8 Eloquent Models**, **8 Authorization Policies**, **3 Custom Security Middlewares** (`EnsureUserHasRole`, `EnsureUserIsActive`, `PreventPageCaching`), and **52 responsive Blade views** (Desktop Sidebar/Navbar + Mobile Bottom Navigation).
- **Pre-Storage Data-at-Rest Encryption:** Passwords use Bcrypt hashing (`$2y$`); sensitive fields (`users.phone_number` and `item_claims.secret_proof_description`) use Laravel `encrypted` model casting (**AES-256-CBC + HMAC-SHA256**) powered by `APP_KEY`, preventing plaintext leakage into database dumps, query logs, URLs, or audit logs.
- **Anti-IDOR & Anti-Self-Claim Enforcement:** Every ID-bound resource route is guarded by Policies and RBAC middleware. Unauthorized access returns a custom `403 Forbidden` page and immediately records an `ACCESS_DENIED` event in `audit_logs`.
- **Dual-Layer Append-Only Audit Trail:**
  - *Application Layer (`LARAVEL_APP`):* Captures rate-limited `LOGIN_FAILED` (with client IP) and `ACCESS_DENIED` events.
  - *Database Layer (`MYSQL_TRIGGER`):* 4 MySQL Triggers (`facility_reports` `AFTER UPDATE` & `BEFORE DELETE`, `item_claims` `AFTER UPDATE`, `users` `AFTER UPDATE`) record forensic `USER()` into `db_user` and JSON snapshots (`old_values` / `new_values`) while excluding sensitive columns.
  - *Automated Anomaly Detection:* The Superadmin Audit Log flags brute-force spikes (`>= 5 LOGIN_FAILED` per IP in 24h), `403` access-denied spikes, and out-of-band DB changes where `db_user != 'sigap_app@localhost'`.
- **Zero-DELETE & Soft Deactivation:** Master records and users are deactivated via `is_active = false`. Sessions and cache run on `file` drivers (`SESSION_DRIVER=file`, `CACHE_STORE=file`) so the application can run safely under a Zero-DELETE MySQL runtime user.
- **Safe CSV Streaming Export:** Reports stream via `StreamedResponse` and neutralize CSV/Formula Injection payloads (`=`, `+`, `-`, `@`).

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP `8.3+` *(built & tested on `8.5.13`)*, Laravel `13` |
| **Database** | MySQL `8.0+` / `9.x` *(tested on `9.7.1`, InnoDB, 8 Normalized 3NF Tables, 1 `SQL SECURITY DEFINER` View, 4 Triggers)* |
| **Frontend** | Laravel Blade SSR, Tailwind CSS `v4`, Preline UI Free `v5.1`, Vite `8` |
| **Testing** | PHPUnit `12` (`90` tests / `731` assertions using isolated SQLite `:memory:`) |
| **Local Dev & Quality** | Laravel Herd, DBngin, Laravel Pint (PSR-12 / Laravel preset) |

---

## Getting Started (Local Installation)

### Prerequisites

- **PHP `>= 8.3`** (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd` extensions)
- **Composer** `2.x`
- **Node.js `>= 20`** & **npm**
- **MySQL `8.0+` / `9.x`** (or MariaDB) — via Laravel Herd + DBngin, Laragon, XAMPP, or Docker

---

### Option A: Quick Start (Recommended — 1 Standard MySQL Account, ~3 Minutes)

Use this path to evaluate or test the application locally with minimal friction using your standard local MySQL account (e.g., `root`).

1. **Clone the repository**
   ```bash
   git clone https://github.com/Sann11-y/sigap-kampus.git
   cd sigap-kampus
   ```

2. **Install backend & frontend dependencies and build assets**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Create your environment file & generate `APP_KEY`**
   ```bash
   cp .env.example .env
   # Windows Command Prompt: copy .env.example .env
   php artisan key:generate
   ```

4. **Create the MySQL database & verify `.env`**
   Create an empty database named `db_sigap_kampus` in MySQL:
   ```sql
   CREATE DATABASE db_sigap_kampus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Open `.env` and match `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_MIGRATION_USERNAME`, and `DB_MIGRATION_PASSWORD` to your local MySQL credentials (defaults in `.env.example` are `root` with an empty password).

   > **MySQL 8/9 Binary Logging Note:** If trigger creation raises `ERROR 1419` when using a non-`SUPER` MySQL user, run `SET GLOBAL log_bin_trust_function_creators = 1;` once as `root`.

5. **Run migrations (8 tables, 1 View, 4 Triggers) & seed demo data**
   ```bash
   php artisan migrate --database=mysql_migration --seed
   ```

6. **Link public storage** *(required for uploaded Before–After photos, avatars, and Lost & Found images)*
   ```bash
   php artisan storage:link
   ```

7. **Start the application**
   ```bash
   php artisan serve
   ```
   Open **[http://127.0.0.1:8000](http://127.0.0.1:8000)** in your browser *(or `http://sigap-kampus.test` if using Laravel Herd)*.

   > **Audit Log Note (Quick Start):** When running under `root` instead of `sigap_app`, updating tickets/claims/users will intentionally display the `Trigger Non-sigap_app (root@localhost)` anomaly banner in `/superadmin/audit-logs`—demonstrating the out-of-band DB-user detector in action. Use **Option B** below for a clean zero-anomaly baseline.

---

### Option B: Hardened 3-Role MySQL Setup (Optional Least-Privilege Mode)

To reproduce the full production-style database security posture (**Zero-DELETE** runtime user `sigap_app`, DDL owner `sigap_admin`, and view-only `sigap_readonly`), follow [`database/sql/setup_mysql_roles.example.sql`](./database/sql/setup_mysql_roles.example.sql):

1. Open [`database/sql/setup_mysql_roles.example.sql`](./database/sql/setup_mysql_roles.example.sql) and replace all `CHANGE_ME_*` placeholders with strong local passwords.
2. Execute **PHASE 1** as MySQL `root` (creates `db_sigap_kampus`, enables `log_bin_trust_function_creators`, and creates `sigap_admin@localhost`).
3. Set `DB_MIGRATION_USERNAME=sigap_admin` and `DB_MIGRATION_PASSWORD=<your_admin_password>` in `.env`, then run:
   ```bash
   php artisan migrate --database=mysql_migration --seed
   ```
4. Execute **PHASE 2** as MySQL `root` (grants Zero-DELETE privileges to `sigap_app@localhost` and view-only access to `sigap_readonly@localhost`).
5. Update `.env` so `DB_USERNAME=sigap_app` and `DB_PASSWORD=<your_app_password>`, ensure `SESSION_DRIVER=file` and `CACHE_STORE=file`, then run `php artisan storage:link` and `php artisan serve`.

---

## Demo Accounts (Seeded)

After running `--seed`, log in at **`/login`** using any of the seeded emails below (or their seeded identity numbers). All seeded accounts share the default development password **`Sigap2026!`**.

| Role | Email | Default Password | Dashboard Route |
| :--- | :--- | :--- | :--- |
| **Superadmin** | `superadmin@sigap.kampus.ac.id` | `Sigap2026!` | `/superadmin/dashboard` |
| **Admin Sarpras** | `admin@sigap.kampus.ac.id` | `Sigap2026!` | `/admin/dashboard` |
| **Petugas Sarpras #1** | `petugas@sigap.kampus.ac.id` | `Sigap2026!` | `/petugas/tasks` |
| **Petugas Sarpras #2** | `petugas2@sigap.kampus.ac.id` | `Sigap2026!` | `/petugas/tasks` |
| **Pelapor (Student #1)** | `mahasiswa@sigap.kampus.ac.id` | `Sigap2026!` | `/pelapor/dashboard` |
| **Pelapor (Student #2)** | `mahasiswa2@sigap.kampus.ac.id` | `Sigap2026!` | `/pelapor/dashboard` |
| **Pelapor (Lecturer)** | `dosen@sigap.kampus.ac.id` | `Sigap2026!` | `/pelapor/dashboard` |

---

## Automated Testing

The project includes **90 automated tests (731 assertions)** covering authentication, rate limiting, RBAC & Anti-IDOR enforcement, facility report lifecycle, technician completion workflow, Lost & Found + anti-self-claim verification, AES-256 encryption round-trips, CSV injection sanitization, and Superadmin audit anomaly detection.

Tests run against an isolated in-memory SQLite database (`phpunit.xml`) and will not touch your local MySQL data:

```bash
vendor/bin/phpunit
```

---

## Project Structure (Key Paths)

```text
app/
├── Http/
│   ├── Controllers/      # 20 controllers grouped by role (Auth, Pelapor, Petugas, Admin, Superadmin)
│   ├── Middleware/       # EnsureUserHasRole, EnsureUserIsActive, PreventPageCaching
│   └── Requests/         # 22 FormRequest validation classes
├── Models/               # 8 Eloquent models (including AES-256 encrypted casts)
├── Policies/             # 8 authorization & Anti-IDOR policies
└── Services/             # 10 business-logic service classes
database/
├── migrations/           # 8 normalized 3NF tables, 1 SQL View, 4 MySQL Audit Triggers
├── seeders/              # UserSeeder, LocationSeeder, CategorySeeder
└── sql/                  # Optional hardened 3-role MySQL setup script template
docs/screenshots/         # Curated UI screenshots for documentation
resources/views/          # 52 Blade templates (Tailwind CSS v4 + Preline UI v5)
tests/Feature/            # End-to-end feature & security regression test suites
```

---

## Roadmap (Post-v1.0.0 Showcase Snapshot)

Version **`v1.0.0`** is published as a completed portfolio showcase snapshot. Planned enhancements for future iterations include:

- Outbound email / WhatsApp notification channels for urgent (`darurat`) facility tickets.
- QR-code location tags to pre-fill campus room/building metadata when scanning on mobile.
- SLA response-time analytics dashboard per facility category and technician workload.
- Versioned REST API for a dedicated campus mobile client.

---

## Author, Credits & License

- **Lead Developer & System Architect:** **Said Hasan Nasrallah** ([@Sann11-y](https://github.com/Sann11-y))  
  *System architecture, database security design, RBAC & Anti-IDOR policies, full-stack Laravel implementation, automated testing, and technical documentation.*
- **Academic Context & Team Credits:** Originally developed as the *Web Programming II* project by **Group 2** (Information Systems, Faculty of Engineering & Informatics, Universitas Bina Sarana Informatika) together with *Tata Dwi Tama Putra, Hon Zie Kaori, Sheren Putri Toisuta, and Shabryan Khaylani*.

### License

Copyright © 2026 **Said Hasan Nasrallah** ([@Sann11-y](https://github.com/Sann11-y)). **All Rights Reserved.**

This repository is publicly visible strictly for **portfolio showcase, technical evaluation, and local inspection**. Copying, redistributing, republishing, submitting as academic coursework, or using this codebase commercially without prior written permission from the author is prohibited. See the [`LICENSE`](./LICENSE) file for full terms.
