@extends('layouts.app')

@section('title', 'Riwayat Laporan Fasilitas')
@section('page_title', 'Riwayat Laporan Fasilitas')

@section('content')
    @php
        $statusTabs = [
            '' => 'Semua',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'ditugaskan' => 'Ditugaskan',
            'sedang_dikerjakan' => 'Sedang Dikerjakan',
            'menunggu_konfirmasi_admin' => 'Menunggu Konfirmasi',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Riwayat Laporan Fasilitas Saya</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Pantau status verifikasi, perbaikan teknisi, serta berikan penilaian setelah tiket selesai.
                </p>
            </div>

            <a
                href="{{ route('pelapor.fasilitas.create') }}"
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-lg bg-sigap-primary px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                <span>Buat Laporan Baru</span>
            </a>
        </div>

        <!-- Search & URL-as-State Status Filter -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('pelapor.fasilitas.index') }}" class="flex flex-col gap-3 sm:flex-row">
                @if ($statusFilter !== '')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <div class="min-w-0 flex-1">
                    <label for="search-reports" class="sr-only">Cari laporan berdasarkan kode tiket, judul, lokasi, atau kategori</label>
                    <input
                        id="search-reports"
                        name="q"
                        type="search"
                        value="{{ $searchQuery }}"
                        placeholder="Cari kode tiket (FAC-...), judul kerusakan, gedung, atau kategori..."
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
                    @if ($searchQuery !== '' || $statusFilter !== '')
                        <a
                            href="{{ route('pelapor.fasilitas.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-sigap-border pt-4">
                @foreach ($statusTabs as $statusValue => $label)
                    @php
                        $isActive = $statusFilter === $statusValue;
                        $params = array_filter([
                            'status' => $statusValue !== '' ? $statusValue : null,
                            'q' => $searchQuery !== '' ? $searchQuery : null,
                        ], fn ($value): bool => $value !== null);
                    @endphp
                    <a
                        href="{{ route('pelapor.fasilitas.index', $params) }}"
                        class="inline-flex min-h-[38px] items-center rounded-lg px-3 py-1.5 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ $isActive ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-bg text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        @if ($reports->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">
                    {{ $searchQuery !== '' || $statusFilter !== '' ? 'Tidak ada laporan yang cocok dengan filter' : 'Belum ada laporan fasilitas' }}
                </p>
                <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                    @if ($searchQuery !== '' || $statusFilter !== '')
                        Coba ubah kata kunci pencarian atau pilih tab status lainnya.
                    @else
                        Kirim laporan fasilitas kampus pertama Anda agar segera diverifikasi oleh Admin Sarpras.
                    @endif
                </p>
                <div class="mt-5">
                    @if ($searchQuery !== '' || $statusFilter !== '')
                        <a
                            href="{{ route('pelapor.fasilitas.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            Tampilkan Semua Laporan
                        </a>
                    @else
                        <a
                            href="{{ route('pelapor.fasilitas.create') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                        >
                            Buat Laporan Pertama
                        </a>
                    @endif
                </div>
            </div>
        @else
            <!-- Desktop Table -->
            <section class="hidden overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface md:block">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Kode Tiket</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Laporan &amp; Lokasi</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Prioritas</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Tanggal</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($reports as $report)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                                        {{ $report->ticket_code }}
                                    </td>
                                    <td class="max-w-md px-5 py-4 align-top">
                                        <a
                                            href="{{ route('pelapor.fasilitas.show', $report) }}"
                                            class="font-display text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-primary break-words"
                                        >
                                            {{ $report->title }}
                                        </a>
                                        <p class="mt-1 text-xs text-sigap-text-muted">
                                            {{ $report->location?->building_name }} ({{ $report->location?->floor }}, {{ $report->location?->room_name }})
                                        </p>
                                        <p class="text-xs text-sigap-text-muted">
                                            Kategori: {{ $report->category?->name }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->priorityBadgeClass() }}">
                                            {{ $report->priorityLabel() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                                                {{ $report->statusLabel() }}
                                            </span>
                                            @if ($report->canBeRatedByReporter())
                                                <span class="text-[11px] font-medium text-sigap-primary">Belum diberi rating</span>
                                            @elseif ($report->rating !== null)
                                                <span class="text-[11px] font-medium text-sigap-secondary tabular-nums">Rating: {{ $report->rating }}/5</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ $report->created_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end align-top">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            @if ($report->isEditableByReporter())
                                                <a
                                                    href="{{ route('pelapor.fasilitas.edit', $report) }}"
                                                    class="inline-flex min-h-[36px] items-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-1.5 text-xs font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                                >
                                                    Edit
                                                </a>
                                            @endif
                                            <a
                                                href="{{ route('pelapor.fasilitas.show', $report) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg bg-sigap-primary px-3 py-1.5 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                            >
                                                Detail
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Mobile Card List (No Horizontal Scroll) -->
            <section class="space-y-3 md:hidden" aria-label="Daftar Laporan Fasilitas Mobile">
                @foreach ($reports as $report)
                    <article class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                {{ $report->ticket_code }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                                {{ $report->statusLabel() }}
                            </span>
                        </div>

                        <h2 class="mt-2 font-display text-base font-semibold text-sigap-navy break-words">
                            <a href="{{ route('pelapor.fasilitas.show', $report) }}" class="hover:text-sigap-primary">
                                {{ $report->title }}
                            </a>
                        </h2>

                        <p class="mt-1 text-xs text-sigap-text-muted">
                            {{ $report->location?->building_name }} — {{ $report->location?->room_name }}
                        </p>
                        <p class="text-xs text-sigap-text-muted">
                            {{ $report->category?->name }} &bull; Prioritas {{ $report->priorityLabel() }}
                        </p>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-sigap-border pt-3">
                            <span class="font-mono text-xs text-sigap-text-muted tabular-nums">
                                {{ $report->created_at?->format('d/m/Y H:i') }}
                            </span>
                            <div class="flex items-center gap-2">
                                @if ($report->isEditableByReporter())
                                    <a
                                        href="{{ route('pelapor.fasilitas.edit', $report) }}"
                                        class="inline-flex min-h-[40px] items-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2 text-xs font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                    >
                                        Edit
                                    </a>
                                @endif
                                <a
                                    href="{{ route('pelapor.fasilitas.show', $report) }}"
                                    class="inline-flex min-h-[40px] items-center rounded-lg bg-sigap-primary px-3.5 py-2 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                >
                                    Detail
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            @if ($reports->hasPages())
                <div class="pt-2">
                    {{ $reports->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
