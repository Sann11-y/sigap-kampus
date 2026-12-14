@extends('layouts.app')

@section('title', 'Antrean Verifikasi Klaim')
@section('page_title', 'Antrean Verifikasi Klaim')

@section('content')
    @php
        $statusTabs = [
            '' => 'Semua Klaim',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Antrean Verifikasi Klaim Barang</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Hanya Admin Sarpras yang berwenang mendekripsi <span class="font-mono text-xs">secret_proof_description</span> (AES-256-CBC) pada layar detail verifikasi.
                </p>
            </div>
        </div>

        <!-- Claim Queue KPIs -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan Antrean Klaim">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Pengajuan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">{{ $metrics['total'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Menunggu Verifikasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">{{ $metrics['pending'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Disetujui</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">{{ $metrics['approved'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Ditolak</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-error tabular-nums">{{ $metrics['rejected'] }}</p>
            </div>
        </section>

        <!-- Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-sigap-border pb-3">
            @foreach ($statusTabs as $statusValue => $label)
                <a
                    href="{{ route('admin.claims.index', $statusValue !== '' ? ['status' => $statusValue] : []) }}"
                    class="inline-flex min-h-[40px] items-center rounded-lg px-3.5 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === $statusValue ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($claims->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada antrean klaim</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Pengajuan klaim barang temuan dari pelapor akan muncul di tabel ini.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Barang</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Pengklaim</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Bukti Rahasia</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Diajukan</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($claims as $claim)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="max-w-xs px-5 py-4 align-top">
                                        <p class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                            {{ $claim->item?->item_code ?? '-' }}
                                        </p>
                                        <p class="font-display text-sm font-semibold text-sigap-navy break-words">
                                            {{ $claim->item?->item_name ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <p class="font-medium text-sigap-navy">{{ $claim->claimant?->name ?? '-' }}</p>
                                        <p class="font-mono text-xs text-sigap-text-muted tabular-nums">
                                            {{ $claim->claimant?->identity_number ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <span class="inline-flex items-center rounded-full bg-sigap-info-soft px-2.5 py-0.5 text-xs font-semibold text-sigap-on-info-soft">
                                            Terenkripsi AES-256
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $claim->statusBadgeClass() }}">
                                            {{ $claim->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ $claim->created_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end align-top">
                                        <a
                                            href="{{ route('admin.claims.show', $claim) }}"
                                            class="inline-flex min-h-[38px] items-center rounded-lg bg-sigap-primary px-3.5 py-1.5 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                        >
                                            {{ $claim->isPending() ? 'Dekripsi & Verifikasi' : 'Lihat Detail' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($claims->hasPages())
                <div class="pt-2">
                    {{ $claims->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
