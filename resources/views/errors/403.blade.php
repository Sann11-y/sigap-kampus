<!DOCTYPE html>
<html lang="id">
<head>
    @section('title', '403 Akses Ditolak')
    @include('layouts.partials.head')
</head>
<body class="flex min-h-screen items-center justify-center bg-sigap-bg px-4 py-12 text-sigap-navy antialiased">
    <main class="w-full max-w-lg rounded-xl border border-sigap-border bg-sigap-surface p-8 text-center">
        <img
            src="{{ asset('images/brand/sigap-kampus-stacked-color.svg') }}"
            alt="SIGAP Kampus"
            width="144"
            height="86"
            class="mx-auto h-20 w-auto"
        >

        <div class="mt-6 inline-flex items-center rounded-full bg-sigap-error-soft px-3 py-1 font-mono text-xs font-semibold text-sigap-on-error-soft tabular-nums">
            HTTP 403 &bull; FORBIDDEN
        </div>

        <h1 class="mt-4 font-display text-2xl font-bold text-sigap-navy sm:text-3xl">
            Akses ke Halaman Ini Ditolak
        </h1>

        <p class="mt-2.5 text-sm leading-relaxed text-sigap-text-muted">
            {{ $exception?->getMessage() ?: 'Peran akun Anda tidak memiliki otorisasi untuk membuka sumber daya atau rute yang diminta.' }}
        </p>

        <div class="mt-5 rounded-lg border border-sigap-error/20 bg-sigap-error-soft/60 px-4 py-3 text-xs text-sigap-on-error-soft">
            Peristiwa penolakan akses (<span class="font-mono font-semibold">ACCESS_DENIED</span>) dicatat otomatis pada log audit keamanan SIGAP Kampus.
        </div>

        <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
            @auth
                <a
                    href="{{ route(auth()->user()->dashboardRouteName()) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Kembali ke Dashboard Saya
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Masuk ke Akun
                </a>
            @endauth

            <a
                href="{{ route('home') }}"
                class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
            >
                Ke Beranda Publik
            </a>
        </div>
    </main>
</body>
</html>
