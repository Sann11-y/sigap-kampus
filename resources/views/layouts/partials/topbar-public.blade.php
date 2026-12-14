<header class="sticky top-0 z-40 border-b border-sigap-border bg-sigap-surface">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center rounded-lg py-1">
            <img
                src="{{ asset('images/brand/sigap-kampus-horizontal-color.svg') }}"
                alt="SIGAP Kampus"
                width="176"
                height="36"
                class="h-8 w-auto sm:h-9"
            >
        </a>

        <nav aria-label="Navigasi Publik" class="hidden items-center gap-6 md:flex">
            <a
                href="{{ route('home') }}"
                class="text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('home') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
            >
                Beranda
            </a>
            <a
                href="{{ route('lost-found.index') }}"
                class="text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('lost-found.*') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
            >
                Lost &amp; Found
            </a>
            <a
                href="{{ route('home') }}#statistik-layanan"
                class="text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                Statistik Layanan
            </a>
        </nav>

        <div class="flex items-center gap-3">
            @auth
                <a
                    href="{{ route(auth()->user()->dashboardRouteName()) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Dashboard Saya
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Masuk
                </a>
            @endauth
        </div>
    </div>
</header>
