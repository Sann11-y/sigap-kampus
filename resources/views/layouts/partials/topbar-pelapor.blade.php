@php
    $user = auth()->user();
@endphp

<header class="sticky top-0 z-40 border-b border-sigap-border bg-sigap-surface">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-8">
            <a href="{{ route('pelapor.dashboard') }}" class="flex shrink-0 items-center rounded-lg py-1">
                <img
                    src="{{ asset('images/brand/sigap-kampus-horizontal-color.svg') }}"
                    alt="SIGAP Kampus"
                    width="176"
                    height="36"
                    class="h-8 w-auto"
                >
            </a>

            <nav aria-label="Navigasi Pelapor" class="hidden items-center gap-1 lg:flex">
                <a
                    href="{{ route('pelapor.dashboard') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('pelapor.dashboard') ? 'bg-sigap-info-soft text-sigap-on-info-soft' : 'text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    Beranda
                </a>
                <a
                    href="{{ route('pelapor.fasilitas.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('pelapor.fasilitas.*') ? 'bg-sigap-info-soft text-sigap-on-info-soft' : 'text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    Laporan Fasilitas
                </a>
                <a
                    href="{{ route('lost-found.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('lost-found.*', 'pelapor.lost-found.*') ? 'bg-sigap-info-soft text-sigap-on-info-soft' : 'text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    Lost &amp; Found
                </a>
                <a
                    href="{{ route('pelapor.claims.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('pelapor.claims.*') ? 'bg-sigap-info-soft text-sigap-on-info-soft' : 'text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    Klaim Saya
                </a>
                <a
                    href="{{ route('notifications.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('notifications.*') ? 'bg-sigap-info-soft text-sigap-on-info-soft' : 'text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    Notifikasi
                </a>
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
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
                    id="hs-pelapor-user-menu"
                    type="button"
                    class="hs-dropdown-toggle inline-flex min-h-[44px] items-center gap-2.5 rounded-lg border border-sigap-border bg-sigap-surface px-2.5 py-1.5 text-start transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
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
                    <span class="hidden min-w-0 max-w-[160px] flex-col sm:flex">
                        <span class="truncate text-sm font-medium text-sigap-navy">{{ $user->name }}</span>
                        <span class="truncate text-xs text-sigap-text-muted">{{ $user->roleLabel() }}</span>
                    </span>
                    <svg class="hidden size-4 shrink-0 text-sigap-text-muted sm:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div
                    class="hs-dropdown-menu duration-150 hs-dropdown-open:opacity-100 mt-2 hidden min-w-60 rounded-xl border border-sigap-border bg-sigap-surface p-1.5 opacity-0 shadow-md transition-opacity motion-reduce:transition-none"
                    role="menu"
                    aria-orientation="vertical"
                    aria-labelledby="hs-pelapor-user-menu"
                >
                    <div class="border-b border-sigap-border px-3 py-2.5">
                        <p class="truncate text-sm font-semibold text-sigap-navy">{{ $user->name }}</p>
                        <p class="truncate font-mono text-xs text-sigap-text-muted tabular-nums">{{ $user->identity_number }}</p>
                    </div>
                    <div class="py-1">
                        <a
                            href="{{ route('profile.edit') }}"
                            class="flex min-h-[40px] items-center rounded-lg px-3 py-2 text-sm text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            Profil Akun
                        </a>
                        <a
                            href="{{ route('notifications.index') }}"
                            class="flex min-h-[40px] items-center justify-between rounded-lg px-3 py-2 text-sm text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            <span>Pusat Notifikasi</span>
                            @if (($unreadNotificationCount ?? 0) > 0)
                                <span class="rounded-full bg-sigap-info-soft px-2 py-0.5 text-xs font-semibold text-sigap-on-info-soft tabular-nums">{{ $unreadNotificationCount }}</span>
                            @endif
                        </a>
                    </div>
                    <div class="border-t border-sigap-border pt-1">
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
    </div>
</header>
