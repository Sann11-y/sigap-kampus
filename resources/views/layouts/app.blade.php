@php
    $user = auth()->user();
    $explicitMode = trim((string) View::yieldContent('layout_mode'));
    $usesSidebar = $explicitMode !== 'public'
        && $user !== null
        && in_array($user->role, ['petugas', 'admin', 'superadmin'], true);
    $isPelaporShell = $explicitMode !== 'public'
        && $user !== null
        && $user->role === 'pelapor';
    $hasBottomNav = ($isPelaporShell || ($usesSidebar && $user->role === 'petugas'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-screen bg-sigap-bg text-sigap-navy antialiased">
    @if ($usesSidebar)
        @include('layouts.partials.sidebar')

        <main class="lg:ps-[260px]">
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8 {{ $hasBottomNav ? 'pb-24 lg:pb-10' : 'pb-10' }}">
                @include('layouts.partials.alerts')
                @yield('content')
            </div>
        </main>

        @if ($user->role === 'petugas')
            @include('layouts.partials.bottom-nav-petugas')
        @endif
    @elseif ($isPelaporShell)
        @include('layouts.partials.topbar-pelapor')

        <main class="mx-auto max-w-7xl px-4 pt-6 pb-24 sm:px-6 lg:px-8 lg:pb-10">
            @include('layouts.partials.alerts')
            @yield('content')
        </main>

        @include('layouts.partials.bottom-nav-pelapor')
    @else
        @include('layouts.partials.topbar-public')

        <main>
            @yield('content')
        </main>

        <footer class="border-t border-white/10 bg-sigap-navy text-slate-300">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
                <div class="space-y-2">
                    <img
                        src="{{ asset('images/brand/sigap-kampus-horizontal-on-dark.svg') }}"
                        alt="SIGAP Kampus"
                        width="176"
                        height="36"
                        class="h-8 w-auto"
                    >
                    <p class="max-w-md text-sm text-slate-400">
                        Sistem Informasi Gangguan Fasilitas, Aduan, dan Penemuan Barang perguruan tinggi dengan keamanan basis data berlapis.
                    </p>
                </div>
                <div class="flex flex-col gap-1 text-sm text-slate-400 md:text-end">
                    <p class="font-medium text-white">Layanan Sarana &amp; Prasarana Kampus</p>
                    <p>&copy; {{ now()->year }} SIGAP Kampus. Seluruh hak cipta dilindungi.</p>
                </div>
            </div>
        </footer>
    @endif
</body>
</html>
