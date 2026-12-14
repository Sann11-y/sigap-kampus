@extends('layouts.app')

@section('layout_mode', 'public')
@section('title', 'Layanan Gangguan Fasilitas & Lost and Found Kampus')

@section('content')
    <!-- Hero Section: Clean Operational SaaS (No eyebrow pill, no 3-step template) -->
    <section class="border-b border-sigap-border bg-sigap-surface">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="max-w-3xl">
                <h1 class="font-display text-3xl font-bold leading-tight tracking-tight text-sigap-navy sm:text-4xl">
                    Pelaporan Fasilitas Kampus &amp; Layanan Lost and Found
                </h1>
                <p class="mt-4 text-base leading-relaxed text-sigap-text-muted sm:text-lg">
                    SIGAP Kampus menghubungkan mahasiswa, dosen, teknisi, dan Admin Sarpras untuk mempercepat penanganan kerusakan fasilitas serta pengembalian barang hilang dan temuan secara terverifikasi.
                </p>
            </div>

            <!-- Two Real Operational Pathways -->
            <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div class="flex flex-col justify-between rounded-xl border border-sigap-border bg-sigap-bg p-6">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-sigap-navy">
                            Pengaduan Kerusakan Fasilitas
                        </h2>
                        <p class="mt-2 text-sm leading-relaxed text-sigap-text-muted">
                            Laporkan kendala kelistrikan, AC, proyektor, jaringan, sanitasi, atau mebel ruang kelas. Pantau progres penanganan teknisi secara transparan hingga selesai dan berikan penilaian layanan.
                        </p>
                    </div>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @auth
                            <a
                                href="{{ route(auth()->user()->dashboardRouteName()) }}"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Buka Portal Saya
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Masuk untuk Melapor
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="flex flex-col justify-between rounded-xl border border-sigap-border bg-sigap-bg p-6">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-sigap-navy">
                            Katalog Barang Hilang &amp; Temuan
                        </h2>
                        <p class="mt-2 text-sm leading-relaxed text-sigap-text-muted">
                            Telusuri barang temuan yang diamankan di Pos Sarpras atau laporan barang hilang di lingkungan kampus.
                        </p>
                    </div>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('lost-found.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                        >
                            Buka Katalog Lost &amp; Found
                        </a>
                        @guest
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-secondary px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-secondary/90"
                            >
                                Masuk untuk Ajukan Klaim
                            </a>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Aggregated Statistics from v_rekap_statistik_sigap -->
    <section id="statistik-layanan" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-bold text-sigap-navy">
                    Statistik Operasional Terkini
                </h2>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Ringkasan agregasi langsung dari basis data layanan kampus tanpa menampilkan data pribadi pelapor.
                </p>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Laporan Fasilitas</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ (int) ($stats->total_laporan_fasilitas ?? 0) }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Perbaikan Selesai</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ (int) ($stats->laporan_selesai ?? 0) }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Rata-rata Rating</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ number_format((float) ($stats->rata_rata_rating ?? 0), 2) }}<span class="text-base font-medium text-sigap-text-muted"> / 5</span>
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Barang Dikembalikan</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-secondary tabular-nums">
                    {{ (int) ($stats->barang_sudah_dikembalikan ?? 0) }}
                </p>
            </div>

            <div class="col-span-2 rounded-xl border border-sigap-border bg-sigap-surface p-5 lg:col-span-1">
                <p class="text-xs font-medium text-sigap-text-muted">Klaim Menunggu Verifikasi</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-warning tabular-nums">
                    {{ (int) ($stats->klaim_menunggu_verifikasi ?? 0) }}
                </p>
            </div>
        </div>
    </section>

    <!-- Public Lost & Found Preview (Zero Reporter Identity) -->
    <section id="lost-found-preview" class="border-t border-sigap-border bg-sigap-surface py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold text-sigap-navy">
                        Pratinjau Barang Hilang &amp; Temuan
                    </h2>
                    <p class="mt-1 text-sm text-sigap-text-muted">
                        Informasi publik terbatas pada ciri umum, lokasi kejadian, dan status barang tanpa mencantumkan identitas pelapor.
                    </p>
                </div>
                <a
                    href="{{ route('lost-found.index') }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Lihat Semua Barang &rarr;
                </a>
            </div>

            @if ($previewItems->isEmpty())
                <div class="mt-6 rounded-xl border border-sigap-border bg-sigap-bg px-6 py-12 text-center">
                    <p class="font-display text-base font-semibold text-sigap-navy">
                        Belum ada data barang hilang atau temuan aktif saat ini
                    </p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-sigap-text-muted">
                        Laporan barang hilang maupun temuan yang telah dicatat oleh civitas akademika atau Admin Sarpras akan tampil di sini.
                    </p>
                </div>
            @else
                <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($previewItems as $item)
                        <article class="flex flex-col overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                            <div class="aspect-[4/3] w-full overflow-hidden border-b border-sigap-border bg-sigap-muted">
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
                            </div>

                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-medium text-sigap-text-muted tabular-nums">
                                        {{ $item->item_code }}
                                    </span>

                                    @if ($item->type === 'found')
                                        <span class="inline-flex items-center rounded-full bg-sigap-info-soft px-2.5 py-0.5 text-xs font-semibold text-sigap-on-info-soft">
                                            Barang Temuan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-sigap-warning-soft px-2.5 py-0.5 text-xs font-semibold text-sigap-on-warning-soft">
                                            Barang Hilang
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mt-2 font-display text-base font-semibold text-sigap-navy break-words">
                                    <a href="{{ route('lost-found.show', $item) }}" class="transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-primary">
                                        {{ $item->item_name }}
                                    </a>
                                </h3>

                                <p class="mt-1.5 line-clamp-2 text-sm text-sigap-text-muted break-words">
                                    {{ $item->public_description }}
                                </p>

                                <dl class="mt-4 space-y-1.5 border-t border-sigap-border pt-3 text-xs text-sigap-text-muted">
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
                                        <dd class="font-medium text-sigap-navy tabular-nums">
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
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
