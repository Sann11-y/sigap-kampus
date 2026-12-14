<nav
    aria-label="Navigasi Bawah Pelapor"
    class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t border-sigap-border bg-sigap-surface lg:hidden"
>
    <div class="grid h-16 grid-cols-4">
        <a
            href="{{ route('pelapor.dashboard') }}"
            class="flex flex-col items-center justify-center gap-1 px-1 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('pelapor.dashboard') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
            </svg>
            <span class="truncate">Beranda</span>
        </a>

        <a
            href="{{ route('pelapor.fasilitas.index') }}"
            class="flex flex-col items-center justify-center gap-1 px-1 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('pelapor.fasilitas.*') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
            </svg>
            <span class="truncate">Fasilitas</span>
        </a>

        <a
            href="{{ route('lost-found.index') }}"
            class="flex flex-col items-center justify-center gap-1 px-1 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('lost-found.*', 'pelapor.lost-found.*', 'pelapor.claims.*') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <span class="truncate">Lost &amp; Found</span>
        </a>

        <a
            href="{{ route('profile.edit') }}"
            class="flex flex-col items-center justify-center gap-1 px-1 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ request()->routeIs('profile.*') ? 'text-sigap-primary' : 'text-sigap-text-muted hover:text-sigap-navy' }}"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
            </svg>
            <span class="truncate">Profil</span>
        </a>
    </div>
</nav>
