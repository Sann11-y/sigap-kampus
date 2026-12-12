<!DOCTYPE html>
<html lang="id">
<head>
    @section('title', 'Masuk')
    @include('layouts.partials.head')
</head>
<body class="min-h-screen bg-sigap-bg text-sigap-navy antialiased">
    <div class="flex min-h-screen flex-col lg:grid lg:grid-cols-12">
        <!-- Desktop Left Panel (#0F172A Deep Navy) -->
        <aside class="hidden flex-col justify-between bg-sigap-navy p-10 text-white lg:col-span-5 lg:flex xl:p-14">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-lg text-sm font-medium text-slate-300 transition-colors duration-150 motion-reduce:transition-none hover:text-white">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd" />
                    </svg>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            <div class="my-auto py-10">
                <img
                    src="{{ asset('images/brand/sigap-kampus-stacked-on-dark.svg') }}"
                    alt="SIGAP Kampus"
                    width="200"
                    height="120"
                    class="h-28 w-auto"
                >

                <h1 class="mt-8 font-display text-3xl font-bold leading-tight text-white">
                    Satu Pintu Masuk Layanan Operasional Kampus
                </h1>
                <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-300">
                    Akses terpadu bagi Pelapor (Mahasiswa &amp; Dosen), Petugas Sarpras, Admin Sarpras, dan Superadmin dengan pemisahan peran otomatis.
                </p>

                <dl class="mt-8 space-y-3 border-t border-white/10 pt-6 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-slate-400">Perlindungan Data</dt>
                        <dd class="text-end font-medium text-white">AES-256-CBC &amp; Bcrypt</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-slate-400">Kontrol Akses</dt>
                        <dd class="text-end font-medium text-white">RBAC 4 Peran &amp; Anti-IDOR</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-slate-400">Pencatatan Keamanan</dt>
                        <dd class="text-end font-medium text-white">Audit Log 2 Lapis</dd>
                    </div>
                </dl>
            </div>

            <p class="text-xs text-slate-400">
                &copy; {{ now()->year }} SIGAP Kampus — Keamanan Basis Data Berlapis
            </p>
        </aside>

        <!-- Right Form Panel (Desktop) / Stacked Card (Mobile) -->
        <main class="flex flex-1 flex-col justify-center px-4 py-8 sm:px-6 lg:col-span-7 lg:px-12">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-6 flex items-center justify-between lg:hidden">
                    <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy">
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd" />
                        </svg>
                        <span>Beranda</span>
                    </a>
                </div>

                <div class="rounded-xl border border-sigap-border bg-sigap-surface p-6 sm:p-8">
                    <div class="mb-6 flex flex-col items-center text-center lg:items-start lg:text-start">
                        <img
                            src="{{ asset('images/brand/sigap-kampus-stacked-color.svg') }}"
                            alt="SIGAP Kampus"
                            width="160"
                            height="96"
                            class="mb-4 h-20 w-auto lg:hidden"
                        >
                        <h2 class="font-display text-2xl font-bold text-sigap-navy">
                            Masuk ke Akun Anda
                        </h2>
                        <p class="mt-1 text-sm text-sigap-text-muted">
                            Gunakan alamat email kampus atau NIM / NIDN / NIP yang terdaftar.
                        </p>
                    </div>

                    @include('layouts.partials.alerts')

                    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
                        @csrf

                        <div>
                            <label for="login" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                Email atau NIM / NIDN / NIP
                            </label>
                            <input
                                id="login"
                                name="login"
                                type="text"
                                value="{{ old('login') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="contoh: mahasiswa@sigap.kampus.ac.id atau 220101001"
                                class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('login') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                            >
                            @error('login')
                                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    class="block w-full rounded-lg border py-2.5 pe-12 ps-3.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('password') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                                >
                                <button
                                    type="button"
                                    data-hs-toggle-password='{"target": "#password"}'
                                    class="absolute inset-y-0 end-0 flex min-w-[44px] items-center justify-center rounded-e-lg text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                >
                                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path class="hs-password-active:hidden" stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        <path class="hidden hs-password-active:block" stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path class="hidden hs-password-active:block" stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <label for="remember" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-sigap-text-muted">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('remember'))
                                    class="size-4 rounded border-sigap-border-strong text-sigap-primary"
                                >
                                <span>Ingat sesi saya</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-primary px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                        >
                            Masuk
                        </button>
                    </form>

                    <div class="mt-6 rounded-lg border border-sigap-border bg-sigap-muted px-4 py-3 text-xs leading-relaxed text-sigap-text-muted">
                        Pendaftaran mandiri dinonaktifkan demi keamanan akses kampus. Akun baru dan pemulihan akses hanya dikelola oleh Superadmin.
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
