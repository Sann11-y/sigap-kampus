@extends('layouts.app')

@section('title', 'Daftar Klaim Saya')
@section('page_title', 'Daftar Klaim Saya')

@section('content')
    @php
        $statusTabs = [
            '' => 'Semua',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Daftar Klaim Barang Saya</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Pantau status verifikasi klaim barang temuan Anda. Bukti rahasia tersimpan terenkripsi AES-256-CBC dan hanya didekripsi oleh Admin Sarpras.
                </p>
            </div>

            <a
                href="{{ route('lost-found.index', ['type' => 'found']) }}"
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
            >
                Telusuri Barang Temuan
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-b border-sigap-border pb-3">
            @foreach ($statusTabs as $statusValue => $label)
                <a
                    href="{{ route('pelapor.claims.index', $statusValue !== '' ? ['status' => $statusValue] : []) }}"
                    class="inline-flex min-h-[40px] items-center rounded-lg px-3.5 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === $statusValue ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($claims->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Belum ada pengajuan klaim</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                    Buka detail barang temuan pada katalog Lost &amp; Found untuk mengajukan klaim kepemilikan dengan bukti rahasia.
                </p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($claims as $claim)
                    <article class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                        {{ $claim->item?->item_code ?? '-' }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $claim->statusBadgeClass() }}">
                                        {{ $claim->statusLabel() }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full bg-sigap-muted px-2.5 py-0.5 text-[11px] font-medium text-sigap-text-muted">
                                        Bukti Rahasia Terenkripsi AES-256
                                    </span>
                                </div>

                                <h2 class="font-display text-base font-semibold text-sigap-navy break-words">
                                    @if ($claim->item)
                                        <a href="{{ route('lost-found.show', $claim->item) }}" class="hover:text-sigap-primary">
                                            {{ $claim->item->item_name }}
                                        </a>
                                    @else
                                        Barang tidak tersedia
                                    @endif
                                </h2>

                                <p class="text-xs text-sigap-text-muted">
                                    Diajukan pada <span class="font-mono tabular-nums">{{ $claim->created_at?->format('d/m/Y H:i') }} WIB</span>
                                    @if ($claim->item?->storage_location)
                                        &bull; Lokasi penyimpanan: <span class="font-medium text-sigap-navy">{{ $claim->item->storage_location }}</span>
                                    @endif
                                </p>

                                @if ($claim->handed_over_at)
                                    <p class="text-xs font-medium text-sigap-secondary tabular-nums">
                                        Diserahkan / Dikonfirmasi pada {{ $claim->handed_over_at->format('d/m/Y H:i') }} WIB
                                    </p>
                                @endif

                                @if ($claim->admin_verification_note)
                                    <div class="rounded-lg border px-3.5 py-2.5 text-xs {{ $claim->status === 'ditolak' ? 'border-sigap-error/25 bg-sigap-error-soft text-sigap-on-error-soft' : 'border-sigap-secondary/25 bg-sigap-success-soft/60 text-sigap-on-success-soft' }}">
                                        <span class="font-semibold">Catatan Verifikasi Admin:</span> {{ $claim->admin_verification_note }}
                                    </div>
                                @endif
                            </div>

                            @if ($claim->item)
                                <div class="shrink-0">
                                    <a
                                        href="{{ route('lost-found.show', $claim->item) }}"
                                        class="inline-flex min-h-[40px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2 text-xs font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                    >
                                        Lihat Barang
                                    </a>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($claims->hasPages())
                <div class="pt-2">
                    {{ $claims->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
