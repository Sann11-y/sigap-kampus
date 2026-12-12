@php
    $isCompletedTab = request()->routeIs('petugas.tasks.index') && request('tab') === 'selesai';
    $isActiveTasksTab = request()->routeIs('petugas.tasks.index') && ! $isCompletedTab;
@endphp

<nav
    aria-label="Navigasi Bawah Petugas"
    class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t border-sigap-border bg-sigap-surface lg:hidden"
>
    <div class="grid h-16 grid-cols-3">
        <a
            href="{{ route('petugas.tasks.index') }}"
            class="flex flex-col items-center justify-center gap-1 px-2 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ $isActiveTasksTab ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
            </svg>
            <span class="truncate">Tugas</span>
        </a>

        <a
            href="{{ route('petugas.tasks.index', ['tab' => 'selesai']) }}"
            class="flex flex-col items-center justify-center gap-1 px-2 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ $isCompletedTab ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span class="truncate">Selesai</span>
        </a>

        <a
            href="{{ route('profile.edit') }}"
            class="flex flex-col items-center justify-center gap-1 px-2 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('profile.*') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
            </svg>
            <span class="truncate">Profil</span>
        </a>
    </div>
</nav>
