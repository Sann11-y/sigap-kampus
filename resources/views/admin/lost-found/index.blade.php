@extends('layouts.app')

@section('title', 'Kelola Katalog Lost & Found')
@section('page_title', 'Kelola Katalog Lost & Found')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Katalog Lost &amp; Found (Admin Sarpras)</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Kelola seluruh postingan barang hilang dan temuan kampus tanpa penghapusan permanen (Zero-DELETE).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('admin.claims.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Antrean Klaim
                </a>
                <a
                    href="{{ route('admin.lost-found.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Tambah Barang
                </a>
            </div>
        </div>

        <!-- Filters -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.lost-found.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4">
                    <label for="admin-lf-q" class="sr-only">Cari barang</label>
                    <input
                        id="admin-lf-q"
                        name="q"
                        type="search"
                        value="{{ $searchQuery }}"
                        placeholder="Cari kode (LNF-...), nama barang, atau lokasi..."
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="admin-lf-type" class="sr-only">Tipe</label>
                    <select
                        id="admin-lf-type"
                        name="type"
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-2.5 text-base text-sigap-navy focus:border-sigap-accent"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="found" @selected($typeFilter === 'found')>Temuan</option>
                        <option value="lost" @selected($typeFilter === 'lost')>Hilang</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="admin-lf-status" class="sr-only">Status</label>
                    <select
                        id="admin-lf-status"
                        name="status"
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-2.5 text-base text-sigap-navy focus:border-sigap-accent"
                    >
                        <option value="">Semua Status</option>
                        <option value="dicari" @selected($statusFilter === 'dicari')>Dicari</option>
                        <option value="diamankan_di_sarpras" @selected($statusFilter === 'diamankan_di_sarpras')>Diamankan</option>
                        <option value="proses_klaim" @selected($statusFilter === 'proses_klaim')>Proses Klaim</option>
                        <option value="sudah_dikembalikan" @selected($statusFilter === 'sudah_dikembalikan')>Dikembalikan</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="admin-lf-category" class="sr-only">Kategori</label>
                    <select
                        id="admin-lf-category"
                        name="category_id"
                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-2.5 text-base text-sigap-navy focus:border-sigap-accent"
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
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Filter
                    </button>
                    @if ($searchQuery !== '' || $typeFilter !== '' || $statusFilter !== '' || $categoryId > 0)
                        <a
                            href="{{ route('admin.lost-found.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-2 text-sm font-medium text-sigap-navy hover:bg-sigap-muted"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        @if ($items->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Belum ada data katalog barang</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Tambahkan data barang temuan atau hilang baru melalui tombol di atas.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Kode</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Barang &amp; Lokasi</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Tipe &amp; Status</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Penyimpanan</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Klaim</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($items as $item)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                                        {{ $item->item_code }}
                                    </td>
                                    <td class="max-w-sm px-5 py-4 align-top">
                                        <p class="font-display text-sm font-semibold text-sigap-navy break-words">{{ $item->item_name }}</p>
                                        <p class="mt-0.5 text-xs text-sigap-text-muted">
                                            {{ $item->location?->building_name }} ({{ $item->location?->room_name }}) &bull; {{ $item->category?->name }}
                                        </p>
                                        <p class="mt-0.5 font-mono text-[11px] text-sigap-text-muted tabular-nums">
                                            Kejadian: {{ $item->incident_date?->format('d/m/Y') }} &bull; Pelapor: {{ $item->reporter?->name ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->typeBadgeClass() }}">
                                                {{ $item->typeLabel() }}
                                            </span>
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->statusBadgeClass() }}">
                                                {{ $item->statusLabel() }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="max-w-[200px] px-5 py-4 align-top text-xs text-sigap-navy break-words">
                                        {{ $item->storage_location ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 align-top font-mono text-xs tabular-nums">
                                        <span class="font-semibold text-sigap-navy">{{ $item->claims_count }}</span>
                                        @if ($item->pending_claims_count > 0)
                                            <span class="ms-1 inline-flex items-center rounded-full bg-sigap-warning-soft px-2 py-0.5 font-sans text-[11px] font-semibold text-sigap-on-warning-soft">
                                                {{ $item->pending_claims_count }} menunggu
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end align-top">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('lost-found.show', $item) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3 py-1.5 text-xs font-medium text-sigap-navy hover:bg-sigap-muted"
                                            >
                                                Publik
                                            </a>
                                            <a
                                                href="{{ route('admin.lost-found.edit', $item) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg bg-sigap-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-sigap-primary-hover"
                                            >
                                                Edit
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($items->hasPages())
                <div class="pt-2">
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
