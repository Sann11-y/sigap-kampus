@extends('layouts.app')

@section('title', 'Master Lokasi Kampus')
@section('page_title', 'Master Lokasi Kampus')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Master Lokasi Kampus</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Kelola daftar gedung, lantai, dan ruangan dengan <span class="font-medium text-sigap-navy">Soft Deactivation</span> (tanpa penghapusan permanen).
                </p>
            </div>
            <a
                href="{{ route('admin.locations.create') }}"
                class="inline-flex min-h-[44px] w-fit items-center gap-2 rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
            >
                + Tambah Lokasi
            </a>
        </div>

        <!-- Summary KPIs -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Ringkasan Master Lokasi">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Lokasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">{{ $metrics['total'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Lokasi Aktif</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">{{ $metrics['active'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Lokasi Nonaktif</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-text-muted tabular-nums">{{ $metrics['inactive'] }}</p>
            </div>
        </section>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.locations.index') }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label for="location-q" class="block text-xs font-semibold text-sigap-text-muted">Cari Gedung / Lantai / Ruangan</label>
                    <input
                        id="location-q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Contoh: Gedung A, Lantai 2, Lab..."
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>
                <div class="md:col-span-3">
                    <label for="location-status" class="block text-xs font-semibold text-sigap-text-muted">Status</label>
                    <select
                        id="location-status"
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
                        href="{{ route('admin.locations.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($locations->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada data lokasi ditemukan</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Tambahkan lokasi baru atau ubah kata kunci pencarian.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Gedung</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Lantai</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Nama Ruangan</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Penggunaan</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($locations as $location)
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="px-5 py-4 font-semibold text-sigap-navy">{{ $location->building_name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sigap-navy">{{ $location->floor }}</td>
                                    <td class="px-5 py-4 text-sigap-navy">{{ $location->room_name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ $location->facility_reports_count }} fasilitas &bull; {{ $location->lost_found_items_count }} barang
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $location->is_active ? 'bg-sigap-success-soft text-sigap-on-success-soft' : 'bg-sigap-muted text-sigap-text-muted' }}">
                                            {{ $location->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('admin.locations.edit', $location) }}"
                                                class="inline-flex min-h-[38px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-3 py-1.5 text-xs font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                            >
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ route('admin.locations.toggle', $location) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[38px] items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors duration-150 motion-reduce:transition-none {{ $location->is_active ? 'border border-sigap-warning/30 bg-sigap-warning-soft text-sigap-on-warning-soft hover:bg-amber-200/70' : 'bg-sigap-secondary text-white hover:bg-teal-800' }}"
                                                >
                                                    {{ $location->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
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

            @if ($locations->hasPages())
                <div class="pt-2">
                    {{ $locations->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
