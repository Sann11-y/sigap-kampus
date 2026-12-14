@php
    $user = auth()->user();
    $role = $user->role;
    $isPetugasCompletedTab = request()->routeIs('petugas.tasks.index') && request('tab') === 'selesai';
    $isPetugasActiveTab = request()->routeIs('petugas.tasks.*') && ! $isPetugasCompletedTab;
@endphp

<!-- Permanent Desktop Sidebar & Mobile Preline Offcanvas Drawer -->
<aside
    id="sigap-sidebar"
    class="hs-overlay hs-overlay-open:translate-x-0 fixed inset-y-0 start-0 z-50 hidden w-[260px] -translate-x-full flex-col bg-sigap-navy text-white transition-transform duration-200 motion-reduce:transition-none lg:flex lg:translate-x-0"
    role="dialog"
    tabindex="-1"
    aria-label="Navigasi Samping SIGAP Kampus"
>
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-5">
        <a href="{{ route($user->dashboardRouteName()) }}" class="flex min-w-0 items-center rounded-lg py-1">
            <img
                src="{{ asset('images/brand/sigap-kampus-horizontal-on-dark.svg') }}"
                alt="SIGAP Kampus"
                width="168"
                height="34"
                class="h-8 w-auto"
            >
        </a>

        <button
            type="button"
            class="inline-flex size-10 items-center justify-center rounded-lg text-slate-300 transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-slate hover:text-white lg:hidden"
            data-hs-overlay="#sigap-sidebar"
            aria-label="Tutup menu samping"
        >
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto px-3 py-4">
        <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
            @if ($role === 'petugas')
                Portal Petugas Sarpras
            @elseif ($role === 'admin')
                Portal Admin Sarpras
            @else
                Portal Superadmin
            @endif
        </p>

        <nav class="flex flex-col gap-1" aria-label="Menu Utama">
            @if ($role === 'petugas')
                <a
                    href="{{ route('petugas.tasks.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $isPetugasActiveTab ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                    </svg>
                    <span class="truncate">Daftar Tugas</span>
                </a>
                <a
                    href="{{ route('petugas.tasks.index', ['tab' => 'selesai']) }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $isPetugasCompletedTab ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span class="truncate">Riwayat Selesai</span>
                </a>
            @elseif ($role === 'admin')
                <a
                    href="{{ route('admin.dashboard') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('admin.dashboard') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5" />
                    </svg>
                    <span class="truncate">Dashboard Statistik</span>
                </a>

                <p class="mt-4 mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Modul Operasional
                </p>
                <a
                    href="{{ route('admin.fasilitas.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('admin.fasilitas.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                    </svg>
                    <span class="truncate">Laporan Fasilitas</span>
                </a>
                <a
                    href="{{ route('admin.lost-found.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('admin.lost-found.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <span class="truncate">Katalog Lost &amp; Found</span>
                </a>
                <a
                    href="{{ route('admin.claims.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('admin.claims.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span class="truncate">Verifikasi Klaim</span>
                </a>

                <p class="mt-4 mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Master Data &amp; Rekap
                </p>
                <a
                    href="{{ route('admin.locations.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('admin.locations.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                    </svg>
                    <span class="truncate">Master Lokasi</span>
                </a>
                <a
                    href="{{ route('admin.categories.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('admin.categories.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                    </svg>
                    <span class="truncate">Master Kategori</span>
                </a>
                <a
                    href="{{ route('admin.rekap.export') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-300 transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-slate/70 hover:text-white"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span class="truncate">Export Rekap CSV</span>
                </a>
            @elseif ($role === 'superadmin')
                <a
                    href="{{ route('superadmin.dashboard') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('superadmin.dashboard') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                    <span class="truncate">Dashboard Keamanan</span>
                </a>

                <p class="mt-4 mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Administrasi &amp; Audit
                </p>
                <a
                    href="{{ route('superadmin.users.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('superadmin.users.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                    <span class="truncate">Manajemen Pengguna</span>
                </a>
                <a
                    href="{{ route('superadmin.audit-logs.index') }}"
                    class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('superadmin.audit-logs.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <span class="truncate">Security Audit Log</span>
                </a>
            @endif

            <p class="mt-4 mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                Akun &amp; Utilitas
            </p>
            <a
                href="{{ route('notifications.index') }}"
                class="flex min-h-[44px] items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('notifications.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
            >
                <span class="flex min-w-0 items-center gap-3">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    <span class="truncate">Notifikasi</span>
                </span>
                @if (($unreadNotificationCount ?? 0) > 0)
                    <span class="shrink-0 rounded-full bg-sigap-error px-2 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                        {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                    </span>
                @endif
            </a>
            <a
                href="{{ route('profile.edit') }}"
                class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('profile.*') ? 'border-l-2 border-sigap-accent bg-sigap-slate text-white' : 'text-slate-300 hover:bg-sigap-slate/70 hover:text-white' }}"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                <span class="truncate">Profil Akun</span>
            </a>
        </nav>
    </div>

    <div class="shrink-0 border-t border-white/10 p-4">
        <div class="mb-3 flex items-center gap-3">
            @if ($user->avatar_path)
                <img
                    src="{{ asset('storage/'.$user->avatar_path) }}"
                    alt="{{ $user->name }}"
                    width="36"
                    height="36"
                    class="size-9 shrink-0 rounded-full border border-white/20 object-cover"
                >
            @else
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-sigap-slate text-xs font-semibold text-white">
                    {{ $user->initials() }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
                <p class="truncate font-mono text-xs text-slate-400 tabular-nums">{{ $user->identity_number }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-lg border border-white/15 bg-sigap-slate/70 px-3 py-2 text-sm font-medium text-slate-200 transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-slate hover:text-white"
            >
                Keluar
            </button>
        </form>
    </div>
</aside>

<!-- Topbar for Sidebar Roles -->
<header class="sticky top-0 z-30 border-b border-sigap-border bg-sigap-surface lg:ps-[260px]">
    <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
            <button
                type="button"
                class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-sigap-border bg-sigap-surface text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted lg:hidden"
                data-hs-overlay="#sigap-sidebar"
                aria-controls="sigap-sidebar"
                aria-label="Buka menu navigasi"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            <div class="min-w-0">
                <p class="truncate font-display text-base font-semibold text-sigap-navy sm:text-lg">
                    @yield('page_title', 'Dashboard')
                </p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            <a
                href="{{ route('home') }}"
                class="hidden min-h-[40px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-3 py-1.5 text-xs font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy sm:inline-flex"
            >
                Beranda Publik
            </a>

            <a
                href="{{ route('notifications.index') }}"
                class="relative inline-flex size-11 items-center justify-center rounded-lg border border-sigap-border bg-sigap-surface text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                aria-label="Pusat Notifikasi"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                @if (($unreadNotificationCount ?? 0) > 0)
                    <span class="absolute -end-1 -top-1 inline-flex min-w-[20px] items-center justify-center rounded-full bg-sigap-error px-1.5 py-0.5 text-[11px] font-semibold leading-none text-white tabular-nums">
                        {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                    </span>
                @endif
            </a>

            <div class="hs-dropdown relative inline-flex">
                <button
                    id="hs-sidebar-user-menu"
                    type="button"
                    class="hs-dropdown-toggle inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-sigap-border bg-sigap-surface px-2.5 py-1.5 text-start transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    aria-label="Menu Akun"
                >
                    @if ($user->avatar_path)
                        <img
                            src="{{ asset('storage/'.$user->avatar_path) }}"
                            alt="{{ $user->name }}"
                            width="32"
                            height="32"
                            class="size-8 shrink-0 rounded-full border border-sigap-border object-cover"
                        >
                    @else
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-sigap-navy text-xs font-semibold text-white">
                            {{ $user->initials() }}
                        </span>
                    @endif
                    <span class="hidden max-w-[140px] flex-col sm:flex">
                        <span class="truncate text-sm font-medium text-sigap-navy">{{ $user->name }}</span>
                        <span class="truncate text-xs text-sigap-text-muted">{{ $user->roleLabel() }}</span>
                    </span>
                </button>

                <div
                    class="hs-dropdown-menu duration-150 hs-dropdown-open:opacity-100 mt-2 hidden min-w-56 rounded-xl border border-sigap-border bg-sigap-surface p-1.5 opacity-0 shadow-md transition-opacity motion-reduce:transition-none"
                    role="menu"
                    aria-orientation="vertical"
                    aria-labelledby="hs-sidebar-user-menu"
                >
                    <a
                        href="{{ route('profile.edit') }}"
                        class="flex min-h-[40px] items-center rounded-lg px-3 py-2 text-sm text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Profil Akun
                    </a>
                    <a
                        href="{{ route('notifications.index') }}"
                        class="flex min-h-[40px] items-center rounded-lg px-3 py-2 text-sm text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Pusat Notifikasi
                    </a>
                    <div class="my-1 border-t border-sigap-border"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-[40px] w-full items-center rounded-lg px-3 py-2 text-start text-sm font-medium text-sigap-error transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-error-soft"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
