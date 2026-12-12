@extends('layouts.app')

@section('title', 'Dashboard Admin Sarpras')
@section('page_title', 'Dashboard Admin Sarpras')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Dashboard Admin Sarpras</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Statistik operasional langsung dari view <span class="font-mono text-xs">v_rekap_statistik_sigap</span> serta kesiapan master data.
                </p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-sigap-muted px-3 py-1 text-xs font-medium text-sigap-text-muted">
                CRUD Operasional &amp; Export CSV: Fase Berikutnya
            </span>
        </div>

        <!-- Primary Operational KPIs -->
        <section aria-label="KPI Operasional Sarpras" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Laporan Fasilitas</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ (int) ($stats->total_laporan_fasilitas ?? 0) }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Prioritas Kritis Aktif</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-error tabular-nums">
                    {{ (int) ($stats->laporan_prioritas_kritis_aktif ?? 0) }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted tabular-nums">
                    Darurat: {{ (int) ($stats->laporan_darurat_aktif ?? 0) }} &bull; Tinggi: {{ (int) ($stats->laporan_tinggi_aktif ?? 0) }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Rata-rata Rating</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ number_format((float) ($stats->rata_rata_rating ?? 0), 2) }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted tabular-nums">
                    Dari {{ (int) ($stats->total_laporan_terrating ?? 0) }} ulasan
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Klaim Menunggu Verifikasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">
                    {{ (int) ($stats->klaim_menunggu_verifikasi ?? 0) }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Barang Dikembalikan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ (int) ($stats->barang_sudah_dikembalikan ?? 0) }}
                </p>
            </div>
        </section>

        <!-- Detailed Status & Master Data Breakdown -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="rounded-xl border border-sigap-border bg-sigap-surface lg:col-span-7">
                <div class="border-b border-sigap-border px-6 py-4">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Sebaran Status Laporan Fasilitas</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-start text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-start">Status Tiket</th>
                                <th scope="col" class="px-6 py-3 text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            <tr>
                                <td class="px-6 py-3 text-sigap-navy">Menunggu Verifikasi</td>
                                <td class="px-6 py-3 text-end font-mono font-semibold tabular-nums">{{ (int) ($stats->laporan_menunggu_verifikasi ?? 0) }}</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3 text-sigap-navy">Ditugaskan ke Teknisi</td>
                                <td class="px-6 py-3 text-end font-mono font-semibold tabular-nums">{{ (int) ($stats->laporan_ditugaskan ?? 0) }}</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3 text-sigap-navy">Sedang Dikerjakan</td>
                                <td class="px-6 py-3 text-end font-mono font-semibold tabular-nums">{{ (int) ($stats->laporan_sedang_dikerjakan ?? 0) }}</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3 text-sigap-navy">Menunggu Konfirmasi Admin</td>
                                <td class="px-6 py-3 text-end font-mono font-semibold tabular-nums">{{ (int) ($stats->laporan_menunggu_konfirmasi_admin ?? 0) }}</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3 text-sigap-navy">Selesai</td>
                                <td class="px-6 py-3 text-end font-mono font-semibold text-sigap-secondary tabular-nums">{{ (int) ($stats->laporan_selesai ?? 0) }}</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3 text-sigap-navy">Ditolak</td>
                                <td class="px-6 py-3 text-end font-mono font-semibold text-sigap-error tabular-nums">{{ (int) ($stats->laporan_ditolak ?? 0) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl border border-sigap-border bg-sigap-surface lg:col-span-5">
                <div class="border-b border-sigap-border px-6 py-4">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Ringkasan Master Data &amp; Lost &amp; Found</h2>
                </div>
                <dl class="divide-y divide-sigap-border px-6 text-sm">
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Lokasi Kampus Aktif</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $masterMetrics['active_locations'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Kategori Fasilitas Aktif</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $masterMetrics['active_facility_categories'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Kategori Barang Aktif</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $masterMetrics['active_item_categories'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Total Barang Lost &amp; Found</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ (int) ($stats->total_barang_lost_found ?? 0) }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Barang Diamankan di Sarpras</dt>
                        <dd class="font-mono font-semibold text-sigap-primary tabular-nums">{{ (int) ($stats->barang_diamankan ?? 0) }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Klaim Disetujui / Ditolak</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">
                            {{ (int) ($stats->klaim_disetujui ?? 0) }} / {{ (int) ($stats->klaim_ditolak ?? 0) }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
@endsection
