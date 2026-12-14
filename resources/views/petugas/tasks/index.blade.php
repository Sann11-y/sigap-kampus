@extends('layouts.app')

@section('title', $tab === 'selesai' ? 'Riwayat Tugas Selesai' : 'Daftar Tugas Perbaikan')
@section('page_title', $tab === 'selesai' ? 'Riwayat Tugas Selesai' : 'Daftar Tugas Perbaikan')

@section('content')
    @php
        $activeStatusOptions = [
            '' => 'Semua Aktif',
            'ditugaskan' => 'Ditugaskan',
            'sedang_dikerjakan' => 'Sedang Dikerjakan',
            'menunggu_konfirmasi_admin' => 'Menunggu Konfirmasi',
        ];
        $priorityOptions = [
            '' => 'Semua Prioritas',
            'darurat' => 'Darurat',
            'tinggi' => 'Tinggi',
            'sedang' => 'Sedang',
            'rendah' => 'Rendah',
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-display text-2xl font-bold text-sigap-navy">
                    {{ $tab === 'selesai' ? 'Riwayat Tugas Selesai' : 'Daftar Tugas Perbaikan' }}
                </h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Menampilkan tiket perbaikan yang ditugaskan khusus kepada <span class="font-medium text-sigap-navy">{{ $user->name }}</span>.
                </p>
            </div>
            <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-sigap-info-soft px-3 py-1 font-mono text-xs font-semibold text-sigap-on-info-soft tabular-nums">
                {{ $user->identity_number }}
            </span>
        </div>

        <!-- Technician KPI Grid -->
        <section aria-label="Ringkasan Tugas Teknisi" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <a
                href="{{ route('petugas.tasks.index', ['status' => 'ditugaskan']) }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Baru Ditugaskan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-primary tabular-nums">
                    {{ $metrics['assigned'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Siap dikerjakan</p>
            </a>

            <a
                href="{{ route('petugas.tasks.index', ['status' => 'sedang_dikerjakan']) }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Sedang Dikerjakan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">
                    {{ $metrics['in_progress'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Dalam proses lapangan</p>
            </a>

            <a
                href="{{ route('petugas.tasks.index', ['status' => 'menunggu_konfirmasi_admin']) }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Menunggu Konfirmasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ $metrics['waiting_admin'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Review Admin Sarpras</p>
            </a>

            <a
                href="{{ route('petugas.tasks.index', ['tab' => 'selesai']) }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Tugas Selesai</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ $metrics['completed'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Terkonfirmasi selesai</p>
            </a>
        </section>

        <!-- Primary Tabs (Aktif vs Riwayat Selesai) -->
        <div class="flex flex-wrap items-center gap-2 border-b border-sigap-border pb-3">
            <a
                href="{{ route('petugas.tasks.index') }}"
                class="inline-flex min-h-[42px] items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $tab === 'aktif' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                <span>Tugas Aktif</span>
                <span class="rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums {{ $tab === 'aktif' ? 'bg-white/20 text-white' : 'bg-sigap-muted text-sigap-navy' }}">
                    {{ $metrics['total_active'] }}
                </span>
            </a>

            <a
                href="{{ route('petugas.tasks.index', ['tab' => 'selesai']) }}"
                class="inline-flex min-h-[42px] items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $tab === 'selesai' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                <span>Riwayat Selesai</span>
                <span class="rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums {{ $tab === 'selesai' ? 'bg-white/20 text-white' : 'bg-sigap-success-soft text-sigap-on-success-soft' }}">
                    {{ $metrics['completed'] }}
                </span>
            </a>
        </div>

        <!-- Search & Filter Bar (URL-as-State) -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('petugas.tasks.index') }}" class="flex flex-col gap-3 sm:flex-row">
                @if ($tab === 'selesai')
                    <input type="hidden" name="tab" value="selesai">
                @endif
                @if ($statusFilter !== '')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                @if ($priorityFilter !== '')
                    <input type="hidden" name="priority" value="{{ $priorityFilter }}">
                @endif

                <div class="min-w-0 flex-1">
                    <label for="search-tasks" class="sr-only">Cari tugas berdasarkan kode tiket, judul, lokasi, atau kategori</label>
                    <input
                        id="search-tasks"
                        name="q"
                        type="search"
                        value="{{ $searchQuery }}"
                        placeholder="Cari kode tiket (FAC-...), judul kerusakan, gedung, atau ruangan..."
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                    >
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Cari
                    </button>
                    @if ($searchQuery !== '' || $statusFilter !== '' || $priorityFilter !== '')
                        <a
                            href="{{ route('petugas.tasks.index', $tab === 'selesai' ? ['tab' => 'selesai'] : []) }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-4 flex flex-col gap-3 border-t border-sigap-border pt-4 lg:flex-row lg:items-center lg:justify-between">
                @if ($tab === 'aktif')
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($activeStatusOptions as $statusValue => $label)
                            @php
                                $params = array_filter([
                                    'status' => $statusValue !== '' ? $statusValue : null,
                                    'priority' => $priorityFilter !== '' ? $priorityFilter : null,
                                    'q' => $searchQuery !== '' ? $searchQuery : null,
                                ], fn ($value): bool => $value !== null);
                            @endphp
                            <a
                                href="{{ route('petugas.tasks.index', $params) }}"
                                class="inline-flex min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === $statusValue ? 'bg-sigap-navy text-white' : 'border border-sigap-border bg-sigap-bg text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($priorityOptions as $priorityValue => $label)
                        @php
                            $params = array_filter([
                                'tab' => $tab === 'selesai' ? 'selesai' : null,
                                'status' => $tab === 'aktif' && $statusFilter !== '' ? $statusFilter : null,
                                'priority' => $priorityValue !== '' ? $priorityValue : null,
                                'q' => $searchQuery !== '' ? $searchQuery : null,
                            ], fn ($value): bool => $value !== null);
                        @endphp
                        <a
                            href="{{ route('petugas.tasks.index', $params) }}"
                            class="inline-flex min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ $priorityFilter === $priorityValue ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($tasks->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">
                    @if ($searchQuery !== '' || $statusFilter !== '' || $priorityFilter !== '')
                        Tidak ada tiket tugas yang cocok dengan filter
                    @elseif ($tab === 'selesai')
                        Belum ada riwayat tugas selesai
                    @else
                        Belum ada tugas aktif yang ditugaskan
                    @endif
                </p>
                <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                    Tiket perbaikan fasilitas yang ditugaskan kepada Anda oleh Admin Sarpras akan tampil di halaman ini.
                </p>
            </div>
        @else
            <!-- Desktop Table -->
            <section class="hidden overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface md:block">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Kode Tiket</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Tugas &amp; Lokasi</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Prioritas</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Diperbarui</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($tasks as $task)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                                        {{ $task->ticket_code }}
                                    </td>
                                    <td class="max-w-md px-5 py-4 align-top">
                                        <a
                                            href="{{ route('petugas.tasks.show', $task) }}"
                                            class="font-display text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-primary break-words"
                                        >
                                            {{ $task->title }}
                                        </a>
                                        <p class="mt-1 text-xs text-sigap-text-muted">
                                            {{ $task->location?->building_name }} ({{ $task->location?->floor }}, {{ $task->location?->room_name }})
                                        </p>
                                        <p class="text-xs text-sigap-text-muted">
                                            Kategori: {{ $task->category?->name }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $task->priorityBadgeClass() }}">
                                            {{ $task->priorityLabel() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $task->statusBadgeClass() }}">
                                            {{ $task->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ ($task->completed_at ?? $task->updated_at)?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end align-top">
                                        <a
                                            href="{{ route('petugas.tasks.show', $task) }}"
                                            class="inline-flex min-h-[38px] items-center rounded-lg bg-sigap-primary px-3.5 py-1.5 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                        >
                                            Buka Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Mobile Card List (No Horizontal Scroll) -->
            <section class="space-y-3 md:hidden" aria-label="Daftar Tugas Perbaikan Mobile">
                @foreach ($tasks as $task)
                    <article class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                {{ $task->ticket_code }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $task->priorityBadgeClass() }}">
                                Prioritas {{ $task->priorityLabel() }}
                            </span>
                        </div>

                        <h2 class="mt-2 font-display text-base font-semibold text-sigap-navy break-words">
                            <a href="{{ route('petugas.tasks.show', $task) }}" class="hover:text-sigap-primary">
                                {{ $task->title }}
                            </a>
                        </h2>

                        <p class="mt-1 text-xs text-sigap-text-muted">
                            {{ $task->location?->building_name }} — {{ $task->location?->room_name }}
                        </p>
                        <p class="text-xs text-sigap-text-muted">
                            {{ $task->category?->name }}
                        </p>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-sigap-border pt-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $task->statusBadgeClass() }}">
                                {{ $task->statusLabel() }}
                            </span>
                            <a
                                href="{{ route('petugas.tasks.show', $task) }}"
                                class="inline-flex min-h-[40px] items-center rounded-lg bg-sigap-primary px-4 py-2 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Buka Detail
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>

            @if ($tasks->hasPages())
                <div class="pt-2">
                    {{ $tasks->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
