@extends('layouts.app')

@section('title', 'Daftar Tugas Perbaikan')
@section('page_title', 'Daftar Tugas Perbaikan')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Daftar Tugas Perbaikan</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Menampilkan tiket perbaikan yang secara khusus ditugaskan kepada <span class="font-medium text-sigap-navy">{{ $user->name }}</span>.
                </p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-sigap-info-soft px-3 py-1 font-mono text-xs font-semibold text-sigap-on-info-soft tabular-nums">
                {{ $user->identity_number }}
            </span>
        </div>

        <!-- Technician KPI Grid -->
        <section aria-label="Ringkasan Tugas Teknisi" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Baru Ditugaskan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-primary tabular-nums">
                    {{ $metrics['assigned'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Sedang Dikerjakan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">
                    {{ $metrics['in_progress'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Menunggu Konfirmasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ $metrics['waiting_admin'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Selesai</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ $metrics['completed'] }}
                </p>
            </div>
        </section>

        <!-- URL-as-State Filter Tabs -->
        <div class="flex items-center gap-2 border-b border-sigap-border pb-3">
            <a
                href="{{ route('petugas.tasks.index') }}"
                class="inline-flex min-h-[40px] items-center rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $tab === 'aktif' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                Tugas Aktif
            </a>
            <a
                href="{{ route('petugas.tasks.index', ['tab' => 'selesai']) }}"
                class="inline-flex min-h-[40px] items-center rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $tab === 'selesai' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                Riwayat Selesai
            </a>
        </div>

        <!-- Assigned Tasks List (Mobile Card List & Desktop Clean Rows) -->
        @if ($tasks->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">
                    {{ $tab === 'selesai' ? 'Belum ada riwayat tugas selesai' : 'Belum ada tugas aktif yang ditugaskan' }}
                </p>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Tiket perbaikan yang ditugaskan oleh Admin Sarpras akan tampil di daftar ini.
                </p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($tasks as $task)
                    <article class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-medium text-sigap-text-muted tabular-nums">{{ $task->ticket_code }}</span>
                                    <span class="inline-flex items-center rounded-full bg-sigap-warning-soft px-2.5 py-0.5 text-xs font-semibold text-sigap-on-warning-soft">
                                        Prioritas {{ ucfirst($task->priority) }}
                                    </span>
                                </div>
                                <h2 class="font-display text-base font-semibold text-sigap-navy break-words">{{ $task->title }}</h2>
                                <p class="text-xs text-sigap-text-muted">
                                    {{ $task->location?->building_name }} — {{ $task->location?->room_name }} &bull; {{ $task->category?->name }}
                                </p>
                            </div>
                            <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-sigap-info-soft px-3 py-1 text-xs font-semibold text-sigap-on-info-soft">
                                {{ str_replace('_', ' ', ucfirst($task->status)) }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
