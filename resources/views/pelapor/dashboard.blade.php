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
                        {{ $user->roleLabel() }} &bull;
                        <span class="font-mono text-xs tabular-nums">{{ $user->identity_number }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('pelapor.fasilitas.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Riwayat Laporan
                    </a>
                    <a
                        href="{{ route('pelapor.fasilitas.create') }}"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                        </svg>
                        <span>Buat Laporan Fasilitas</span>
                    </a>
                </div>
            </div>
        </section>

        @if ($metrics['perlu_rating'] > 0)
            <div class="flex flex-col gap-3 rounded-xl border border-sigap-secondary/25 bg-sigap-success-soft px-5 py-4 text-sm text-sigap-on-success-soft sm:flex-row sm:items-center sm:justify-between">
                <p class="font-medium">
                    Anda memiliki <span class="font-mono font-bold tabular-nums">{{ $metrics['perlu_rating'] }}</span> laporan fasilitas yang telah selesai dan menunggu penilaian Anda.
                </p>
                <a
                    href="{{ route('pelapor.fasilitas.index', ['status' => 'selesai']) }}"
                    class="inline-flex min-h-[40px] w-fit shrink-0 items-center justify-center rounded-lg bg-sigap-secondary px-4 py-2 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-secondary/90"
                >
                    Beri Rating Sekarang
                </a>
            </div>
        @endif

        <!-- Personal KPI Grid -->
        <section aria-label="Ringkasan Statistik Laporan Saya" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <a
                href="{{ route('pelapor.fasilitas.index') }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Total Laporan Saya</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ $metrics['total_reports'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Seluruh tiket pengaduan</p>
            </a>

            <a
                href="{{ route('pelapor.fasilitas.index', ['status' => 'menunggu_verifikasi']) }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Menunggu Verifikasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">
                    {{ $metrics['menunggu_verifikasi'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Masih dapat disunting</p>
            </a>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Dalam Penanganan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-primary tabular-nums">
                    {{ $metrics['dalam_proses'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">Ditugaskan &amp; dikerjakan</p>
            </div>

            <a
                href="{{ route('pelapor.fasilitas.index', ['status' => 'selesai']) }}"
                class="rounded-xl border border-sigap-border bg-sigap-surface p-5 transition-colors duration-150 motion-reduce:transition-none hover:border-sigap-border-strong hover:bg-sigap-bg/50"
            >
                <p class="text-xs font-medium text-sigap-text-muted">Perbaikan Selesai</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ $metrics['selesai'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted tabular-nums">
                    Ditolak: {{ $metrics['ditolak'] }}
                </p>
            </a>
        </section>

        <!-- Recent Facility Reports -->
        <section id="ringkasan-fasilitas" class="rounded-xl border border-sigap-border bg-sigap-surface">
            <div class="flex flex-col gap-2 border-b border-sigap-border px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-semibold text-sigap-navy">Laporan Fasilitas Terbaru</h2>
                    <p class="text-xs text-sigap-text-muted">Menampilkan 5 tiket pengaduan terakhir milik Anda.</p>
                </div>

                @if ($recentReports->isNotEmpty())
                    <a
                        href="{{ route('pelapor.fasilitas.index') }}"
                        class="inline-flex min-h-[40px] w-fit items-center text-sm font-medium text-sigap-primary transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-primary-hover"
                    >
                        Lihat Semua Laporan &rarr;
                    </a>
                @endif
            </div>

            @if ($recentReports->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="font-display text-base font-semibold text-sigap-navy">Belum ada laporan fasilitas</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                        Laporkan kerusakan fasilitas ruang kelas, laboratorium, atau area umum kampus agar segera ditindaklanjuti oleh Sarpras.
                    </p>
                    <div class="mt-5">
                        <a
                            href="{{ route('pelapor.fasilitas.create') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                        >
                            Buat Laporan Pertama
                        </a>
                    </div>
                </div>
            @else
                <div class="divide-y divide-sigap-border">
                    @foreach ($recentReports as $report)
                        <a
                            href="{{ route('pelapor.fasilitas.show', $report) }}"
                            class="flex flex-col gap-3 px-6 py-4 transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/70 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-medium text-sigap-text-muted tabular-nums">
                                        {{ $report->ticket_code }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                                        {{ $report->statusLabel() }}
                                    </span>
                                    @if ($report->canBeRatedByReporter())
                                        <span class="inline-flex items-center rounded-full bg-sigap-info-soft px-2.5 py-0.5 text-xs font-semibold text-sigap-on-info-soft">
                                            Belum Dirating
                                        </span>
                                    @endif
                                </div>
                                <p class="truncate font-display text-sm font-semibold text-sigap-navy sm:text-base">
                                    {{ $report->title }}
                                </p>
                                <p class="truncate text-xs text-sigap-text-muted">
                                    {{ $report->location?->building_name }} ({{ $report->location?->room_name }}) &bull; {{ $report->category?->name }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center justify-between gap-3 sm:flex-col sm:items-end sm:gap-1">
                                <span class="text-xs text-sigap-text-muted tabular-nums">
                                    {{ $report->created_at?->format('d/m/Y H:i') }}
                                </span>
                                <span class="text-xs font-medium text-sigap-primary">Lihat Detail &rarr;</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
