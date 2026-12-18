@extends('layouts.app')

@section('title', $item->item_name.' ('.$item->item_code.')')
@section('page_title', 'Detail Barang Lost & Found')

@section('content')
    @php
        $user = auth()->user();
    @endphp

    <div class="{{ $user === null ? 'mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8' : '' }} space-y-6">
        @if ($user === null)
            @include('layouts.partials.alerts')
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 space-y-2">
                <a
                    href="{{ route('lost-found.index') }}"
                    class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
                >
                    &larr; Kembali ke Katalog Lost &amp; Found
                </a>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-sigap-muted px-3 py-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                        {{ $item->item_code }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->typeBadgeClass() }}">
                        {{ $item->typeLabel() }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->statusBadgeClass() }}">
                        {{ $item->statusLabel() }}
                    </span>
                </div>

                <h1 class="font-display text-2xl font-bold text-sigap-navy break-words">
                    {{ $item->item_name }}
                </h1>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if ($canEditAsReporter)
                    <a
                        href="{{ route('pelapor.lost-found.edit', $item) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Edit Postingan Saya
                    </a>
                @elseif ($user !== null && $user->isAdmin())
                    <a
                        href="{{ route('admin.lost-found.edit', $item) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Edit di Panel Admin
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Public Item Details (ZERO Reporter PII) -->
            <div class="space-y-6 lg:col-span-7">
                <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                    <div class="aspect-[4/3] w-full border-b border-sigap-border bg-sigap-muted">
                        @if ($item->item_photo_path)
                            <img
                                src="{{ asset('storage/'.$item->item_photo_path) }}"
                                alt="{{ $item->item_name }}"
                                width="800"
                                height="600"
                                loading="lazy"
                                class="h-full w-full object-cover"
                            >
                        @else
                            <div class="flex h-full w-full items-center justify-center px-6 text-center text-sm text-sigap-text-muted">
                                Foto barang tidak dilampirkan.
                            </div>
                        @endif
                    </div>

                    <div class="p-6">
                        <h2 class="font-display text-base font-semibold text-sigap-navy">Informasi Publik Barang</h2>
                        <p class="mt-0.5 text-xs text-sigap-text-muted">
                            Identitas, email, dan nomor telepon pelapor disembunyikan demi privasi dan pencegahan klaim palsu.
                        </p>

                        <dl class="mt-4 grid grid-cols-1 gap-4 border-b border-sigap-border pb-5 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium text-sigap-text-muted">Kategori Barang</dt>
                                <dd class="mt-1 font-medium text-sigap-navy">{{ $item->category?->name ?? '-' }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium text-sigap-text-muted">Tanggal Kejadian</dt>
                                <dd class="mt-1 font-mono text-xs font-medium text-sigap-navy tabular-nums">
                                    {{ $item->incident_date?->format('d/m/Y') ?? '-' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium text-sigap-text-muted">Lokasi Kejadian</dt>
                                <dd class="mt-1 font-medium text-sigap-navy">
                                    {{ $item->location?->building_name }} — {{ $item->location?->floor }}
                                </dd>
                                <dd class="text-xs text-sigap-text-muted">{{ $item->location?->room_name }}</dd>
                            </div>

                            @if ($item->type === 'found' && $item->storage_location)
                                <div>
                                    <dt class="text-xs font-medium text-sigap-text-muted">Lokasi Penyimpanan Saat Ini</dt>
                                    <dd class="mt-1 font-medium text-sigap-secondary break-words">{{ $item->storage_location }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="mt-5">
                            <h3 class="text-xs font-medium uppercase tracking-wider text-sigap-text-muted">Deskripsi Umum</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-sigap-navy break-words">{{ $item->public_description }}</p>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Column: Secret Ownership Claim Form (AES-256-CBC) -->
            <div class="lg:col-span-5">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-lg font-semibold text-sigap-navy">Ajukan Klaim Kepemilikan</h2>

                    @if ($item->status === \App\Models\LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN)
                        <div class="mt-4 rounded-lg border border-sigap-secondary/25 bg-sigap-success-soft p-4 text-sm text-sigap-on-success-soft">
                            <p class="font-semibold">Barang Sudah Dikembalikan</p>
                            <p class="mt-1 text-xs leading-relaxed">
                                Barang ini telah diverifikasi dan diserahkan kepada pemilik sahnya oleh Admin Sarpras.
                            </p>
                        </div>
                    @elseif ($item->type === \App\Models\LostFoundItem::TYPE_LOST)
                        <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted p-4 text-sm text-sigap-text-muted">
                            <p class="font-semibold text-sigap-navy">Laporan Barang Hilang</p>
                            <p class="mt-1 text-xs leading-relaxed">
                                Entri ini adalah pengumuman barang yang sedang dicari. Bila Anda menemukan barang yang sesuai, silakan serahkan ke Pos Sarpras atau laporkan sebagai <span class="font-medium text-sigap-navy">Barang Temuan</span>.
                            </p>
                        </div>
                    @elseif ($user === null)
                        <p class="mt-2 text-sm leading-relaxed text-sigap-text-muted">
                            Merasa barang temuan ini milik Anda? Masuk ke akun SIGAP Kampus untuk mengirimkan ciri rahasia kepemilikan yang dienkripsi otomatis menggunakan AES-256-CBC sebelum diverifikasi oleh Admin Sarpras.
                        </p>
                        <div class="mt-5">
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Masuk untuk Mengajukan Klaim
                            </a>
                        </div>
                    @elseif (! $user->isPelapor())
                        <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted p-4 text-xs leading-relaxed text-sigap-text-muted">
                            Pengajuan klaim kepemilikan diperuntukkan bagi akun Pelapor (Mahasiswa/Dosen).
                            @if ($user->isAdmin())
                                Untuk memverifikasi klaim masuk, buka menu <a href="{{ route('admin.claims.index') }}" class="font-semibold text-sigap-primary hover:underline">Verifikasi Klaim</a>.
                            @endif
                        </div>
                    @elseif ($isItemReporter)
                        <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted p-4 text-sm text-sigap-text-muted">
                            <p class="font-semibold text-sigap-navy">Anda Pelapor Barang Temuan Ini</p>
                            <p class="mt-1 text-xs leading-relaxed">
                                Pengajuan klaim kepemilikan hanya dapat dilakukan oleh sivitas akademika lain yang merupakan pemilik barang.
                            </p>
                        </div>
                    @elseif ($hasPendingClaim)
                        <div class="mt-4 rounded-lg border border-sigap-warning/30 bg-sigap-warning-soft p-4 text-sm text-sigap-on-warning-soft">
                            <p class="font-semibold">Klaim Anda Sedang Menunggu Verifikasi</p>
                            <p class="mt-1 text-xs leading-relaxed">
                                Anda telah mengajukan klaim untuk barang ini. Bukti rahasia Anda tersimpan terenkripsi dan sedang ditinjau oleh Admin Sarpras.
                            </p>
                            <div class="mt-4">
                                <a
                                    href="{{ route('pelapor.claims.index') }}"
                                    class="inline-flex min-h-[40px] items-center justify-center rounded-lg bg-sigap-navy px-4 py-2 text-xs font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-slate"
                                >
                                    Pantau di Klaim Saya
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="mt-3 rounded-lg border border-sigap-info/25 bg-sigap-info-soft px-4 py-3 text-xs leading-relaxed text-sigap-on-info-soft">
                            <strong class="font-semibold">Keamanan Bukti Rahasia (AES-256-CBC):</strong> Ciri khusus yang Anda tulis dienkripsi otomatis sebelum disimpan ke basis data dan <span class="font-semibold">hanya dapat didekripsi oleh Admin Sarpras</span> untuk mencocokkan kepemilikan fisik.
                        </div>

                        <form
                            method="POST"
                            action="{{ route('pelapor.claims.store', $item) }}"
                            enctype="multipart/form-data"
                            class="mt-5 space-y-5"
                        >
                            @csrf

                            <div>
                                <label for="secret_proof_description" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Deskripsi Bukti Rahasia Kepemilikan <span class="text-sigap-error" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="secret_proof_description"
                                    name="secret_proof_description"
                                    rows="5"
                                    required
                                    maxlength="2000"
                                    placeholder="Sebutkan ciri unik yang tidak tampak di deskripsi publik: isi di dalam tas/dompet, stiker khusus, goresan tertentu, wallpaper layar kunci, atau nomor seri..."
                                    class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('secret_proof_description') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                                ></textarea>
                                <p class="mt-1 text-xs text-sigap-text-muted">Minimal 15 karakter. Demi keamanan, isian ini tidak disimpan pada URL atau riwayat sesi.</p>
                                @error('secret_proof_description')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ownership_proof_photo" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Foto Bukti Pendukung <span class="font-normal text-sigap-text-muted">— Opsional</span>
                                </label>
                                <input
                                    id="ownership_proof_photo"
                                    name="ownership_proof_photo"
                                    type="file"
                                    accept="image/*"
                                    class="block w-full rounded-lg border bg-sigap-surface text-base text-sigap-text-muted file:me-4 file:border-0 file:border-e file:border-sigap-border file:bg-sigap-muted file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-sigap-navy hover:file:bg-sigap-border/60 {{ $errors->has('ownership_proof_photo') ? 'border-sigap-error' : 'border-sigap-border-strong' }}"
                                >
                                <p class="mt-1 text-xs text-sigap-text-muted">Contoh: foto nota pembelian, kardus nomor seri, atau foto lama bersama barang (JPG/PNG/WEBP maks 2 MB).</p>
                                @error('ownership_proof_photo')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-secondary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-secondary/90"
                            >
                                Kirim Klaim Terenkripsi
                            </button>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
