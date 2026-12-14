@extends('layouts.app')

@section('title', 'Katalog Lost & Found')
@section('page_title', 'Katalog Lost & Found')

@section('content')
    @php
        $user = auth()->user();
        $statusTabs = [
            '' => 'Semua Status',
            'diamankan_di_sarpras' => 'Diamankan di Sarpras',
            'dicari' => 'Dicari',
            'proses_klaim' => 'Proses Klaim',
            'sudah_dikembalikan' => 'Sudah Dikembalikan',
        ];
    @endphp

    <div class="{{ $user === null ? 'mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8' : '' }} space-y-6">
        @if ($user === null)
            @include('layouts.partials.alerts')
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy sm:text-3xl">
                    Katalog Barang Hilang &amp; Temuan
                </h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Informasi barang hilang dan temuan di lingkungan kampus tanpa menampilkan identitas pribadi pelapor.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($user !== null && $user->isPelapor())
                    <a
                        href="{{ route('pelapor.lost-found.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Postingan Saya
                    </a>
                    <a
                        href="{{ route('pelapor.lost-found.create') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Posting Barang
                    </a>
                @elseif ($user !== null && $user->isAdmin())
                    <a
                        href="{{ route('admin.lost-found.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Kelola Katalog Admin
                    </a>
                @elseif ($user === null)
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Masuk untuk Posting / Klaim
                    </a>
                @endif
            </div>
        </div>

        <!-- URL-as-State Filter Bar -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('lost-found.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                @if ($statusFilter !== '')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif

                <div class="md:col-span-5">
                    <label for="lf-search" class="sr-only">Cari barang berdasarkan kode, nama, deskripsi, atau lokasi</label>
                    <input
                        id="lf-search"
                        name="q"
                        type="search"
                        value="{{ $searchQuery }}"
                        placeholder="Cari kode (LNF-...), nama barang, ciri umum, atau gedung..."
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                    >
                </div>

                <div class="md:col-span-3">
                    <label for="lf-type" class="sr-only">Filter tipe barang</label>
                    <select
                        id="lf-type"
                        name="type"
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="found" @selected($typeFilter === 'found')>Barang Temuan</option>
                        <option value="lost" @selected($typeFilter === 'lost')>Barang Hilang</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="lf-category" class="sr-only">Filter kategori barang</label>
                    <select
                        id="lf-category"
                        name="category_id"
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                    >
                        <option value="0">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 md:col-span-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-sigap-primary px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Filter
                    </button>
                    @if ($searchQuery !== '' || $typeFilter !== '' || $statusFilter !== '' || $categoryId > 0)
                        <a
                            href="{{ route('lost-found.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-sigap-border pt-4">
                @foreach ($statusTabs as $statusValue => $label)
                    @php
                        $params = array_filter([
                            'type' => $typeFilter !== '' ? $typeFilter : null,
                            'status' => $statusValue !== '' ? $statusValue : null,
                            'category_id' => $categoryId > 0 ? $categoryId : null,
                            'q' => $searchQuery !== '' ? $searchQuery : null,
                        ], fn ($value): bool => $value !== null);
                    @endphp
                    <a
                        href="{{ route('lost-found.index', $params) }}"
                        class="inline-flex min-h-[38px] items-center rounded-lg px-3 py-1.5 text-xs font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === $statusValue ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-bg text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        @if ($items->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">
                    Belum ada data barang yang sesuai
                </p>
                <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                    Coba ubah filter pencarian atau periksa kembali katalog barang hilang dan temuan nanti.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <article class="flex flex-col overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                        <a href="{{ route('lost-found.show', $item) }}" class="block aspect-[4/3] w-full overflow-hidden border-b border-sigap-border bg-sigap-muted">
                            @if ($item->item_photo_path)
                                <img
                                    src="{{ asset('storage/'.$item->item_photo_path) }}"
                                    alt="{{ $item->item_name }}"
                                    width="640"
                                    height="480"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <div class="flex h-full w-full items-center justify-center px-4 text-center text-xs font-medium text-sigap-text-muted">
                                    Foto barang belum diunggah
                                </div>
                            @endif
                        </a>

                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                    {{ $item->item_code }}
                                </span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->typeBadgeClass() }}">
                                    {{ $item->typeLabel() }}
                                </span>
                            </div>

                            <h2 class="mt-2 font-display text-base font-semibold text-sigap-navy break-words">
                                <a href="{{ route('lost-found.show', $item) }}" class="transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-primary">
                                    {{ $item->item_name }}
                                </a>
                            </h2>

                            <p class="mt-1.5 line-clamp-2 text-sm text-sigap-text-muted break-words">
                                {{ $item->public_description }}
                            </p>

                            <dl class="mt-4 space-y-1.5 border-t border-sigap-border pt-3 text-xs text-sigap-text-muted">
                                <div class="flex items-center justify-between gap-2">
                                    <dt>Status</dt>
                                    <dd>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $item->statusBadgeClass() }}">
                                            {{ $item->statusLabel() }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt>Kategori</dt>
                                    <dd class="truncate font-medium text-sigap-navy">{{ $item->category?->name ?? '-' }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt>Lokasi</dt>
                                    <dd class="truncate font-medium text-sigap-navy">
                                        {{ $item->location ? $item->location->building_name.' — '.$item->location->room_name : '-' }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt>Tanggal Kejadian</dt>
                                    <dd class="font-mono font-medium text-sigap-navy tabular-nums">
                                        {{ $item->incident_date?->format('d/m/Y') ?? '-' }}
                                    </dd>
                                </div>
                                @if ($item->type === 'found' && $item->storage_location)
                                    <div class="flex items-center justify-between gap-2">
                                        <dt>Penyimpanan</dt>
                                        <dd class="truncate font-medium text-sigap-secondary">{{ $item->storage_location }}</dd>
                                    </div>
                                @endif
                            </dl>

                            <div class="mt-4 pt-2">
                                <a
                                    href="{{ route('lost-found.show', $item) }}"
                                    class="inline-flex min-h-[42px] w-full items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                >
                                    Lihat Detail{{ $item->isClaimable() ? ' & Klaim' : '' }}
                                </a>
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
