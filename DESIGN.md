---
$schema: "https://design.md/schema/v1.json"
title: "SIGAP Kampus"
version: "2.0.0"
extends: null
colors:
  primary: "#0369A1"
  on-primary: "#FFFFFF"
  primary-hover: "#075985"
  accent: "#0284C7"
  secondary: "#0F766E"
  on-secondary: "#FFFFFF"
  secondary-accent: "#0D9488"
  navy: "#0F172A"
  slate-surface: "#1E293B"
  background: "#F8FAFC"
  on-background: "#0F172A"
  surface: "#FFFFFF"
  on-surface: "#0F172A"
  surface-muted: "#F1F5F9"
  on-surface-muted: "#475569"
  border: "#E2E8F0"
  border-strong: "#CBD5E1"
  success: "#0F766E"
  on-success: "#FFFFFF"
  success-soft: "#CCFBF1"
  on-success-soft: "#115E59"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-soft: "#FEF3C7"
  on-warning-soft: "#92400E"
  error: "#B91C1C"
  on-error: "#FFFFFF"
  error-soft: "#FEE2E2"
  on-error-soft: "#991B1B"
  info: "#0369A1"
  on-info: "#FFFFFF"
  info-soft: "#E0F2FE"
  on-info-soft: "#075985"
typography:
  display: "Plus Jakarta Sans"
  sans: "Inter"
  mono: "JetBrains Mono"
  scale:
    xs: "0.75rem"
    sm: "0.875rem"
    base: "1rem"
    lg: "1.125rem"
    xl: "1.25rem"
    "2xl": "1.5rem"
    "3xl": "1.875rem"
    "4xl": "2.25rem"
  weights:
    regular: 400
    medium: 500
    semibold: 600
    bold: 700
  line-heights:
    tight: 1.25
    normal: 1.5
    relaxed: 1.625
rounded:
  sm: "6px"
  md: "8px"
  lg: "12px"
  xl: "16px"
  full: "9999px"
spacing:
  base: 4
  scale: [0, 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 96]
motion:
  fast: "150ms"
  normal: "200ms"
  slow: "300ms"
  easing: "cubic-bezier(0.16, 1, 0.3, 1)"
components:
  button:
    base:
      font: "@typography.sans"
      weight: "@typography.weights.medium"
      size: "@typography.scale.sm"
      rounded: "@rounded.md"
      transition: "@motion.fast"
    variants:
      primary:
        bg: "@colors.primary"
        color: "@colors.on-primary"
        hover-bg: "@colors.primary-hover"
      secondary:
        bg: "@colors.surface"
        color: "@colors.on-surface"
        border: "@colors.border-strong"
        hover-bg: "@colors.surface-muted"
      teal:
        bg: "@colors.secondary"
        color: "@colors.on-secondary"
      danger:
        bg: "@colors.error"
        color: "@colors.on-error"
  card:
    base:
      bg: "@colors.surface"
      color: "@colors.on-surface"
      border: "@colors.border"
      rounded: "@rounded.lg"
  input:
    base:
      bg: "@colors.surface"
      color: "@colors.on-surface"
      border: "@colors.border-strong"
      focus-border: "@colors.accent"
      rounded: "@rounded.md"
      size: "@typography.scale.base"
  badge:
    base:
      font: "@typography.sans"
      weight: "@typography.weights.medium"
      size: "@typography.scale.xs"
      rounded: "@rounded.full"
  navigation:
    topbar:
      bg: "@colors.surface"
      border: "@colors.border"
    sidebar:
      bg: "@colors.navy"
      active-bg: "@colors.slate-surface"
      accent: "@colors.accent"
    bottom-bar:
      bg: "@colors.surface"
      border: "@colors.border"
      active-color: "@colors.primary"
      inactive-color: "@colors.on-surface-muted"
---

# SIGAP Kampus Design System (v2.0 — Final)

## 1. Overview

**SIGAP Kampus** (*Sistem Informasi Gangguan Fasilitas, Aduan, dan Penemuan Barang*) adalah aplikasi web operasional terpadu perguruan tinggi yang melayani 4 peran: **Pelapor (Mahasiswa/Dosen)**, **Petugas/Teknisi Sarpras**, **Admin Sarpras**, dan **Superadmin** melalui satu pintu masuk terpadu (**Unified Login** `/login` tanpa rute `/register`).

* **Aesthetic Direction:** *Clean Operational SaaS* berbasis pendekatan **Border-First** dalam **Light Mode Only** agar tajam di layar desktop/mobile sekaligus bersih untuk tangkapan layar laporan Web Pro II dan Buku KBD.
* **UI Toolkit Lock:** Seluruh tampilan Blade Laravel 13 wajib menggunakan **Preline UI Free (Open Source)** di atas **Tailwind CSS v4** (`@tailwindcss/forms`). Dilarang memakai React, Vue, Inertia, Livewire, Bootstrap, atau komponen Preline Pro.
* **Accessibility & Quality Gates:** Mematuhi **WCAG 2.1 AA** (kontras $\ge 4.5:1$), aturan *anti-slop*, input mobile $\ge 16\text{px}$ (anti-*auto-zoom* iOS), `tabular-nums`, `:focus-visible`, dan *URL-as-State*.
* **Brand Assets:** Logo resmi dari `kit/masters/` disimpan di `public/images/brand/` dan favicon dari `kit/web-icons/` disimpan di `public/`.

## 2. Colors

| Token | Hex | Peran & Validasi Kontras WCAG 2.1 AA |
| :--- | :--- | :--- |
| `@colors.primary` / `@colors.on-primary` | `#0369A1` / `#FFFFFF` | **Deep Sky** — Tombol aksi utama, tab aktif, dan tautan interaktif (`5.93:1` PASS AA). |
| `@colors.primary-hover` | `#075985` | Status *hover* tombol utama (`7.45:1` terhadap `#FFFFFF`). |
| `@colors.accent` | `#0284C7` | **Electric Blue** — Khusus ikon aksen, `focus-visible:ring`, dan grafis merek. **Dilarang** jadi latar tombol teks putih (`4.08:1` FAIL AA). |
| `@colors.secondary` / `@colors.on-secondary` | `#0F766E` / `#FFFFFF` | **Accessible Response Teal** — Tombol konfirmasi penyelesaian perbaikan & penandaan barang dikembalikan (`5.47:1` PASS AA). |
| `@colors.secondary-accent` | `#0D9488` | **Response Teal Accent** — Khusus ikon/garis positif non-teks. **Dilarang** jadi latar teks putih (`3.74:1` FAIL AA). |
| `@colors.navy` | `#0F172A` | **Deep Navy** — Teks judul utama, panel kiri `/login`, sidebar operasional, dan footer publik (`>16:1` di atas `#FFFFFF`). |
| `@colors.slate-surface` | `#1E293B` | **Campus Slate** — Item aktif pada sidebar gelap dan panel sekunder gelap. |
| `@colors.background` | `#F8FAFC` | Kanvas latar belakang utama aplikasi web (*Light Mode Only*). |
| `@colors.surface` | `#FFFFFF` | Permukaan kartu, tabel, formulir, topbar, bottom bar, dan modal. |
| `@colors.surface-muted` / `@colors.on-surface-muted` | `#F1F5F9` / `#475569` | Header tabel, area *read-only*, metadata waktu, dan tab nonaktif (`6.8:1+` PASS AA). |
| `@colors.border` / `@colors.border-strong` | `#E2E8F0` / `#CBD5E1` | Garis pemisah struktural `1px` antar-kartu/tabel dan garis tepi input/tombol sekunder. |
| `@colors.success` / `-soft` / `on-soft` | `#0F766E` / `#CCFBF1` / `#115E59` | Status *Selesai*, *Disetujui*, *Sudah Dikembalikan*, dan *Akun Aktif*. |
| `@colors.warning` / `-soft` / `on-soft` | `#B45309` / `#FEF3C7` / `#92400E` | Status *Menunggu Verifikasi*, *Sedang Dikerjakan*, *Menunggu Konfirmasi Admin*, dan prioritas *Sedang/Tinggi*. |
| `@colors.error` / `-soft` / `on-soft` | `#B91C1C` / `#FEE2E2` / `#991B1B` | Status *Ditolak*, prioritas *Darurat*, halaman `403 Forbidden`, dan peringatan anomali `audit_logs`. |
| `@colors.info` / `-soft` / `on-soft` | `#0369A1` / `#E0F2FE` / `#075985` | Lencana info sistem, tipe *Barang Temuan*, dan sumber log `LARAVEL_APP`. |

## 3. Typography

* **Display & Headings (`Plus Jakarta Sans`):** Judul halaman (`2xl`–`4xl`, *bold*, `leading-tight`), judul seksi, dan angka metrik KPI.
* **Body & UI Controls (`Inter`):** Deskripsi (`base`, *regular*), label formulir, isi tabel, tombol (`sm`, *medium*), dan lencana status (`xs`, *semibold*).
* **Technical & Forensic Data (`JetBrains Mono`):** Kode tiket (`FAC-...`), kode barang (`LNF-...`), `identity_number` (NIM/NIDN/NIP), `ip_address`, `db_user`, dan *JSON Diff* `audit_logs`.
* **Disiplin Data & Mobile:** Wajib `tabular-nums` pada angka/tanggal/kode; `min-w-0` + `truncate`/`break-words` pada *flex child*; input mobile minimal `16px` (`text-base`).

## 4. Layout & Navigation Matrix

* **Publik (`/` & `/lost-found`):** Top Navbar bersih (logo horizontal + tombol **Masuk**, tanpa tombol Daftar). Hero menampilkan 2 jalur operasional nyata tanpa blok *3-step template*.
* **Unified Login (`/login`):** Satu pintu masuk 4 peran dengan *Role-Based Redirect*. Desktop: *Split-Screen* (`#0F172A` kiri + form kanan); Mobile: *Stacked Auth Card*.
* **Desktop ($\ge 1024\text{px}$):**
  * Pelapor memakai **Top Navbar Horizontal**.
  * Petugas, Admin Sarpras, dan Superadmin memakai **Sidebar Kiri Tetap (`260px`, `#0F172A`)** + Topbar putih.
* **Mobile (`360px–430px`):**
  * **15 Halaman Optimal Mobile** (Publik, Auth, Profil, Notifikasi, Pelapor, Petugas): Pelapor memakai **Bottom Navigation Bar 4 tab** (`Beranda`, `Fasilitas`, `Lost & Found`, `Profil`); Petugas memakai **Bottom Navigation Bar 3 tab** (`Tugas`, `Selesai`, `Profil`). Wajib `pb-24` + `env(safe-area-inset-bottom)`. Daftar tabel berubah menjadi ***Card List*** tanpa gulir horizontal.
  * **10 Halaman *Desktop-First*** (Admin Sarpras & Superadmin): Tetap dapat diakses di layar kecil melalui Preline `hs-overlay` *drawer* dan pembungkus tabel `overflow-x-auto`.
* **Profil (`/profil`):** `name`, `identity_number`, `email`, `role`, dan `reporter_type` bersifat **read-only (paten)**; hanya `phone_number` (AES-256), `avatar`, dan *Ubah Kata Sandi* yang dapat diubah.

## 5. Elevation, Shapes & Motion

* **Border-First Elevation:** Kanvas `#F8FAFC` (tanpa bayangan) $\rightarrow$ Kartu/Tabel `#FFFFFF` + border `1px #E2E8F0` $\rightarrow$ Dropdown (`shadow-md`) $\rightarrow$ Modal Preline `hs-overlay` (`shadow-xl` + `overscroll-contain`).
* **Shapes & Media:** Input/Tombol `8px`, Kartu/Tabel `12px`, Modal `16px`, Badge/Avatar `9999px`. Foto *Lost & Found* `aspect-[4/3]`, foto *Before-After* `aspect-[16/10]`, dilengkapi `width`/`height` dan `loading="lazy"`. Upload foto memakai `accept="image/*"` (bebas kamera/galeri).
* **Motion:** Wajib properti spesifik (`transition-colors`, `transition-transform`) durasi `150ms–200ms` + `motion-reduce:transition-none`. **Dilarang** memakai `transition-all`. Target sentuh minimal $\ge 44\times 44\text{px}$ dengan `touch-action: manipulation`.

## 6. Security & Anti-Slop Guardrails

* **Zero-DELETE:** Dilarang menampilkan tombol hapus permanen atau ikon tempat sampah di halaman mana pun; gunakan *Soft Deactivation* (`is_active`).
* **Privacy & Separation of Duties:** Jangan tampilkan nama/NIM/HP pelapor di `/` dan `/lost-found`; `secret_proof_description` terdekripsi hanya tampil pada layar `admin`; `audit_logs` (*read-only*) hanya tampil pada layar `superadmin`.
* **Anti-Slop:** Tanpa seksi *"Cara Kerja 3 Langkah"*, tanpa *eyebrow pill badge* di atas judul hero, tanpa ikon dekoratif berulang di tiap kartu, tanpa angka fiktif bombastis, dan tanpa `outline-none` tanpa pengganti `:focus-visible`.