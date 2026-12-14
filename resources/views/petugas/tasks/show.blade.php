@extends('layouts.app')

@section('title', 'Detail Tugas '.$report->ticket_code)
@section('page_title', 'Detail Tugas Perbaikan')

@section('content')
    @php
        $statusOrder = [
            'menunggu_verifikasi' => 1,
            'ditugaskan' => 2,
            'sedang_dikerjakan' => 3,
            'menunggu_konfirmasi_admin' => 4,
            'selesai' => 5,
        ];
        $currentStep = $statusOrder[$report->status] ?? 0;

        $steps = [
            ['number' => 1, 'title' => 'Laporan Masuk', 'desc' => 'Diverifikasi oleh Admin Sarpras.'],
            ['number' => 2, 'title' => 'Ditugaskan', 'desc' => 'Tiket masuk ke antrean teknisi.'],
            ['number' => 3, 'title' => 'Sedang Dikerjakan', 'desc' => 'Teknisi menangani perbaikan di lokasi.'],
            ['number' => 4, 'title' => 'Menunggu Konfirmasi Admin', 'desc' => 'Bukti perbaikan telah diunggah teknisi.'],
            ['number' => 5, 'title' => 'Selesai', 'desc' => 'Dikonfirmasi selesai oleh Admin Sarpras.'],
        ];

        $canStart = $report->status === \App\Models\FacilityReport::STATUS_DITUGASKAN;
        $canComplete = $report->status === \App\Models\FacilityReport::STATUS_SEDANG_DIKERJAKAN;
        $isWaitingAdmin = $report->status === \App\Models\FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN;
        $isCompleted = $report->status === \App\Models\FacilityReport::STATUS_SELESAI;
    @endphp

    <div class="space-y-6">
        <!-- Breadcrumb & Ticket Header -->
        <div class="space-y-2">
            <a
                href="{{ route('petugas.tasks.index', $isCompleted ? ['tab' => 'selesai'] : []) }}"
                class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                &larr; Kembali ke {{ $isCompleted ? 'Riwayat Selesai' : 'Daftar Tugas' }}
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-sigap-muted px-3 py-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                    {{ $report->ticket_code }}
                </span>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $report->priorityBadgeClass() }}">
                    Prioritas {{ $report->priorityLabel() }}
                </span>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                    {{ $report->statusLabel() }}
                </span>
            </div>

            <h1 class="font-display text-2xl font-bold text-sigap-navy break-words">
                {{ $report->title }}
            </h1>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Ticket Information & Before-After Photos -->
            <div class="space-y-6 lg:col-span-7">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Detail Lokasi &amp; Kerusakan</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 border-b border-sigap-border pb-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Lokasi Fasilitas</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->location?->building_name }} — {{ $report->location?->floor }}
                            </dd>
                            <dd class="text-xs text-sigap-text-muted">{{ $report->location?->room_name }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Kategori Kerusakan</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">{{ $report->category?->name ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Pelapor</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->reporter?->name ?? '-' }}
                                @if ($report->reporter?->reporter_type)
                                    <span class="text-xs font-normal text-sigap-text-muted">({{ ucfirst($report->reporter->reporter_type) }})</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Tanggal Dilaporkan</dt>
                            <dd class="mt-1 font-mono text-xs font-medium text-sigap-navy tabular-nums">
                                {{ $report->created_at?->format('d/m/Y H:i') }} WIB
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5">
                        <h3 class="text-xs font-medium uppercase tracking-wider text-sigap-text-muted">Deskripsi Kerusakan</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-sigap-navy break-words">{{ $report->description }}</p>
                    </div>

                    @if ($report->admin_note)
                        <div class="mt-5 rounded-lg border border-sigap-warning/30 bg-sigap-warning-soft/70 px-4 py-3 text-sm text-sigap-on-warning-soft">
                            <p class="text-xs font-semibold uppercase tracking-wider">Instruksi / Catatan Admin Sarpras</p>
                            <p class="mt-1 whitespace-pre-line break-words">{{ $report->admin_note }}</p>
                        </div>
                    @endif
                </section>

                <!-- Documentation Photos Before - After -->
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Dokumentasi Foto Before &ndash; After</h2>
                    <p class="mt-0.5 text-xs text-sigap-text-muted">Foto kondisi awal dari pelapor dan bukti hasil perbaikan teknisi.</p>

                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Before (Kerusakan)</span>
                                @if ($report->damage_photo_path)
                                    <a
                                        href="{{ asset('storage/'.$report->damage_photo_path) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-xs font-medium text-sigap-primary hover:underline"
                                    >
                                        Buka Penuh
                                    </a>
                                @endif
                            </div>
                            <div class="aspect-[16/10] overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                                @if ($report->damage_photo_path)
                                    <img
                                        src="{{ asset('storage/'.$report->damage_photo_path) }}"
                                        alt="Foto kerusakan {{ $report->ticket_code }}"
                                        width="800"
                                        height="500"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center px-4 text-center text-xs text-sigap-text-muted">
                                        Tidak ada foto kerusakan awal.
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">After (Bukti Perbaikan)</span>
                                @if ($report->repair_proof_path)
                                    <a
                                        href="{{ asset('storage/'.$report->repair_proof_path) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-xs font-medium text-sigap-primary hover:underline"
                                    >
                                        Buka Penuh
                                    </a>
                                @endif
                            </div>
                            <div class="aspect-[16/10] overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                                @if ($report->repair_proof_path)
                                    <img
                                        src="{{ asset('storage/'.$report->repair_proof_path) }}"
                                        alt="Foto bukti perbaikan {{ $report->ticket_code }}"
                                        width="800"
                                        height="500"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center px-4 text-center text-xs text-sigap-text-muted">
                                        Belum ada bukti perbaikan yang diunggah.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Column: Technician Action Panel + Vertical Stepper -->
            <div class="space-y-6 lg:col-span-5">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Tindakan Teknisi</h2>

                    @if ($canStart)
                        <p class="mt-1.5 text-sm leading-relaxed text-sigap-text-muted">
                            Tiket ini sudah ditugaskan kepada Anda. Klik tombol di bawah saat Anda mulai menangani perbaikan agar pelapor menerima pembaruan status secara langsung.
                        </p>

                        <form method="POST" action="{{ route('petugas.tasks.start', $report) }}" class="mt-5">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Mulai Kerjakan
                            </button>
                        </form>
                    @elseif ($canComplete)
                        <p class="mt-1.5 text-sm leading-relaxed text-sigap-text-muted">
                            Setelah perbaikan selesai dilakukan, unggah foto bukti hasil perbaikan (<span class="font-medium text-sigap-navy">After</span>) dan tulis catatan teknisi untuk dikirim ke Admin Sarpras serta diberitahukan ke pelapor.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('petugas.tasks.complete', $report) }}"
                            enctype="multipart/form-data"
                            class="mt-5 space-y-5"
                        >
                            @csrf

                            <div>
                                <label for="repair_proof" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Foto Bukti Perbaikan (After) <span class="text-sigap-error" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="repair_proof"
                                    name="repair_proof"
                                    type="file"
                                    accept="image/*"
                                    required
                                    class="block w-full rounded-lg border bg-sigap-surface text-base text-sigap-text-muted file:me-4 file:border-0 file:border-e file:border-sigap-border file:bg-sigap-muted file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-sigap-navy hover:file:bg-sigap-border/60 {{ $errors->has('repair_proof') ? 'border-sigap-error' : 'border-sigap-border-strong' }}"
                                >
                                <p class="mt-1.5 text-xs text-sigap-text-muted">
                                    Format JPG, JPEG, PNG, atau WEBP maksimal 2 MB.
                                </p>
                                @error('repair_proof')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror

                                <div id="repair-proof-preview-wrapper" class="mt-3 hidden">
                                    <p class="mb-1 text-xs font-medium text-sigap-text-muted">Pratinjau foto bukti perbaikan:</p>
                                    <div class="aspect-[16/10] overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                                        <img
                                            id="repair-proof-preview-img"
                                            src=""
                                            alt="Pratinjau foto bukti perbaikan"
                                            width="640"
                                            height="400"
                                            class="h-full w-full object-cover"
                                        >
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="technician_note" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Catatan Teknisi <span class="text-sigap-error" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="technician_note"
                                    name="technician_note"
                                    rows="4"
                                    required
                                    maxlength="2000"
                                    placeholder="Jelaskan tindakan perbaikan yang dilakukan, komponen yang diganti, serta hasil pengujian fungsi..."
                                    class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('technician_note') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                                >{{ old('technician_note', $report->technician_note) }}</textarea>
                                @error('technician_note')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-secondary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-secondary/90"
                            >
                                Selesaikan Tugas &amp; Kirim Bukti
                            </button>
                        </form>

                        <script>
                            (function () {
                                const input = document.getElementById('repair_proof');
                                const wrapper = document.getElementById('repair-proof-preview-wrapper');
                                const img = document.getElementById('repair-proof-preview-img');
                                if (!input || !wrapper || !img) {
                                    return;
                                }
                                input.addEventListener('change', function (event) {
                                    const file = event.target.files && event.target.files[0];
                                    if (!file || !file.type.startsWith('image/')) {
                                        return;
                                    }
                                    const reader = new FileReader();
                                    reader.onload = function (loadEvent) {
                                        img.src = loadEvent.target.result;
                                        wrapper.classList.remove('hidden');
                                    };
                                    reader.readAsDataURL(file);
                                });
                            })();
                        </script>
                    @elseif ($isWaitingAdmin)
                        <div class="mt-3 rounded-lg border border-sigap-warning/30 bg-sigap-warning-soft/60 p-4 text-sm text-sigap-on-warning-soft">
                            <p class="font-semibold">Menunggu Konfirmasi Admin Sarpras</p>
                            <p class="mt-1 text-xs leading-relaxed">
                                Bukti foto perbaikan dan catatan teknisi telah dikirim. Admin Sarpras akan meninjau untuk mengonfirmasi selesai atau meminta revisi bila diperlukan.
                            </p>
                        </div>

                        @if ($report->technician_note)
                            <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted p-4 text-sm text-sigap-navy">
                                <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Catatan Teknisi Terkirim</p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $report->technician_note }}</p>
                            </div>
                        @endif
                    @elseif ($isCompleted)
                        <div class="mt-3 rounded-lg border border-sigap-secondary/25 bg-sigap-success-soft p-4 text-sm text-sigap-on-success-soft">
                            <p class="font-semibold">Tugas Dikonfirmasi Selesai</p>
                            @if ($report->completed_at)
                                <p class="mt-1 font-mono text-xs tabular-nums">
                                    Selesai pada {{ $report->completed_at->format('d/m/Y H:i') }} WIB
                                </p>
                            @endif
                        </div>

                        @if ($report->technician_note)
                            <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted p-4 text-sm text-sigap-navy">
                                <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Catatan Teknisi</p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $report->technician_note }}</p>
                            </div>
                        @endif

                        @if ($report->rating !== null)
                            <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-surface p-4 text-sm">
                                <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Penilaian Pelapor</p>
                                <p class="mt-1 font-mono text-sm font-bold text-sigap-navy tabular-nums">
                                    {{ $report->rating }} / 5 Bintang
                                </p>
                                @if ($report->rating_comment)
                                    <p class="mt-1 text-xs text-sigap-text-muted break-words">&ldquo;{{ $report->rating_comment }}&rdquo;</p>
                                @endif
                            </div>
                        @endif
                    @else
                        <p class="mt-2 text-sm text-sigap-text-muted">
                            Tidak ada tindakan teknisi yang tersedia untuk status tiket saat ini ({{ $report->statusLabel() }}).
                        </p>
                    @endif
                </section>

                <!-- Vertical Stepper Status -->
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Progres Tiket</h2>

                    <ol class="mt-5 space-y-5" aria-label="Tahapan Progres Tugas">
                        @foreach ($steps as $step)
                            @php
                                $isDone = $currentStep > $step['number'] || ($step['number'] === 5 && $currentStep === 5);
                                $isCurrent = $currentStep === $step['number'] && ! $isDone;
                                $isLast = $loop->last;
                            @endphp
                            <li class="relative flex gap-3 {{ ! $isLast ? 'pb-5 before:absolute before:start-3.5 before:top-7 before:bottom-0 before:w-px '.($isDone ? 'before:bg-sigap-secondary' : 'before:bg-sigap-border') : '' }}">
                                @if ($isDone)
                                    <span class="relative z-10 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-sigap-secondary text-white">
                                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                @elseif ($isCurrent)
                                    <span class="relative z-10 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-sigap-primary font-mono text-xs font-bold text-white ring-4 ring-sigap-info-soft tabular-nums">
                                        {{ $step['number'] }}
                                    </span>
                                @else
                                    <span class="relative z-10 inline-flex size-7 shrink-0 items-center justify-center rounded-full border border-sigap-border-strong bg-sigap-surface font-mono text-xs font-semibold text-sigap-text-muted tabular-nums">
                                        {{ $step['number'] }}
                                    </span>
                                @endif

                                <div class="min-w-0">
                                    <p class="text-sm font-semibold {{ $isCurrent ? 'text-sigap-primary' : ($isDone ? 'text-sigap-navy' : 'text-sigap-text-muted') }}">
                                        {{ $step['title'] }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-sigap-text-muted">{{ $step['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>
        </div>
    </div>
@endsection
