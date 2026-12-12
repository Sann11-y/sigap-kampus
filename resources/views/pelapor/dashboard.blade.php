@extends('layouts.app')

@section('title', 'Dashboard Pelapor')
@section('page_title', 'Dashboard Pelapor')

@section('content')
    <div class="space-y-6">
        <!-- Header Summary -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <h1 class="font-display text-2xl font-bold text-sigap-navy break-words">
                        Halo, {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-sigap-text-muted">
                        Portal {{ $user->roleLabel() }} &bull;
                        <span class="font-mono text-xs tabular-nums">{{ $user->identity_number }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('notifications.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Pusat Notifikasi
                    </a>
                    <a
                        href="{{ route('profile.edit') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Kelola Profil
                    </a>
                </div>
            </div>
        </section>

        <!-- Personal KPI Grid -->
        <section aria-label="Ringkasan Aktivitas Saya" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Laporan Saya</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ $metrics['total_reports'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Laporan Aktif</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">
                    {{ $metrics['active_reports'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Laporan Selesai</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ $metrics['completed_reports'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Klaim Barang Saya</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-primary tabular-nums">
                    {{ $metrics['my_claims'] }}
                </p>
            </div>
        </section>

        <!-- Recent Facility Reports (Scoped Strictly to reporter_id = Auth::id()) -->
        <section id="ringkasan-fasilitas" class="rounded-xl border border-sigap-border bg-sigap-surface">
            <div class="flex flex-col gap-2 border-b border-sigap-border px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-semibold text-sigap-navy">Riwayat Laporan Fasilitas Terbaru</h2>
                    <p class="text-xs text-sigap-text-muted">Hanya menampilkan tiket pengaduan yang Anda kirimkan.</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full bg-sigap-muted px-3 py-1 text-xs font-medium text-sigap-text-muted">
                    Modul Pengaduan &amp; Klaim: Fase Berikutnya
                </span>
            </div>

            @if ($recentReports->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="font-display text-base font-semibold text-sigap-navy">Belum ada laporan fasilitas</p>
                    <p class="mt-1 text-sm text-sigap-text-muted">
                        Formulir pembuatan dan pemantauan laporan fasilitas akan aktif pada fase implementasi modul operasional.
                    </p>
                </div>
            @else
                <div class="divide-y divide-sigap-border">
                    @foreach ($recentReports as $report)
                        <div class="flex flex-col gap-2 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="font-mono text-xs text-sigap-text-muted tabular-nums">{{ $report->ticket_code }}</p>
                                <p class="truncate text-sm font-semibold text-sigap-navy">{{ $report->title }}</p>
                                <p class="truncate text-xs text-sigap-text-muted">
                                    {{ $report->location?->building_name }} — {{ $report->location?->room_name }} &bull; {{ $report->category?->name }}
                                </p>
                            </div>
                            <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-sigap-info-soft px-2.5 py-1 text-xs font-semibold text-sigap-on-info-soft">
                                {{ str_replace('_', ' ', ucfirst($report->status)) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
