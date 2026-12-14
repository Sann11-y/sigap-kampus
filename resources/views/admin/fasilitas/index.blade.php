@extends('layouts.app')

@section('title', 'Manajemen Laporan Fasilitas')
@section('page_title', 'Manajemen Laporan Fasilitas')

@section('content')
    @php
        $statusOptions = [
            '' => 'Semua Status',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'ditugaskan' => 'Ditugaskan',
            'sedang_dikerjakan' => 'Sedang Dikerjakan',
            'menunggu_konfirmasi_admin' => 'Menunggu Konfirmasi Admin',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];
        $priorityOptions = [
            '' => 'Semua Prioritas',
            'darurat' => 'Darurat',
            'tinggi' => 'Tinggi',
            'sedang' => 'Sedang',
            'rendah' => 'Rendah',
        ];
        $exportParams = array_filter([
            'status' => $filters['status'],
            'priority' => $filters['priority'],
        ], fn ($value): bool => $value !== '' && $value !== null);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Verifikasi &amp; Penugasan Laporan Fasilitas</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Tentukan prioritas penanganan, tugaskan teknisi Sarpras, konfirmasi penyelesaian, atau ekspor rekap CSV aman.
                </p>
            </div>
            <a
                href="{{ route('admin.rekap.export', $exportParams) }}"
                class="inline-flex min-h-[44px] w-fit items-center gap-2 rounded-lg border border-sigap-border bg-sigap-surface px-4 py-2 text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Export CSV
            </a>
        </div>

        <!-- Queue Metrics -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-5" aria-label="Ringkasan Antrean Laporan">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Total Tiket</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-navy tabular-nums">{{ $metrics['total'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Menunggu Verifikasi</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-warning tabular-nums">{{ $metrics['menunggu_verifikasi'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Ditugaskan / Dikerjakan</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-primary tabular-nums">{{ $metrics['ditugaskan'] + $metrics['sedang_dikerjakan'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Menunggu Konfirmasi</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-warning tabular-nums">{{ $metrics['menunggu_konfirmasi_admin'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Selesai / Ditolak</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-secondary tabular-nums">
                    {{ $metrics['selesai'] }} <span class="text-base font-normal text-sigap-text-muted">/ {{ $metrics['ditolak'] }}</span>
                </p>
            </div>
        </section>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('admin.fasilitas.index') }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                <div class="xl:col-span-2">
                    <label for="filter-q" class="block text-xs font-semibold text-sigap-text-muted">Cari Tiket / Judul / Pelapor</label>
                    <input
                        id="filter-q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Kode tiket, judul, pelapor, gedung..."
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>

                <div>
                    <label for="filter-status" class="block text-xs font-semibold text-sigap-text-muted">Status</label>
                    <select
                        id="filter-status"
                        name="status"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-priority" class="block text-xs font-semibold text-sigap-text-muted">Prioritas</label>
                    <select
                        id="filter-priority"
                        name="priority"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        @foreach ($priorityOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-category" class="block text-xs font-semibold text-sigap-text-muted">Kategori</label>
                    <select
                        id="filter-category"
                        name="category_id"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category_id'] === $category->id)>
                                {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-location" class="block text-xs font-semibold text-sigap-text-muted">Lokasi</label>
                    <select
                        id="filter-location"
                        name="location_id"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected($filters['location_id'] === $location->id)>
                                {{ $location->building_name }} - {{ $location->room_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                <a
                    href="{{ route('admin.fasilitas.index') }}"
                    class="inline-flex min-h-[40px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                >
                    Reset
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-[40px] items-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Terapkan Filter
                </button>
            </div>
        </form>

        <!-- Data Table -->
        @if ($reports->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada laporan fasilitas ditemukan</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Sesuaikan filter pencarian atau tunggu laporan baru masuk dari civitas kampus.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Tiket &amp; Laporan</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Lokasi &amp; Kategori</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Pelapor</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Prioritas &amp; Status</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Teknisi</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($reports as $report)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="max-w-xs px-5 py-4 align-top">
                                        <p class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                            {{ $report->ticket_code }}
                                        </p>
                                        <p class="mt-0.5 font-display text-sm font-semibold text-sigap-navy break-words">
                                            {{ $report->title }}
                                        </p>
                                        <p class="mt-1 font-mono text-xs text-sigap-text-muted tabular-nums">
                                            {{ $report->created_at?->format('d/m/Y H:i') }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-medium text-sigap-navy">{{ $report->location?->building_name ?? '-' }}</p>
                                        <p class="text-xs text-sigap-text-muted">
                                            {{ $report->location?->floor ?? '-' }} &bull; {{ $report->location?->room_name ?? '-' }}
                                        </p>
                                        <span class="mt-1 inline-flex items-center rounded-md bg-sigap-muted px-2 py-0.5 text-xs font-medium text-sigap-navy">
                                            {{ $report->category?->name ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <p class="font-medium text-sigap-navy">{{ $report->reporter?->name ?? '-' }}</p>
                                        <p class="font-mono text-xs text-sigap-text-muted tabular-nums">{{ $report->reporter?->identity_number ?? '-' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <div class="flex flex-col items-start gap-1.5">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                                                {{ $report->statusLabel() }}
                                            </span>
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->priorityBadgeClass() }}">
                                                Prioritas: {{ $report->priorityLabel() }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        @if ($report->assignee)
                                            <p class="font-medium text-sigap-navy">{{ $report->assignee->name }}</p>
                                            <p class="font-mono text-xs text-sigap-text-muted tabular-nums">{{ $report->assignee->identity_number }}</p>
                                        @else
                                            <span class="text-xs italic text-sigap-text-muted">Belum ditugaskan</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end align-top">
                                        <a
                                            href="{{ route('admin.fasilitas.show', $report) }}"
                                            class="inline-flex min-h-[38px] items-center rounded-lg bg-sigap-primary px-3.5 py-1.5 text-xs font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                        >
                                            @if ($report->status === 'menunggu_verifikasi')
                                                Verifikasi &amp; Tugaskan
                                            @elseif ($report->status === 'menunggu_konfirmasi_admin')
                                                Konfirmasi Hasil
                                            @else
                                                Lihat Detail
                                            @endif
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($reports->hasPages())
                <div class="pt-2">
                    {{ $reports->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
