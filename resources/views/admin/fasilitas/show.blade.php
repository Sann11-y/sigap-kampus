@extends('layouts.app')

@section('title', 'Detail Laporan '.$report->ticket_code)
@section('page_title', 'Detail & Verifikasi Laporan Fasilitas')

@section('content')
    @php
        $verifyDecision = old('decision', 'ditugaskan');
        $reviewDecision = old('decision', 'selesai');
    @endphp

    <div class="space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a
                    href="{{ route('admin.fasilitas.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-sigap-primary hover:underline"
                >
                    &larr; Kembali ke Daftar Laporan Fasilitas
                </a>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="font-mono text-sm font-semibold text-sigap-text-muted tabular-nums">{{ $report->ticket_code }}</span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->statusBadgeClass() }}">
                        {{ $report->statusLabel() }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->priorityBadgeClass() }}">
                        Prioritas: {{ $report->priorityLabel() }}
                    </span>
                </div>
                <h1 class="mt-1 font-display text-2xl font-bold text-sigap-navy break-words">{{ $report->title }}</h1>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Ticket Information & Before/After Photos -->
            <div class="space-y-6 lg:col-span-7">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Informasi Laporan</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Pelapor</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->reporter?->name ?? '-' }}
                                <span class="block font-mono text-xs text-sigap-text-muted tabular-nums">
                                    {{ $report->reporter?->identity_number ?? '-' }} &bull; {{ $report->reporter?->roleLabel() ?? '-' }}
                                </span>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Teknisi Ditugaskan</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                @if ($report->assignee)
                                    {{ $report->assignee->name }}
                                    <span class="block font-mono text-xs text-sigap-text-muted tabular-nums">{{ $report->assignee->identity_number }}</span>
                                @else
                                    <span class="italic text-sigap-text-muted">Belum ditugaskan</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Lokasi Kampus</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->location?->building_name ?? '-' }}
                                <span class="block text-xs text-sigap-text-muted">
                                    {{ $report->location?->floor ?? '-' }} &bull; {{ $report->location?->room_name ?? '-' }}
                                </span>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-sigap-text-muted">Kategori &amp; Waktu Lapor</dt>
                            <dd class="mt-1 font-medium text-sigap-navy">
                                {{ $report->category?->name ?? '-' }}
                                <span class="block font-mono text-xs text-sigap-text-muted tabular-nums">
                                    {{ $report->created_at?->format('d/m/Y H:i') }}
                                </span>
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-sigap-border pt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Deskripsi Kerusakan</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-sigap-navy">{{ $report->description }}</p>
                    </div>

                    @if ($report->admin_note)
                        <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-muted/60 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Catatan Admin Sarpras</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-sigap-navy">{{ $report->admin_note }}</p>
                        </div>
                    @endif

                    @if ($report->technician_note)
                        <div class="mt-4 rounded-lg border border-sigap-secondary/25 bg-sigap-success-soft p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-sigap-on-success-soft">Catatan Teknisi Sarpras</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-sigap-navy">{{ $report->technician_note }}</p>
                        </div>
                    @endif

                    @if ($report->rating !== null)
                        <div class="mt-4 rounded-lg border border-sigap-border bg-sigap-bg p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Penilaian Pelapor</p>
                            <p class="mt-1 font-display text-lg font-bold text-sigap-secondary tabular-nums">{{ $report->rating }} / 5 Bintang</p>
                            @if ($report->rating_comment)
                                <p class="mt-1 text-sm text-sigap-navy">{{ $report->rating_comment }}</p>
                            @endif
                        </div>
                    @endif
                </section>

                <!-- Before / After Photos -->
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Dokumentasi Foto (Before &amp; After)</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Foto Kerusakan (Before)</p>
                            @if ($report->damage_photo_path)
                                <a href="{{ asset('storage/'.$report->damage_photo_path) }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-sigap-border">
                                    <img
                                        src="{{ asset('storage/'.$report->damage_photo_path) }}"
                                        alt="Foto kerusakan {{ $report->ticket_code }}"
                                        class="h-56 w-full object-cover"
                                    >
                                </a>
                            @else
                                <div class="flex h-40 items-center justify-center rounded-lg border border-dashed border-sigap-border bg-sigap-bg text-xs text-sigap-text-muted">
                                    Tidak ada foto kerusakan dilampirkan
                                </div>
                            @endif
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Foto Bukti Perbaikan (After)</p>
                            @if ($report->repair_proof_path)
                                <a href="{{ asset('storage/'.$report->repair_proof_path) }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-sigap-border">
                                    <img
                                        src="{{ asset('storage/'.$report->repair_proof_path) }}"
                                        alt="Bukti perbaikan {{ $report->ticket_code }}"
                                        class="h-56 w-full object-cover"
                                    >
                                </a>
                            @else
                                <div class="flex h-40 items-center justify-center rounded-lg border border-dashed border-sigap-border bg-sigap-bg text-xs text-sigap-text-muted">
                                    Menunggu unggahan bukti perbaikan teknisi
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Column: Admin Workflow Actions -->
            <div class="space-y-6 lg:col-span-5">
                @if ($report->status === 'menunggu_verifikasi')
                    <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                        <h2 class="font-display text-base font-semibold text-sigap-navy">Panel Verifikasi &amp; Penugasan Tiket</h2>
                        <p class="mt-1 text-xs text-sigap-text-muted">
                            Verifikasi kelayakan laporan, tetapkan prioritas dan teknisi, atau tolak laporan dengan alasan yang jelas.
                        </p>

                        <form method="POST" action="{{ route('admin.fasilitas.verify', $report) }}" class="mt-5 space-y-4">
                            @csrf
                            @method('PATCH')

                            <fieldset>
                                <legend class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Keputusan Admin</legend>
                                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-lg border border-sigap-border px-3.5 py-2.5 text-sm font-medium text-sigap-navy has-[:checked]:border-sigap-primary has-[:checked]:bg-sigap-info-soft/50">
                                        <input
                                            type="radio"
                                            name="decision"
                                            value="ditugaskan"
                                            data-verify-decision
                                            @checked($verifyDecision === 'ditugaskan')
                                            class="size-4 text-sigap-primary focus:ring-sigap-primary"
                                        >
                                        <span>Verifikasi &amp; Tugaskan</span>
                                    </label>
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-lg border border-sigap-border px-3.5 py-2.5 text-sm font-medium text-sigap-navy has-[:checked]:border-sigap-error has-[:checked]:bg-sigap-error-soft/50">
                                        <input
                                            type="radio"
                                            name="decision"
                                            value="ditolak"
                                            data-verify-decision
                                            @checked($verifyDecision === 'ditolak')
                                            class="size-4 text-sigap-error focus:ring-sigap-error"
                                        >
                                        <span>Tolak Laporan</span>
                                    </label>
                                </div>
                                @error('decision')
                                    <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <div id="assign-fields" class="space-y-4 {{ $verifyDecision === 'ditolak' ? 'hidden' : '' }}">
                                <div>
                                    <label for="priority" class="block text-sm font-semibold text-sigap-navy">
                                        Prioritas Penanganan <span class="text-sigap-error">*</span>
                                    </label>
                                    <select
                                        id="priority"
                                        name="priority"
                                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                                    >
                                        @foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi', 'darurat' => 'Darurat (Kritis)'] as $prioVal => $prioLabel)
                                            <option value="{{ $prioVal }}" @selected(old('priority', $report->priority) === $prioVal)>{{ $prioLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('priority')
                                        <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="assigned_to" class="block text-sm font-semibold text-sigap-navy">
                                        Tugaskan ke Petugas / Teknisi <span class="text-sigap-error">*</span>
                                    </label>
                                    <select
                                        id="assigned_to"
                                        name="assigned_to"
                                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                                    >
                                        <option value="">-- Pilih Teknisi Aktif --</option>
                                        @foreach ($technicians as $tech)
                                            <option value="{{ $tech->id }}" @selected((int) old('assigned_to', $report->assigned_to) === $tech->id)>
                                                {{ $tech->name }} ({{ $tech->identity_number }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('assigned_to')
                                        <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label for="admin_note" class="block text-sm font-semibold text-sigap-navy">
                                    Catatan Admin / Alasan Penolakan
                                    <span id="reject-required-mark" class="text-sigap-error {{ $verifyDecision === 'ditolak' ? '' : 'hidden' }}">*</span>
                                </label>
                                <textarea
                                    id="admin_note"
                                    name="admin_note"
                                    rows="4"
                                    placeholder="Instruksi singkat untuk teknisi (opsional saat menugaskan) atau alasan penolakan minimal 10 karakter..."
                                    class="mt-1 block w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                                >{{ old('admin_note') }}</textarea>
                                @error('admin_note')
                                    <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Simpan Keputusan Verifikasi
                            </button>
                        </form>
                    </section>
                @elseif ($report->status === 'menunggu_konfirmasi_admin')
                    <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                        <h2 class="font-display text-base font-semibold text-sigap-navy">Konfirmasi Penyelesaian / Reopen</h2>
                        <p class="mt-1 text-xs text-sigap-text-muted">
                            Tinjau foto bukti perbaikan (After) dan catatan teknisi. Konfirmasi Selesai jika memadai, atau Reopen agar teknisi melakukan revisi.
                        </p>

                        <form method="POST" action="{{ route('admin.fasilitas.review', $report) }}" class="mt-5 space-y-4">
                            @csrf
                            @method('PATCH')

                            <fieldset>
                                <legend class="text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">Keputusan Konfirmasi</legend>
                                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-lg border border-sigap-border px-3.5 py-2.5 text-sm font-medium text-sigap-navy has-[:checked]:border-sigap-secondary has-[:checked]:bg-sigap-success-soft/60">
                                        <input
                                            type="radio"
                                            name="decision"
                                            value="selesai"
                                            data-review-decision
                                            @checked($reviewDecision === 'selesai')
                                            class="size-4 text-sigap-secondary focus:ring-sigap-secondary"
                                        >
                                        <span>Konfirmasi Selesai</span>
                                    </label>
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-lg border border-sigap-border px-3.5 py-2.5 text-sm font-medium text-sigap-navy has-[:checked]:border-sigap-warning has-[:checked]:bg-sigap-warning-soft/60">
                                        <input
                                            type="radio"
                                            name="decision"
                                            value="reopen"
                                            data-review-decision
                                            @checked($reviewDecision === 'reopen')
                                            class="size-4 text-sigap-warning focus:ring-sigap-warning"
                                        >
                                        <span>Reopen (Revisi)</span>
                                    </label>
                                </div>
                                @error('decision')
                                    <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <div>
                                <label for="review_admin_note" class="block text-sm font-semibold text-sigap-navy">
                                    Catatan Konfirmasi / Revisi
                                    <span id="reopen-required-mark" class="text-sigap-error {{ $reviewDecision === 'reopen' ? '' : 'hidden' }}">*</span>
                                </label>
                                <textarea
                                    id="review_admin_note"
                                    name="admin_note"
                                    rows="4"
                                    placeholder="Opsional untuk konfirmasi selesai, wajib minimal 10 karakter jika membuka ulang tiket..."
                                    class="mt-1 block w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                                >{{ old('admin_note') }}</textarea>
                                @error('admin_note')
                                    <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-sigap-secondary px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-teal-800"
                            >
                                Simpan Keputusan Konfirmasi
                            </button>
                        </form>
                    </section>
                @else
                    <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                        <h2 class="font-display text-base font-semibold text-sigap-navy">Status Siklus Tiket</h2>
                        <p class="mt-2 text-sm text-sigap-text-muted">
                            Tiket saat ini berada pada status <strong class="text-sigap-navy">{{ $report->statusLabel() }}</strong>.
                            @if ($report->status === 'ditugaskan' || $report->status === 'sedang_dikerjakan')
                                Tiket sedang berada pada antrean penanganan teknisi <strong class="text-sigap-navy">{{ $report->assignee?->name ?? '-' }}</strong>.
                            @elseif ($report->status === 'selesai')
                                Perbaikan telah diselesaikan pada <span class="font-mono text-xs tabular-nums">{{ $report->completed_at?->format('d/m/Y H:i') ?? '-' }}</span>.
                            @elseif ($report->status === 'ditolak')
                                Laporan ini telah ditolak dan pelapor telah menerima notifikasi beserta alasan penolakan.
                            @endif
                        </p>
                    </section>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const verifyRadios = document.querySelectorAll('[data-verify-decision]');
            const assignFields = document.getElementById('assign-fields');
            const rejectMark = document.getElementById('reject-required-mark');

            const syncVerifyForm = () => {
                const selected = document.querySelector('[data-verify-decision]:checked');
                if (!selected || !assignFields) {
                    return;
                }
                const isRejecting = selected.value === 'ditolak';
                assignFields.classList.toggle('hidden', isRejecting);
                if (rejectMark) {
                    rejectMark.classList.toggle('hidden', !isRejecting);
                }
            };

            verifyRadios.forEach((radio) => radio.addEventListener('change', syncVerifyForm));
            syncVerifyForm();

            const reviewRadios = document.querySelectorAll('[data-review-decision]');
            const reopenMark = document.getElementById('reopen-required-mark');

            const syncReviewForm = () => {
                const selected = document.querySelector('[data-review-decision]:checked');
                if (!selected || !reopenMark) {
                    return;
                }
                reopenMark.classList.toggle('hidden', selected.value !== 'reopen');
            };

            reviewRadios.forEach((radio) => radio.addEventListener('change', syncReviewForm));
            syncReviewForm();
        });
    </script>
@endsection
