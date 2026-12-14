@extends('layouts.app')

@section('title', 'Verifikasi Klaim #'.$claim->id)
@section('page_title', 'Verifikasi Klaim Terenkripsi')

@section('content')
    @php
        $selectedDecision = old('decision', \App\Models\ItemClaim::STATUS_DISETUJUI);
    @endphp

    <div class="space-y-6">
        <div class="space-y-2">
            <a
                href="{{ route('admin.claims.index') }}"
                class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                &larr; Kembali ke Antrean Verifikasi Klaim
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-sigap-muted px-3 py-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                    KLAIM #{{ $claim->id }}
                </span>
                @if ($claim->item)
                    <span class="rounded-full bg-sigap-info-soft px-3 py-1 font-mono text-xs font-semibold text-sigap-on-info-soft tabular-nums">
                        {{ $claim->item->item_code }}
                    </span>
                @endif
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $claim->statusBadgeClass() }}">
                    {{ $claim->statusLabel() }}
                </span>
            </div>

            <h1 class="font-display text-2xl font-bold text-sigap-navy break-words">
                Verifikasi Klaim: {{ $claim->item?->item_name ?? 'Barang Tidak Ditemukan' }}
            </h1>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Decrypted Secret Proof (Admin Sarpras Only) & Item Context -->
            <div class="space-y-6 lg:col-span-7">
                <!-- AES-256-CBC Decrypted Secret Proof Panel -->
                <section class="rounded-xl border-2 border-sigap-primary/35 bg-sigap-surface p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sigap-border pb-4">
                        <div>
                            <h2 class="font-display text-base font-bold text-sigap-navy">
                                Bukti Rahasia Kepemilikan (Terdekripsi)
                            </h2>
                            <p class="mt-0.5 text-xs text-sigap-text-muted">
                                Didekripsi di memori server menggunakan AES-256-CBC khusus untuk otoritas Admin Sarpras. Dilarang menyebarluaskan.
                            </p>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-sigap-info-soft px-2.5 py-1 font-mono text-[11px] font-semibold text-sigap-on-info-soft">
                            AES-256-CBC
                        </span>
                    </div>

                    <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-bg p-4">
                        <p class="whitespace-pre-line text-sm leading-relaxed font-medium text-sigap-navy break-words">{{ $decryptedSecretProof }}</p>
                    </div>

                    @if ($claim->ownership_proof_photo)
                        <div class="mt-5">
                            <div class="mb-2 flex items-center justify-between">
                                <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Foto Bukti Pendukung dari Pengklaim</p>
                                <a
                                    href="{{ asset('storage/'.$claim->ownership_proof_photo) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-xs font-medium text-sigap-primary hover:underline"
                                >
                                    Buka Penuh
                                </a>
                            </div>
                            <div class="aspect-[16/10] max-w-md overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                                <img
                                    src="{{ asset('storage/'.$claim->ownership_proof_photo) }}"
                                    alt="Bukti pendukung klaim #{{ $claim->id }}"
                                    width="800"
                                    height="500"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                        </div>
                    @endif
                </section>

                <!-- Claimant & Physical Item Reference Card -->
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Data Pengklaim &amp; Referensi Barang</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 border-b border-sigap-border pb-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Nama Pengklaim</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">{{ $claim->claimant?->name ?? '-' }}</dd>
                            <dd class="text-xs text-sigap-text-muted">
                                {{ $claim->claimant?->reporter_type ? ucfirst($claim->claimant->reporter_type) : 'Pelapor' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">NIM / NIDN &amp; Email</dt>
                            <dd class="mt-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">{{ $claim->claimant?->identity_number ?? '-' }}</dd>
                            <dd class="text-xs text-sigap-text-muted break-all">{{ $claim->claimant?->email ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Lokasi Temuan</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $claim->item?->location?->building_name }} — {{ $claim->item?->location?->room_name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Lokasi Penyimpanan</dt>
                            <dd class="mt-1 font-medium text-sigap-secondary">{{ $claim->item?->storage_location ?? '-' }}</dd>
                        </div>
                    </dl>

                    @if ($claim->item)
                        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-12">
                            @if ($claim->item->item_photo_path)
                                <div class="sm:col-span-5">
                                    <div class="aspect-[4/3] overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                                        <img
                                            src="{{ asset('storage/'.$claim->item->item_photo_path) }}"
                                            alt="{{ $claim->item->item_name }}"
                                            width="480"
                                            height="360"
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                        >
                                    </div>
                                </div>
                            @endif
                            <div class="{{ $claim->item->item_photo_path ? 'sm:col-span-7' : 'sm:col-span-12' }}">
                                <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Deskripsi Publik Barang</p>
                                <p class="mt-1.5 whitespace-pre-line text-sm text-sigap-navy break-words">{{ $claim->item->public_description }}</p>
                            </div>
                        </div>
                    @endif
                </section>
            </div>

            <!-- Right Column: Admin Verification Decision Form -->
            <div class="lg:col-span-5">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Keputusan Verifikasi Admin</h2>

                    @if ($claim->isPending())
                        <p class="mt-1.5 text-sm leading-relaxed text-sigap-text-muted">
                            Cocokkan bukti rahasia terdekripsi di sebelah kiri dengan kondisi fisik barang. Bila disetujui, status barang otomatis berubah menjadi <span class="font-semibold text-sigap-secondary">Sudah Dikembalikan</span>.
                        </p>

                        <form method="POST" action="{{ route('admin.claims.verify', $claim) }}" class="mt-5 space-y-5">
                            @csrf
                            @method('PATCH')

                            <fieldset>
                                <legend class="mb-2 block text-sm font-medium text-sigap-navy">
                                    Pilih Keputusan <span class="text-sigap-error" aria-hidden="true">*</span>
                                </legend>
                                <div class="space-y-2.5">
                                    <label
                                        for="decision-approve"
                                        class="flex min-h-[48px] cursor-pointer items-start gap-3 rounded-lg border border-sigap-border-strong bg-sigap-surface p-3.5 transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted/60"
                                    >
                                        <input
                                            id="decision-approve"
                                            name="decision"
                                            type="radio"
                                            value="disetujui"
                                            @checked($selectedDecision === 'disetujui')
                                            required
                                            class="mt-1 size-4 border-sigap-border-strong text-sigap-secondary"
                                        >
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-sigap-secondary">Setujui Klaim &amp; Serahkan Barang</span>
                                            <span class="block text-xs text-sigap-text-muted">Status barang otomatis menjadi Sudah Dikembalikan dan waktu serah terima tercatat.</span>
                                        </span>
                                    </label>

                                    <label
                                        for="decision-reject"
                                        class="flex min-h-[48px] cursor-pointer items-start gap-3 rounded-lg border border-sigap-border-strong bg-sigap-surface p-3.5 transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted/60"
                                    >
                                        <input
                                            id="decision-reject"
                                            name="decision"
                                            type="radio"
                                            value="ditolak"
                                            @checked($selectedDecision === 'ditolak')
                                            required
                                            class="mt-1 size-4 border-sigap-border-strong text-sigap-error"
                                        >
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-sigap-error">Tolak Klaim</span>
                                            <span class="block text-xs text-sigap-text-muted">Wajib menyertakan alasan penolakan yang jelas untuk pengklaim.</span>
                                        </span>
                                    </label>
                                </div>
                                @error('decision')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <div>
                                <label for="admin_verification_note" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Catatan / Alasan Verifikasi
                                    <span id="note-required-indicator" class="{{ $selectedDecision === 'ditolak' ? '' : 'hidden' }} text-sigap-error">*</span>
                                </label>
                                <textarea
                                    id="admin_verification_note"
                                    name="admin_verification_note"
                                    rows="4"
                                    maxlength="1000"
                                    @required($selectedDecision === 'ditolak')
                                    placeholder="Tuliskan hasil pencocokan bukti fisik (wajib minimal 10 karakter jika menolak klaim)..."
                                    class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('admin_verification_note') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                                >{{ old('admin_verification_note') }}</textarea>
                                @error('admin_verification_note')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                id="verify-submit-btn"
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none {{ $selectedDecision === 'ditolak' ? 'bg-sigap-error hover:bg-sigap-error/90' : 'bg-sigap-secondary hover:bg-sigap-secondary/90' }}"
                            >
                                {{ $selectedDecision === 'ditolak' ? 'Tolak Pengajuan Klaim' : 'Setujui Klaim & Tandai Dikembalikan' }}
                            </button>
                        </form>

                        <script>
                            (function () {
                                const radios = document.querySelectorAll('input[name="decision"]');
                                const noteInput = document.getElementById('admin_verification_note');
                                const indicator = document.getElementById('note-required-indicator');
                                const submitBtn = document.getElementById('verify-submit-btn');

                                const syncDecisionUI = function (decision) {
                                    const isReject = decision === 'ditolak';
                                    if (noteInput) {
                                        noteInput.required = isReject;
                                    }
                                    if (indicator) {
                                        indicator.classList.toggle('hidden', !isReject);
                                    }
                                    if (submitBtn) {
                                        submitBtn.textContent = isReject
                                            ? 'Tolak Pengajuan Klaim'
                                            : 'Setujui Klaim & Tandai Dikembalikan';
                                        submitBtn.classList.toggle('bg-sigap-error', isReject);
                                        submitBtn.classList.toggle('hover:bg-sigap-error/90', isReject);
                                        submitBtn.classList.toggle('bg-sigap-secondary', !isReject);
                                        submitBtn.classList.toggle('hover:bg-sigap-secondary/90', !isReject);
                                    }
                                };

                                radios.forEach(function (radio) {
                                    radio.addEventListener('change', function () {
                                        syncDecisionUI(radio.value);
                                    });
                                });
                            })();
                        </script>
                    @else
                        <div class="mt-4 rounded-lg border p-4 text-sm {{ $claim->status === 'disetujui' ? 'border-sigap-secondary/25 bg-sigap-success-soft text-sigap-on-success-soft' : 'border-sigap-error/25 bg-sigap-error-soft text-sigap-on-error-soft' }}">
                            <p class="font-semibold">
                                Klaim telah {{ $claim->statusLabel() }}
                            </p>
                            <p class="mt-1 text-xs">
                                Diverifikasi oleh: <span class="font-semibold">{{ $claim->verifier?->name ?? 'Admin Sarpras' }}</span>
                            </p>
                            @if ($claim->handed_over_at)
                                <p class="mt-1 font-mono text-xs tabular-nums">
                                    Waktu serah terima: {{ $claim->handed_over_at->format('d/m/Y H:i') }} WIB
                                </p>
                            @endif
                        </div>

                        @if ($claim->admin_verification_note)
                            <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted p-4 text-sm text-sigap-navy">
                                <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Catatan Verifikasi Admin</p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $claim->admin_verification_note }}</p>
                            </div>
                        @endif
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
