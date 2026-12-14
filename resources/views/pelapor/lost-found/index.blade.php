@extends('layouts.app')

@section('title', 'Postingan Lost & Found Saya')
@section('page_title', 'Postingan Lost & Found Saya')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Postingan Barang Saya</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Kelola laporan barang hilang dan temuan yang Anda kirimkan. Data dapat disunting selama barang belum dikembalikan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('lost-found.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Katalog Publik
                </a>
                <a
                    href="{{ route('pelapor.lost-found.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Posting Barang Baru
                </a>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Belum ada postingan barang</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                    Laporkan barang yang hilang atau barang temuan di sekitar kampus agar cepat terhubung dengan pemiliknya.
                </p>
                <div class="mt-5">
                    <a
                        href="{{ route('pelapor.lost-found.create') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Posting Barang Pertama
                    </a>
                </div>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($items as $item)
                    <article class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">{{ $item->item_code }}</span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->typeBadgeClass() }}">
                                        {{ $item->typeLabel() }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->statusBadgeClass() }}">
                                        {{ $item->statusLabel() }}
                                    </span>
                                </div>

                                <h2 class="font-display text-base font-semibold text-sigap-navy break-words">
                                    <a href="{{ route('lost-found.show', $item) }}" class="hover:text-sigap-primary">
                                        {{ $item->item_name }}
                                    </a>
                                </h2>

                                <p class="text-xs text-sigap-text-muted">
                                    {{ $item->location?->building_name }} — {{ $item->location?->room_name }} &bull;
                                    {{ $item->category?->name }} &bull;
                                    <span class="font-mono tabular-nums">{{ $item->incident_date?->format('d/m/Y') }}</span>
                                </p>

                                @if ($item->type === 'found' && $item->storage_location)
                                    <p class="text-xs font-medium text-sigap-secondary">
                                        Penyimpanan: {{ $item->storage_location }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('lost-found.show', $item) }}"
                                    class="inline-flex min-h-[40px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2 text-xs font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                >
                                    Detail
                                </a>
                                @if ($item->isEditableByReporter())
                                    <a
                                        href="{{ route('pelapor.lost-found.edit', $item) }}"
                                        class="inline-flex min-h-[40px] items-center justify-center rounded-lg bg-sigap-primary px-3.5 py-2 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                    >
                                        Edit
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($items->hasPages())
                <div class="pt-2">
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
