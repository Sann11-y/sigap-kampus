@extends('layouts.app')

@section('title', 'Detail Laporan '.$report->ticket_code)
@section('page_title', 'Detail Laporan Fasilitas')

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
        $isRejected = $report->status === \App\Models\FacilityReport::STATUS_DITOLAK;

        $steps = [
            [
                'number' => 1,
                'title' => 'Menunggu Verifikasi',
                'description' => 'Laporan diterima sistem dan menunggu pemeriksaan Admin Sarpras.',
                'meta' => $report->created_at?->format('d/m/Y H:i').' WIB',
            ],
            [
                'number' => 2,
                'title' => 'Ditugaskan ke Teknisi',
                'description' => $report->assignee
                    ? 'Admin Sarpras telah menugaskan teknisi: '.$report->assignee->name.'.'
                    : 'Admin menetapkan prioritas dan menugaskan petugas/teknisi Sarpras.',
                'meta' => $report->admin_note && ! $isRejected ? 'Catatan Admin: '.$report->admin_note : null,
            ],
            [
                'number' => 3,
                'title' => 'Sedang Dikerjakan',
                'description' => 'Teknisi Sarpras sedang menangani perbaikan fasilitas di lokasi.',
                'meta' => null,
            ],
            [
                'number' => 4,
                'title' => 'Menunggu Konfirmasi Admin',
                'description' => 'Teknisi telah menyelesaikan pekerjaan dan mengunggah bukti foto perbaikan.',
                'meta' => $report->technician_note ? 'Catatan Teknisi: '.$report->technician_note : null,
            ],
            [
                'number' => 5,
                'title' => 'Selesai',
                'description' => 'Perbaikan telah diverifikasi dan dikonfirmasi selesai oleh Admin Sarpras.',
                'meta' => $report->completed_at ? 'Selesai pada '.$report->completed_at->format('d/m/Y H:i').' WIB' : null,
            ],
        ];

        $ratingLabels = [
            1 => 'Sangat Kurang',
            2 => 'Kurang',
            3 => 'Cukup Baik',
            4 => 'Baik',
            5 => 'Sangat Baik',
        ];
        $selectedRating = (int) old('rating', 0);
    @endphp

    <div class="space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 space-y-2">
                <a
                    href="{{ route('pelapor.fasilitas.index') }}"
                    class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
                >
                    &larr; Kembali ke Riwayat Laporan
                </a>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-sigap-muted px-3 py-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                        {{ $report->ticket_code }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                        {{ $report->statusLabel() }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $report->priorityBadgeClass() }}">
                        Prioritas {{ $report->priorityLabel() }}
                    </span>
                </div>

                <h1 class="font-display text-2xl font-bold text-sigap-navy break-words">
                    {{ $report->title }}
                </h1>
            </div>

            @if ($report->isEditableByReporter())
                <div class="shrink-0">
                    <a
                        href="{{ route('pelapor.fasilitas.edit', $report) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Edit Laporan
                    </a>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Details, Before-After Photos, & Rating -->
            <div class="space-y-6 lg:col-span-8">
                <!-- Report Details Card -->
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Informasi Kerusakan</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 border-b border-sigap-border pb-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Lokasi</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->location?->building_name }} — {{ $report->location?->floor }}
                            </dd>
                            <dd class="text-xs text-sigap-text-muted">{{ $report->location?->room_name }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Kategori Fasilitas</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">{{ $report->category?->name ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Waktu Pelaporan</dt>
                            <dd class="mt-1 font-mono text-xs font-medium text-sigap-navy tabular-nums">
                                {{ $report->created_at?->format('d/m/Y H:i') }} WIB
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Teknisi Penanggung Jawab</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->assignee?->name ?? 'Belum ditugaskan' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5">
                        <h3 class="text-xs font-medium uppercase tracking-wider text-sigap-text-muted">Deskripsi Laporan</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-sigap-navy break-words">{{ $report->description }}</p>
                    </div>

                    @if ($report->admin_note)
                        <div class="mt-5 rounded-lg border px-4 py-3 text-sm {{ $isRejected ? 'border-sigap-error/25 bg-sigap-error-soft text-sigap-on-error-soft' : 'border-sigap-border bg-sigap-muted text-sigap-navy' }}">
                            <p class="text-xs font-semibold uppercase tracking-wider">
                                {{ $isRejected ? 'Alasan Penolakan Admin Sarpras' : 'Catatan Admin Sarpras' }}
                            </p>
                            <p class="mt-1 whitespace-pre-line break-words">{{ $report->admin_note }}</p>
                        </div>
                    @endif

                    @if ($report->technician_note)
                        <div class="mt-4 rounded-lg border border-sigap-secondary/25 bg-sigap-success-soft/60 px-4 py-3 text-sm text-sigap-on-success-soft">
                            <p class="text-xs font-semibold uppercase tracking-wider">Catatan Teknisi Sarpras</p>
                            <p class="mt-1 whitespace-pre-line break-words">{{ $report->technician_note }}</p>
                        </div>
                    @endif
                </section>

                <!-- Before-After Photo Preview (aspect-[16/10]) -->
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <div class="mb-4">
                        <h2 class="font-display text-base font-semibold text-sigap-navy">Dokumentasi Foto Before &ndash; After</h2>
                        <p class="mt-0.5 text-xs text-sigap-text-muted">Perbandingan kondisi kerusakan awal dan bukti hasil perbaikan oleh teknisi.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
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
                                        Pelapor tidak melampirkan foto kerusakan awal.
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
                                        Foto bukti perbaikan akan tampil setelah teknisi menyelesaikan pekerjaan.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Rating Section (Shown when status = selesai) -->
                @if ($report->status === \App\Models\FacilityReport::STATUS_SELESAI)
                    <section id="penilaian-layanan" class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                        <h2 class="font-display text-base font-semibold text-sigap-navy">Penilaian Kualitas Perbaikan</h2>

                        @if ($report->canBeRatedByReporter())
                            <p class="mt-1 text-sm text-sigap-text-muted">
                                Perbaikan telah selesai. Berikan rating 1 sampai 5 bintang untuk membantu evaluasi layanan Sarpras.
                            </p>

                            <form method="POST" action="{{ route('pelapor.fasilitas.rating.store', $report) }}" class="mt-5 space-y-5">
                                @csrf

                                <fieldset>
                                    <legend class="mb-2 block text-sm font-medium text-sigap-navy">
                                        Pilih Bintang <span class="text-sigap-error" aria-hidden="true">*</span>
                                    </legend>

                                    <div id="star-rating-group" class="flex flex-wrap items-center gap-2">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <label
                                                for="rating-{{ $star }}"
                                                data-star-label="{{ $star }}"
                                                class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-lg border px-3 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $selectedRating >= $star ? 'border-sigap-warning bg-sigap-warning-soft text-sigap-on-warning-soft' : 'border-sigap-border-strong bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted' }}"
                                            >
                                                <input
                                                    id="rating-{{ $star }}"
                                                    name="rating"
                                                    type="radio"
                                                    value="{{ $star }}"
                                                    @checked($selectedRating === $star)
                                                    required
                                                    class="sr-only"
                                                >
                                                <svg class="size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                                </svg>
                                                <span class="tabular-nums">{{ $star }}</span>
                                            </label>
                                        @endfor
                                    </div>

                                    <p id="star-rating-caption" class="mt-2 text-xs font-medium text-sigap-text-muted">
                                        {{ $selectedRating > 0 ? $selectedRating.' Bintang — '.$ratingLabels[$selectedRating] : 'Belum memilih nilai bintang.' }}
                                    </p>

                                    @error('rating')
                                        <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </fieldset>

                                <div>
                                    <label for="rating_comment" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                        Ulasan / Masukan <span class="font-normal text-sigap-text-muted">— Opsional</span>
                                    </label>
                                    <textarea
                                        id="rating_comment"
                                        name="rating_comment"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Sampaikan kesan atau masukan mengenai hasil perbaikan..."
                                        class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                                    >{{ old('rating_comment') }}</textarea>
                                    @error('rating_comment')
                                        <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-secondary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-secondary/90"
                                    >
                                        Kirim Penilaian
                                    </button>
                                </div>
                            </form>

                            <script>
                                (function () {
                                    const labels = @json($ratingLabels);
                                    const group = document.getElementById('star-rating-group');
                                    const caption = document.getElementById('star-rating-caption');
                                    if (!group) {
                                        return;
                                    }

                                    const syncStars = function (value) {
                                        group.querySelectorAll('[data-star-label]').forEach(function (el) {
                                            const starNum = Number(el.getAttribute('data-star-label'));
                                            if (starNum <= value) {
                                                el.classList.remove('border-sigap-border-strong', 'bg-sigap-surface', 'text-sigap-text-muted', 'hover:bg-sigap-muted');
                                                el.classList.add('border-sigap-warning', 'bg-sigap-warning-soft', 'text-sigap-on-warning-soft');
                                            } else {
                                                el.classList.remove('border-sigap-warning', 'bg-sigap-warning-soft', 'text-sigap-on-warning-soft');
                                                el.classList.add('border-sigap-border-strong', 'bg-sigap-surface', 'text-sigap-text-muted', 'hover:bg-sigap-muted');
                                            }
                                        });
                                        if (caption && labels[value]) {
                                            caption.textContent = value + ' Bintang — ' + labels[value];
                                        }
                                    };

                                    group.querySelectorAll('input[name="rating"]').forEach(function (radio) {
                                        radio.addEventListener('change', function () {
                                            syncStars(Number(radio.value));
                                        });
                                    });
                                })();
                            </script>
                        @else
                            <div class="mt-4 rounded-lg border border-sigap-secondary/25 bg-sigap-success-soft/50 p-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="flex items-center gap-1" aria-label="Rating {{ $report->rating }} dari 5 bintang">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <svg class="size-5 {{ $star <= $report->rating ? 'text-sigap-warning' : 'text-sigap-border-strong' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                            </svg>
                                        @endfor
                                    </div>
                                    <span class="font-mono text-sm font-bold text-sigap-on-success-soft tabular-nums">
                                        {{ $report->rating }} / 5
                                    </span>
                                    <span class="text-xs font-medium text-sigap-on-success-soft">
                                        ({{ $ratingLabels[$report->rating] ?? '' }})
                                    </span>
                                </div>

                                @if ($report->rating_comment)
                                    <p class="mt-2.5 text-sm text-sigap-navy break-words">
                                        &ldquo;{{ $report->rating_comment }}&rdquo;
                                    </p>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif
            </div>

            <!-- Right Column: Vertical Stepper Status -->
            <aside class="lg:col-span-4">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Progres Penanganan</h2>
                    <p class="mt-0.5 text-xs text-sigap-text-muted">Alur verifikasi dan perbaikan fasilitas oleh Sarpras.</p>

                    @if ($isRejected)
                        <ol class="mt-6 space-y-6" aria-label="Status Laporan Ditolak">
                            <li class="relative flex gap-3.5 pb-6 before:absolute before:start-3.5 before:top-8 before:bottom-0 before:w-px before:bg-sigap-border">
                                <span class="relative z-10 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-sigap-secondary text-xs font-bold text-white tabular-nums">
                                    1
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-sigap-navy">Laporan Diterima</p>
                                    <p class="mt-0.5 text-xs text-sigap-text-muted">Tiket telah tercatat dalam sistem SIGAP Kampus.</p>
                                    <p class="mt-1 font-mono text-[11px] text-sigap-text-muted tabular-nums">
                                        {{ $report->created_at?->format('d/m/Y H:i') }} WIB
                                    </p>
                                </div>
                            </li>

                            <li class="relative flex gap-3.5">
                                <span class="relative z-10 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-sigap-error text-xs font-bold text-white">
                                    &times;
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-sigap-error">Laporan Ditolak</p>
                                    <p class="mt-0.5 text-xs text-sigap-text-muted">
                                        {{ $report->admin_note ?: 'Laporan tidak dapat diproses oleh Admin Sarpras.' }}
                                    </p>
                                </div>
                            </li>
                        </ol>
                    @else
                        <ol class="mt-6 space-y-6" aria-label="Tahapan Penanganan Laporan">
                            @foreach ($steps as $step)
                                @php
                                    $isDone = $currentStep > $step['number'] || ($step['number'] === 5 && $currentStep === 5);
                                    $isCurrent = $currentStep === $step['number'] && ! $isDone;
                                    $isLast = $loop->last;
                                @endphp
                                <li class="relative flex gap-3.5 {{ ! $isLast ? 'pb-6 before:absolute before:start-3.5 before:top-8 before:bottom-0 before:w-px '.($isDone ? 'before:bg-sigap-secondary' : 'before:bg-sigap-border') : '' }}">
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
                                        <p class="mt-0.5 text-xs leading-relaxed text-sigap-text-muted">
                                            {{ $step['description'] }}
                                        </p>
                                        @if ($step['meta'] && ($isDone || $isCurrent))
                                            <p class="mt-1 text-xs font-medium text-sigap-navy break-words">
                                                {{ $step['meta'] }}
                                            </p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection
