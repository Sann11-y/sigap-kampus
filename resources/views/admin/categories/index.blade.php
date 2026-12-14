@extends('layouts.app')

@section('title', 'Master Kategori')
@section('page_title', 'Master Kategori')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Master Kategori Fasilitas &amp; Barang</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Kelola kategori untuk laporan fasilitas dan katalog Lost &amp; Found menggunakan <span class="font-medium text-sigap-navy">Soft Deactivation</span> (tanpa hapus permanen).
                </p>
            </div>
            <a
                href="{{ route('admin.categories.create') }}"
                class="inline-flex min-h-[44px] w-fit items-center gap-2 rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
            >
                + Tambah Kategori
            </a>
        </div>

        <!-- Summary KPIs -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan Master Kategori">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Kategori</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">{{ $metrics['total'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Kategori Fasilitas</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-primary tabular-nums">{{ $metrics['fasilitas'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Kategori Barang</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">{{ $metrics['barang'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Nonaktif</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-text-muted tabular-nums">{{ $metrics['inactive'] }}</p>
            </div>
        </section>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.categories.index') }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="cat-q" class="block text-xs font-semibold text-sigap-text-muted">Cari Nama / Deskripsi Kategori</label>
                    <input
                        id="cat-q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Contoh: Kelistrikan, Elektronik..."
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>
                <div class="md:col-span-2">
                    <label for="cat-type" class="block text-xs font-semibold text-sigap-text-muted">Tipe</label>
                    <select
                        id="cat-type"
                        name="type"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="fasilitas" @selected($filters['type'] === 'fasilitas')>Fasilitas</option>
                        <option value="barang" @selected($filters['type'] === 'barang')>Barang</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="cat-status" class="block text-xs font-semibold text-sigap-text-muted">Status</label>
                    <select
                        id="cat-status"
                        name="status"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="flex items-end gap-2 md:col-span-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Filter
                    </button>
                    <a
                        href="{{ route('admin.categories.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($categories->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada data kategori ditemukan</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Tambahkan kategori baru atau sesuaikan filter pencarian.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Nama Kategori</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Tipe</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Deskripsi</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Penggunaan</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($categories as $category)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="px-5 py-4 font-semibold text-sigap-navy">{{ $category->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $category->type === 'fasilitas' ? 'bg-sigap-info-soft text-sigap-on-info-soft' : 'bg-sigap-warning-soft text-sigap-on-warning-soft' }}">
                                            {{ $category->type === 'fasilitas' ? 'Fasilitas' : 'Barang' }}
                                        </span>
                                    </td>
                                    <td class="max-w-xs px-5 py-4 text-xs text-sigap-text-muted break-words">
                                        {{ $category->description ?: '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ $category->type === 'fasilitas' ? $category->facility_reports_count.' tiket' : $category->lost_found_items_count.' barang' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $category->is_active ? 'bg-sigap-success-soft text-sigap-on-success-soft' : 'bg-sigap-muted text-sigap-text-muted' }}">
                                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('admin.categories.edit', $category) }}"
                                                class="inline-flex min-h-[38px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-3 py-1.5 text-xs font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                            >
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[38px] items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors duration-150 motion-reduce:transition-none {{ $category->is_active ? 'border border-sigap-warning/30 bg-sigap-warning-soft text-sigap-on-warning-soft hover:bg-amber-200/70' : 'bg-sigap-secondary text-white hover:bg-teal-800' }}"
                                                >
                                                    {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($categories->hasPages())
                <div class="pt-2">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
