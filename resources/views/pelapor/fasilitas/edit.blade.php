@extends('layouts.app')

@section('title', 'Edit Laporan '.$report->ticket_code)
@section('page_title', 'Edit Laporan Fasilitas')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('pelapor.fasilitas.show', $report) }}"
                class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                &larr; Kembali ke Detail Laporan
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-2.5">
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Edit Laporan Fasilitas</h1>
                <span class="rounded-full bg-sigap-muted px-3 py-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                    {{ $report->ticket_code }}
                </span>
            </div>
            <p class="mt-1 text-sm text-sigap-text-muted">
                Perbarui rincian laporan selama status masih Menunggu Verifikasi oleh Admin Sarpras.
            </p>
        </div>

        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6 sm:p-8">
            <form method="POST" action="{{ route('pelapor.fasilitas.update', $report) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PATCH')

                @include('pelapor.fasilitas._form', [
                    'report' => $report,
                    'locations' => $locations,
                    'categories' => $categories,
                ])

                <div class="flex flex-col-reverse gap-3 border-t border-sigap-border pt-5 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('pelapor.fasilitas.show', $report) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-6 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
